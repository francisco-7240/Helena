<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarritoYCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El único método de pago es Wompi, que se ofrece cuando sus llaves están configuradas.
        config(['wompi.llave_publica' => 'pub_test_llave', 'wompi.secreto_integridad' => 'test_integrity_secreto']);
    }

    /**
     * @return array<string, string>
     */
    private function datosEnvio(): array
    {
        return [
            'nombre' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'telefono' => '3001234567',
            'direccion' => 'Calle 1 # 2-3',
            'departamento' => 'Bogotá D.C.',
            'ciudad' => 'Bogotá',
            'metodo_pago' => 'wompi',
            'acepto_terminos' => '1',
        ];
    }

    public function test_agregar_al_carrito_no_supera_el_stock(): void
    {
        $variante = Producto::factory()->conStock(3)->create()->productoColores->first();

        $this->post(route('carrito.agregar'), ['producto_color_id' => $variante->id, 'cantidad' => 5])
            ->assertRedirect(route('carrito.index'))
            ->assertSessionHas('carrito', [$variante->id => 3]);
    }

    public function test_no_se_puede_agregar_un_producto_agotado(): void
    {
        $variante = Producto::factory()->conStock(0)->create()->productoColores->first();

        $this->post(route('carrito.agregar'), ['producto_color_id' => $variante->id, 'cantidad' => 1])
            ->assertSessionHasErrors('producto_color_id')
            ->assertSessionMissing('carrito');
    }

    public function test_se_puede_actualizar_y_eliminar_del_carrito(): void
    {
        $variante = Producto::factory()->conStock(10)->create()->productoColores->first();
        $this->withSession(['carrito' => [$variante->id => 1]]);

        $this->patch(route('carrito.actualizar', $variante->id), ['cantidad' => 4])
            ->assertSessionHas('carrito', [$variante->id => 4]);

        $this->delete(route('carrito.eliminar', $variante->id))
            ->assertSessionHas('carrito', []);
    }

    public function test_el_checkout_crea_el_pedido_y_descuenta_stock(): void
    {
        TarifaEnvio::query()->update(['costo' => 10]);
        $producto = Producto::factory()->conStock(5)->create(['precio' => 30, 'precio_oferta' => 25]);
        $variante = $producto->productoColores->first();
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)
            ->withSession(['carrito' => [$variante->id => 2]])
            ->post(route('checkout.store'), $this->datosEnvio());

        $pedido = Pedido::sole();
        $respuesta->assertRedirect(route('pago.wompi', $pedido))->assertSessionMissing('carrito');

        $this->assertSame($usuario->id, $pedido->user_id);
        $this->assertSame('Bogotá D.C.', $pedido->departamento);
        $this->assertEquals(50, $pedido->subtotal);
        $this->assertEquals(10, $pedido->envio);
        $this->assertEquals(60, $pedido->total);
        $this->assertDatabaseHas('pedido_items', [
            'pedido_id' => $pedido->id,
            'producto_color_id' => $variante->id,
            'cantidad' => 2,
            'precio' => 25,
        ]);
        $this->assertSame(3, $variante->fresh()->stock);
        $this->assertNotNull($pedido->terminos_aceptados_en);

        $this->get(route('checkout.confirmacion', $pedido))->assertOk()->assertSee($pedido->codigo);
    }

    public function test_el_envio_se_cobra_segun_la_ubicacion_y_nunca_es_gratis(): void
    {
        TarifaEnvio::query()->update(['costo' => 15000]);
        TarifaEnvio::create(['departamento' => 'Huila', 'ciudad' => null, 'costo' => 9000]);
        TarifaEnvio::create(['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 5000]);
        $variante = Producto::factory()->conStock(10)->create(['precio' => 500000, 'precio_oferta' => null])->productoColores->first();

        foreach ([['Huila', '  neíva ', 5000], ['Huila', 'Pitalito', 9000], ['Antioquia', 'Medellín', 15000]] as [$departamento, $ciudad, $esperado]) {
            $this->withSession(['carrito' => [$variante->id => 1]])
                ->post(route('checkout.store'), [...$this->datosEnvio(), 'departamento' => $departamento, 'ciudad' => $ciudad])
                ->assertSessionHasNoErrors();

            $pedido = Pedido::latest('id')->first();
            $this->assertEquals($esperado, $pedido->envio, "{$ciudad}, {$departamento}");
            $this->assertEquals(500000 + $esperado, $pedido->total);
        }
    }

    public function test_el_checkout_exige_un_departamento_valido(): void
    {
        $variante = Producto::factory()->conStock()->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), [...$this->datosEnvio(), 'departamento' => 'Narnia'])
            ->assertSessionHasErrors('departamento');
    }

    public function test_el_checkout_exige_aceptar_los_terminos(): void
    {
        $variante = Producto::factory()->conStock(5)->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), [...$this->datosEnvio(), 'acepto_terminos' => null])
            ->assertSessionHasErrors('acepto_terminos');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_el_total_lo_calcula_el_servidor_aunque_el_formulario_envie_otros_valores(): void
    {
        TarifaEnvio::query()->update(['costo' => 10]);
        $variante = Producto::factory()->conStock(5)->create(['precio' => 30, 'precio_oferta' => null])->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 2]])
            ->post(route('checkout.store'), [
                ...$this->datosEnvio(),
                'precio' => 1,
                'subtotal' => 1,
                'envio' => 0,
                'total' => 1,
                'estado' => 'pagado',
                'items' => [['producto_color_id' => $variante->id, 'precio' => 1, 'cantidad' => 2]],
            ]);

        $pedido = Pedido::sole();
        $this->assertEquals(60, $pedido->subtotal);
        $this->assertEquals(10, $pedido->envio);
        $this->assertEquals(70, $pedido->total);
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertEquals(30, $pedido->items()->sole()->precio);
    }

    public function test_las_cantidades_deben_ser_enteros_positivos_y_razonables(): void
    {
        $variante = Producto::factory()->conStock(500)->create()->productoColores->first();

        foreach ([0, -1, 100, 'abc', 1.5] as $cantidad) {
            $this->post(route('carrito.agregar'), ['producto_color_id' => $variante->id, 'cantidad' => $cantidad])
                ->assertSessionHasErrors('cantidad');
        }

        $this->post(route('carrito.agregar'), ['producto_color_id' => 999999, 'cantidad' => 1])
            ->assertSessionHasErrors('producto_color_id');

        $this->assertNull(session('carrito'));
    }

    public function test_no_se_puede_comprar_un_producto_inactivo(): void
    {
        $producto = Producto::factory()->conStock(5)->create();
        $variante = $producto->productoColores->first();
        $producto->update(['estado' => false]);

        $this->post(route('carrito.agregar'), ['producto_color_id' => $variante->id, 'cantidad' => 1])
            ->assertSessionHasErrors('producto_color_id');

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), $this->datosEnvio())
            ->assertSessionHasErrors('carrito');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_una_cantidad_manipulada_en_la_sesion_no_genera_pedido(): void
    {
        $variante = Producto::factory()->conStock(500)->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 400]])
            ->post(route('checkout.store'), $this->datosEnvio())
            ->assertSessionHasErrors('carrito');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_el_checkout_falla_si_no_hay_stock_suficiente(): void
    {
        $variante = Producto::factory()->conStock(1)->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 3]])
            ->post(route('checkout.store'), $this->datosEnvio())
            ->assertSessionHasErrors('carrito');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(1, $variante->fresh()->stock);
    }

    public function test_el_checkout_valida_los_datos_de_envio(): void
    {
        $variante = Producto::factory()->conStock()->create()->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->post(route('checkout.store'), ['metodo_pago' => 'bitcoin'])
            ->assertSessionHasErrors(['nombre', 'email', 'telefono', 'direccion', 'ciudad', 'metodo_pago']);
    }

    public function test_la_confirmacion_de_un_pedido_ajeno_no_es_visible(): void
    {
        $pedido = Pedido::factory()->create();

        $this->get(route('checkout.confirmacion', $pedido))->assertNotFound();
    }

    public function test_un_cliente_solo_ve_sus_propios_pedidos(): void
    {
        $cliente = User::factory()->create();
        $propio = Pedido::factory()->for($cliente)->create();
        $ajeno = Pedido::factory()->for(User::factory())->create();

        $this->actingAs($cliente)->get(route('pedidos.index'))
            ->assertOk()
            ->assertSee($propio->codigo)
            ->assertDontSee($ajeno->codigo);

        $this->actingAs($cliente)->get(route('pedidos.show', $ajeno))->assertNotFound();
    }

    public function test_el_pedido_usa_el_precio_y_el_tamano_de_la_variante_elegida(): void
    {
        $producto = Producto::factory()->create(['precio' => 30, 'precio_oferta' => null]);
        $grande = $producto->productoColores()->create(['tamano' => '500 ml', 'precio' => 50, 'precio_oferta' => 45, 'stock' => 5]);

        $this->withSession(['carrito' => [$grande->id => 2]])
            ->post(route('checkout.store'), $this->datosEnvio())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pedido_items', [
            'producto_color_id' => $grande->id,
            'nombre_color' => '500 ml',
            'precio' => 45,
            'subtotal' => 90,
        ]);
    }
}
