<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\Producto;
use App\Models\ProductoColor;
use App\Models\User;
use App\Services\Wompi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class WompiTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO_EVENTOS = 'test_events_secreto';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'wompi.llave_publica' => 'pub_test_llave',
            'wompi.llave_privada' => 'prv_test_llave',
            'wompi.secreto_integridad' => 'test_integrity_secreto',
            'wompi.secreto_eventos' => self::SECRETO_EVENTOS,
            'wompi.sandbox' => true,
            'wompi.minutos_para_pagar' => 60,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function datosCompra(): array
    {
        return [
            'nombre' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'telefono' => '300 123 4567',
            'direccion' => 'Calle 1 # 2-3',
            'departamento' => 'Huila',
            'ciudad' => 'Neiva',
            'metodo_pago' => 'wompi',
            'acepto_terminos' => '1',
        ];
    }

    /**
     * Crea un pedido de Wompi pendiente (por el checkout) y devuelve el pedido y su variante.
     *
     * @return array{0: Pedido, 1: ProductoColor}
     */
    private function pedidoPendiente(int $stock = 5): array
    {
        $variante = Producto::factory()->conStock($stock)->create(['precio' => 42000, 'precio_oferta' => null])->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 2]])
            ->post(route('checkout.store'), $this->datosCompra());

        return [Pedido::latest('id')->first(), $variante];
    }

    /**
     * Evento transaction.updated firmado como lo firma Wompi.
     *
     * @return array<string, mixed>
     */
    private function evento(Pedido $pedido, string $estado, ?int $monto = null, string $id = '1234-1610641025-49201'): array
    {
        $transaccion = [
            'id' => $id,
            'amount_in_cents' => $monto ?? (int) round($pedido->total * 100),
            'reference' => $pedido->codigo,
            'currency' => 'COP',
            'payment_method_type' => 'NEQUI',
            'status' => $estado,
        ];
        $timestamp = 1530291411;

        return [
            'event' => 'transaction.updated',
            'data' => ['transaction' => $transaccion],
            'environment' => 'test',
            'signature' => [
                'properties' => ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'],
                'checksum' => strtoupper(hash('sha256', $transaccion['id'].$estado.$transaccion['amount_in_cents'].$timestamp.self::SECRETO_EVENTOS)),
            ],
            'timestamp' => $timestamp,
        ];
    }

    public function test_la_firma_de_integridad_coincide_con_el_ejemplo_de_la_documentacion(): void
    {
        config(['wompi.secreto_integridad' => 'prod_integrity_Z5mMke9x0k8gpErbDqwrJXMqsI6SFli6']);

        $this->assertSame(
            '37c8407747e595535433ef8f6a811d853cd943046624a0ec04662b17bbf33bf5',
            app(Wompi::class)->firmaIntegridad('sk8-438k4-xmxm392-sn2m', 2490000),
        );
    }

    /**
     * La documentación concatena, en este orden, los valores de signature.properties, el timestamp
     * y el secreto de eventos: "1234-1610641025-49201APPROVED44900001530291411prod_events_...".
     * (El checksum de ejemplo que publica no corresponde a esa cadena, así que se calcula aquí.)
     */
    public function test_la_firma_de_eventos_sigue_la_formula_de_la_documentacion(): void
    {
        config(['wompi.secreto_eventos' => 'prod_events_OcHnIzeBl5socpwByQ4hA52Em3USQ93Z']);
        $checksum = strtoupper(hash('sha256', '1234-1610641025-49201APPROVED44900001530291411prod_events_OcHnIzeBl5socpwByQ4hA52Em3USQ93Z'));

        $evento = [
            'event' => 'transaction.updated',
            'data' => ['transaction' => ['id' => '1234-1610641025-49201', 'status' => 'APPROVED', 'amount_in_cents' => 4490000]],
            'signature' => [
                'properties' => ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'],
                'checksum' => $checksum,
            ],
            'timestamp' => 1530291411,
        ];

        $this->assertTrue(app(Wompi::class)->eventoValido($evento));
        $this->assertTrue(app(Wompi::class)->eventoValido($evento, strtolower($checksum)), 'También desde la cabecera X-Event-Checksum');

        $evento['data']['transaction']['status'] = 'DECLINED';
        $this->assertFalse(app(Wompi::class)->eventoValido($evento));
    }

    public function test_sin_llaves_wompi_no_se_ofrece_en_el_checkout(): void
    {
        config(['wompi.llave_publica' => null]);
        $variante = Producto::factory()->conStock()->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertDontSee('value="wompi"', false)
            ->assertDontSee('Transferencia bancaria')
            ->assertSee('El pago en línea no está disponible')
            ->assertSee('Pago no disponible');

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), $this->datosCompra())
            ->assertSessionHasErrors('metodo_pago');
    }

    public function test_wompi_es_el_unico_metodo_de_pago(): void
    {
        $variante = Producto::factory()->conStock()->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="wompi"', false)
            ->assertDontSee('value="transferencia"', false)
            ->assertSee('Confirmar y pagar');

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), [...$this->datosCompra(), 'metodo_pago' => 'transferencia'])
            ->assertSessionHasErrors('metodo_pago');
    }

    public function test_el_checkout_con_wompi_deja_el_pedido_pendiente_y_lleva_al_pago_firmado(): void
    {
        URL::forceRootUrl('https://helenabaut.org');
        [$pedido, $variante] = $this->pedidoPendiente();

        $this->assertSame('pendiente', $pedido->estado);
        $this->assertSame('wompi', $pedido->metodo_pago);
        $this->assertSame(3, $variante->fresh()->stock);

        $wompi = app(Wompi::class);
        $monto = (int) round($pedido->total * 100);
        $expiracion = $wompi->fechaExpiracion($pedido);

        $this->get(route('pago.wompi', $pedido))
            ->assertOk()
            ->assertSee('action="https://checkout.wompi.co/p/"', false)
            ->assertSee('name="public-key" value="pub_test_llave"', false)
            ->assertSee('name="amount-in-cents" value="'.$monto.'"', false)
            ->assertSee('name="reference" value="'.$pedido->codigo.'"', false)
            ->assertSee('name="signature:integrity" value="'.$wompi->firmaIntegridad($pedido->codigo, $monto, $expiracion).'"', false)
            ->assertSee('name="redirect-url" value="'.route('pago.wompi.retorno', $pedido).'"', false)
            ->assertSee('name="customer-data:phone-number" value="3001234567"', false)
            ->assertSee('Modo de pruebas')
            ->assertDontSee('equipo local');
    }

    public function test_en_un_equipo_local_no_se_envia_la_direccion_de_regreso(): void
    {
        URL::forceRootUrl('http://127.0.0.1:8000');
        [$pedido] = $this->pedidoPendiente();

        $this->get(route('pago.wompi', $pedido))
            ->assertOk()
            ->assertDontSee('name="redirect-url"', false)
            ->assertSee('equipo local');
    }

    public function test_detecta_las_direcciones_que_wompi_rechaza_como_regreso(): void
    {
        $wompi = app(Wompi::class);

        foreach (['localhost', '127.0.0.1', '192.168.1.20', '10.0.0.5', 'helena.test', '[::1]'] as $host) {
            $this->assertTrue($wompi->esDireccionLocal($host), $host);
        }

        foreach (['helenabaut.org', 'www.helenabaut.org', '186.244.151.122'] as $host) {
            $this->assertFalse($wompi->esDireccionLocal($host), $host);
        }
    }

    public function test_ya_pague_busca_el_pago_del_pedido_en_wompi(): void
    {
        [$pedido] = $this->pedidoPendiente();
        $monto = (int) round($pedido->total * 100);

        Http::fake([
            'sandbox.wompi.co/v1/transactions*' => Http::response(['data' => [
                ['id' => 'tx-1', 'reference' => $pedido->codigo, 'amount_in_cents' => $monto, 'status' => 'DECLINED', 'created_at' => '2026-12-09T10:00:00.000Z'],
                ['id' => 'tx-2', 'reference' => $pedido->codigo, 'amount_in_cents' => $monto, 'status' => 'APPROVED', 'created_at' => '2026-12-09T10:05:00.000Z', 'payment_method_type' => 'CARD'],
            ]]),
        ]);

        $this->post(route('pago.wompi.verificar', $pedido))->assertRedirect(route('checkout.confirmacion', $pedido));

        Http::assertSent(fn ($peticion) => str_starts_with($peticion->url(), 'https://sandbox.wompi.co/v1/transactions?')
            && $peticion['reference'] === $pedido->codigo
            && $peticion->hasHeader('Authorization', 'Bearer prv_test_llave'));

        $this->assertSame('pagado', $pedido->fresh()->estado);
        $this->assertSame('tx-2', $pedido->fresh()->wompi_transaccion_id);
    }

    public function test_ya_pague_sin_pagos_en_wompi_deja_el_pedido_pendiente(): void
    {
        [$pedido] = $this->pedidoPendiente();
        Http::fake(['sandbox.wompi.co/*' => Http::response(['data' => []])]);

        $this->post(route('pago.wompi.verificar', $pedido))->assertSessionHas('status');

        $this->assertSame('pendiente', $pedido->fresh()->estado);
        $this->get(route('checkout.confirmacion', $pedido))->assertSee('Ya pagué, verificar mi pago');
    }

    public function test_un_tercero_no_puede_abrir_el_pago_de_un_pedido_ajeno(): void
    {
        $pedido = Pedido::factory()->create(['metodo_pago' => 'wompi']);

        $this->get(route('pago.wompi', $pedido))->assertNotFound();
    }

    public function test_el_evento_aprobado_marca_el_pedido_como_pagado(): void
    {
        [$pedido] = $this->pedidoPendiente();

        $this->postJson(route('webhooks.wompi'), $this->evento($pedido, 'APPROVED'))->assertOk();

        $pedido->refresh();
        $this->assertSame('pagado', $pedido->estado);
        $this->assertSame('APPROVED', $pedido->pago_estado);
        $this->assertSame('NEQUI', $pedido->pago_medio);
        $this->assertNotNull($pedido->pagado_en);

        // Un aviso repetido no cambia nada.
        $pagadoEn = $pedido->pagado_en;
        $this->postJson(route('webhooks.wompi'), $this->evento($pedido, 'APPROVED'))->assertOk();
        $this->assertEquals($pagadoEn, $pedido->fresh()->pagado_en);
    }

    public function test_el_evento_rechazado_cancela_el_pedido_y_devuelve_el_stock(): void
    {
        [$pedido, $variante] = $this->pedidoPendiente(5);

        $this->postJson(route('webhooks.wompi'), $this->evento($pedido, 'DECLINED'))->assertOk();

        $this->assertSame('cancelado', $pedido->fresh()->estado);
        $this->assertSame('DECLINED', $pedido->fresh()->pago_estado);
        $this->assertSame(5, $variante->fresh()->stock);

        $this->get(route('checkout.confirmacion', $pedido))->assertSee('El pago no se completó');
    }

    public function test_un_evento_con_firma_falsa_se_rechaza(): void
    {
        [$pedido] = $this->pedidoPendiente();
        $evento = $this->evento($pedido, 'APPROVED');
        $evento['signature']['checksum'] = str_repeat('A', 64);

        $this->postJson(route('webhooks.wompi'), $evento)->assertUnauthorized();

        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_un_pago_por_un_monto_distinto_no_marca_el_pedido_como_pagado(): void
    {
        [$pedido] = $this->pedidoPendiente();

        $this->postJson(route('webhooks.wompi'), $this->evento($pedido, 'APPROVED', monto: 100))->assertOk();

        $this->assertSame('pendiente', $pedido->fresh()->estado);
        $this->assertNull($pedido->fresh()->pago_estado);
    }

    public function test_al_volver_de_wompi_se_consulta_la_transaccion_y_se_actualiza_el_pedido(): void
    {
        [$pedido] = $this->pedidoPendiente();

        Http::fake([
            'sandbox.wompi.co/v1/transactions/*' => Http::response(['data' => [
                'id' => '11004-1718123303-80111',
                'reference' => $pedido->codigo,
                'amount_in_cents' => (int) round($pedido->total * 100),
                'status' => 'APPROVED',
                'payment_method_type' => 'CARD',
            ]]),
        ]);

        $this->get(route('pago.wompi.retorno', ['pedido' => $pedido, 'id' => '11004-1718123303-80111']))
            ->assertRedirect(route('checkout.confirmacion', $pedido));

        Http::assertSent(fn ($peticion) => $peticion->url() === 'https://sandbox.wompi.co/v1/transactions/11004-1718123303-80111'
            && $peticion->hasHeader('Authorization', 'Bearer prv_test_llave'));

        $this->assertSame('pagado', $pedido->fresh()->estado);
        $this->get(route('checkout.confirmacion', $pedido))->assertSee('Recibimos el pago');
    }

    public function test_la_url_de_retorno_no_marca_el_pago_si_wompi_no_lo_confirma(): void
    {
        [$pedido] = $this->pedidoPendiente();

        Http::fake([
            'sandbox.wompi.co/v1/transactions/*' => Http::response(['data' => [
                'id' => 'tx-otro',
                'reference' => 'HEL-OTRO',
                'amount_in_cents' => (int) round($pedido->total * 100),
                'status' => 'APPROVED',
            ]]),
        ]);

        // Aunque la URL diga "APPROVED", la transacción consultada en Wompi es de otro pedido.
        $this->get(route('pago.wompi.retorno', ['pedido' => $pedido, 'id' => 'tx-otro', 'status' => 'APPROVED']));

        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_otro_cliente_no_puede_ver_ni_pagar_un_pedido_ajeno(): void
    {
        $pedido = Pedido::factory()->for(User::factory())->create(['metodo_pago' => 'wompi']);
        $intruso = User::factory()->create();

        $this->actingAs($intruso)->get(route('checkout.confirmacion', $pedido))->assertNotFound();
        $this->actingAs($intruso)->get(route('pago.wompi', $pedido))->assertNotFound();
        $this->actingAs($intruso)->get(route('pago.wompi.retorno', $pedido))->assertNotFound();
        $this->actingAs($intruso)->post(route('pago.wompi.verificar', $pedido))->assertNotFound();
        $this->actingAs($intruso)->get(route('pedidos.show', $pedido))->assertNotFound();
    }

    public function test_los_pedidos_de_wompi_vencidos_se_cancelan_y_devuelven_el_stock(): void
    {
        [$vencido, $variante] = $this->pedidoPendiente(5);
        $vencido->forceFill(['created_at' => now()->subHours(2)])->save();
        [$reciente] = $this->pedidoPendiente(5);

        $this->artisan('pedidos:cancelar-vencidos')->assertSuccessful();

        $this->assertSame('cancelado', $vencido->fresh()->estado);
        $this->assertSame('pendiente', $reciente->fresh()->estado);
        $this->assertSame(5, $variante->fresh()->stock);
    }
}
