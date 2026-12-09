<?php

namespace App\Services;

use App\Models\Pedido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Integración con la pasarela de pagos Wompi (Web Checkout + eventos).
 *
 * Flujo: el pedido se crea "pendiente" → el cliente paga en checkout.wompi.co →
 * Wompi avisa el resultado a nuestro webhook (y redirige al cliente de vuelta) →
 * el pedido pasa a "pagado" o se cancela devolviendo el stock.
 *
 * Documentación: https://docs.wompi.co/docs/colombia/widget-checkout-web/ y /eventos/
 */
class Wompi
{
    public const MONEDA = 'COP';

    /** Estados finales en los que el pago no se realizó. */
    public const ESTADOS_FALLIDOS = ['DECLINED', 'VOIDED', 'ERROR'];

    /**
     * Wompi se ofrece en el checkout sólo si tiene llave pública y secreto de integridad.
     */
    public function configurado(): bool
    {
        return filled(config('wompi.llave_publica')) && filled(config('wompi.secreto_integridad'));
    }

    public function enSandbox(): bool
    {
        return (bool) config('wompi.sandbox');
    }

    public function urlApi(): string
    {
        return $this->enSandbox() ? config('wompi.url_api_sandbox') : config('wompi.url_api_produccion');
    }

    public function urlCheckout(): string
    {
        return config('wompi.url_checkout');
    }

    public function montoEnCentavos(Pedido $pedido): int
    {
        return (int) round((float) $pedido->total * 100);
    }

    /**
     * Momento en que vence el plazo para pagar el pedido, en el formato que pide Wompi (ISO 8601, UTC).
     */
    public function fechaExpiracion(Pedido $pedido): string
    {
        return $pedido->created_at->copy()->utc()
            ->addMinutes(config('wompi.minutos_para_pagar'))
            ->format('Y-m-d\TH:i:s.v\Z');
    }

    public function pagoVencido(Pedido $pedido): bool
    {
        return $pedido->created_at->copy()->addMinutes(config('wompi.minutos_para_pagar'))->isPast();
    }

    /**
     * Firma de integridad: SHA256 de "<referencia><monto><moneda>[<expiración>]<secreto de integridad>".
     */
    public function firmaIntegridad(string $referencia, int $montoEnCentavos, ?string $expiracion = null): string
    {
        return hash('sha256', $referencia.$montoEnCentavos.self::MONEDA.($expiracion ?? '').config('wompi.secreto_integridad'));
    }

    /**
     * Campos del formulario que lleva al cliente al Web Checkout de Wompi.
     *
     * @return array<string, string|int>
     */
    public function datosCheckout(Pedido $pedido): array
    {
        $monto = $this->montoEnCentavos($pedido);
        $expiracion = $this->fechaExpiracion($pedido);
        $telefono = preg_replace('/\D+/', '', $pedido->telefono);

        return array_filter([
            'public-key' => config('wompi.llave_publica'),
            'currency' => self::MONEDA,
            'amount-in-cents' => $monto,
            'reference' => $pedido->codigo,
            'signature:integrity' => $this->firmaIntegridad($pedido->codigo, $monto, $expiracion),
            'expiration-time' => $expiracion,
            'redirect-url' => $this->urlRetorno($pedido),
            'customer-data:email' => $pedido->email,
            'customer-data:full-name' => $pedido->nombre,
            'customer-data:phone-number' => $telefono,
            'customer-data:phone-number-prefix' => $telefono ? '+57' : null,
            'shipping-address:address-line-1' => $pedido->direccion,
            'shipping-address:country' => 'CO',
            'shipping-address:city' => $pedido->ciudad,
            'shipping-address:region' => $pedido->departamento,
            'shipping-address:phone-number' => $telefono,
            'shipping-address:name' => $pedido->nombre,
        ], fn ($valor) => $valor !== null && $valor !== '');
    }

    /**
     * Dirección a la que Wompi devuelve al cliente, o null si la tienda corre en un equipo local
     * (localhost, 127.0.0.1, 192.168.x.x…): el firewall de Wompi rechaza el pago con esas direcciones.
     */
    public function urlRetorno(Pedido $pedido): ?string
    {
        $url = route('pago.wompi.retorno', $pedido);

        return $this->esDireccionLocal((string) parse_url($url, PHP_URL_HOST)) ? null : $url;
    }

    public function esDireccionLocal(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Busca en Wompi la transacción más relevante del pedido (por su referencia): la aprobada si la hay,
     * si no la más reciente. Necesita la llave privada.
     *
     * @return array<string, mixed>|null
     */
    public function buscarTransaccionDelPedido(Pedido $pedido): ?array
    {
        if (blank(config('wompi.llave_privada'))) {
            return null;
        }

        try {
            $respuesta = Http::acceptJson()->timeout(15)
                ->withToken(config('wompi.llave_privada'))
                ->get($this->urlApi().'/transactions', [
                    'reference' => $pedido->codigo,
                    'from_date' => $pedido->created_at->copy()->subDay()->toDateString(),
                    'until_date' => now()->addDay()->toDateString(),
                    'page' => 1,
                    'page_size' => 20,
                ]);
        } catch (Throwable $error) {
            Log::warning('Wompi: no se pudieron buscar las transacciones del pedido', ['pedido' => $pedido->codigo, 'error' => $error->getMessage()]);

            return null;
        }

        $transacciones = collect($respuesta->successful() ? $respuesta->json('data', []) : [])
            ->filter(fn ($t) => is_array($t) && ($t['reference'] ?? null) === $pedido->codigo);

        return $transacciones->firstWhere('status', 'APPROVED')
            ?? $transacciones->sortByDesc(fn ($t) => $t['created_at'] ?? '')->first();
    }

    /**
     * Consulta una transacción en la API de Wompi. Devuelve sus datos o null si no se pudo.
     *
     * @return array<string, mixed>|null
     */
    public function consultarTransaccion(string $id): ?array
    {
        try {
            $peticion = Http::acceptJson()->timeout(15);

            if (filled(config('wompi.llave_privada'))) {
                $peticion = $peticion->withToken(config('wompi.llave_privada'));
            }

            $respuesta = $peticion->get($this->urlApi().'/transactions/'.rawurlencode($id));

            return $respuesta->successful() ? $respuesta->json('data') : null;
        } catch (Throwable $error) {
            Log::warning('Wompi: no se pudo consultar la transacción', ['id' => $id, 'error' => $error->getMessage()]);

            return null;
        }
    }

    /**
     * Verifica que un evento venga de Wompi: SHA256 de los valores de signature.properties
     * (en orden), seguidos del timestamp y del secreto de eventos.
     *
     * @param  array<string, mixed>  $evento
     */
    public function eventoValido(array $evento, ?string $checksumCabecera = null): bool
    {
        $secreto = config('wompi.secreto_eventos');
        $propiedades = data_get($evento, 'signature.properties');
        $checksum = $checksumCabecera ?: data_get($evento, 'signature.checksum');

        if (blank($secreto) || ! is_array($propiedades) || blank($checksum) || ! isset($evento['timestamp'])) {
            return false;
        }

        $cadena = collect($propiedades)
            ->map(fn ($propiedad) => (string) data_get($evento['data'] ?? [], $propiedad))
            ->implode('');

        $calculado = hash('sha256', $cadena.$evento['timestamp'].$secreto);

        return hash_equals($calculado, strtolower((string) $checksum));
    }

    /**
     * Actualiza el pedido según una transacción de Wompi (de un evento o de una consulta a la API).
     *
     * Es seguro llamarlo varias veces con la misma transacción: sólo cambia el pedido
     * cuando el estado del pago cambia.
     *
     * @param  array<string, mixed>  $transaccion
     */
    public function aplicarTransaccion(array $transaccion): ?Pedido
    {
        $pedido = Pedido::where('codigo', $transaccion['reference'] ?? null)->first();

        if (! $pedido) {
            Log::warning('Wompi: transacción con referencia desconocida', ['transaccion' => $transaccion['id'] ?? null]);

            return null;
        }

        if ((int) ($transaccion['amount_in_cents'] ?? 0) !== $this->montoEnCentavos($pedido)) {
            Log::error('Wompi: el monto pagado no coincide con el pedido', [
                'pedido' => $pedido->codigo,
                'esperado' => $this->montoEnCentavos($pedido),
                'recibido' => $transaccion['amount_in_cents'] ?? null,
            ]);

            return $pedido;
        }

        $estado = strtoupper((string) ($transaccion['status'] ?? ''));

        // Un pago aprobado no se revierte con avisos posteriores de otros intentos.
        if ($pedido->pago_estado === 'APPROVED' && $estado !== 'APPROVED' && $pedido->wompi_transaccion_id !== ($transaccion['id'] ?? null)) {
            return $pedido;
        }

        DB::transaction(function () use ($pedido, $transaccion, $estado) {
            $pedido->fill([
                'wompi_transaccion_id' => $transaccion['id'] ?? $pedido->wompi_transaccion_id,
                'pago_estado' => $estado,
                'pago_medio' => $transaccion['payment_method_type'] ?? $pedido->pago_medio,
            ]);

            if ($estado === 'APPROVED' && $pedido->pagado_en === null) {
                // Si se había cancelado por vencimiento, el stock se vuelve a descontar.
                if ($pedido->estado === 'cancelado') {
                    $pedido->descontarStock();
                }
                if (in_array($pedido->estado, ['pendiente', 'cancelado'], true)) {
                    $pedido->estado = 'pagado';
                }
                $pedido->pagado_en = now();
            } elseif (in_array($estado, self::ESTADOS_FALLIDOS, true) && $pedido->estado === 'pendiente') {
                $pedido->devolverStock();
                $pedido->estado = 'cancelado';
            }

            $pedido->save();
        });

        return $pedido;
    }
}
