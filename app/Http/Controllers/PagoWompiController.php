<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\Wompi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pago en línea de un pedido con Wompi.
 */
class PagoWompiController extends Controller
{
    public function __construct(private Wompi $wompi) {}

    /**
     * Página intermedia que envía al cliente al Web Checkout de Wompi con los datos firmados.
     */
    public function pagar(Request $request, Pedido $pedido): View|RedirectResponse
    {
        $this->autorizar($request, $pedido);

        if ($pedido->metodo_pago !== 'wompi' || $pedido->estado !== 'pendiente' || $this->wompi->pagoVencido($pedido) || ! $this->wompi->configurado()) {
            return redirect()->route('checkout.confirmacion', $pedido);
        }

        return view('checkout.wompi', [
            'pedido' => $pedido,
            'accion' => $this->wompi->urlCheckout(),
            'campos' => $this->wompi->datosCheckout($pedido),
            'sandbox' => $this->wompi->enSandbox(),
            'sinRetorno' => $this->wompi->urlRetorno($pedido) === null,
        ]);
    }

    /**
     * Wompi devuelve aquí al cliente con ?id=<transacción>. Se consulta la transacción a la API
     * de Wompi (no se confía en la URL) y se muestra la confirmación del pedido.
     */
    public function retorno(Request $request, Pedido $pedido): RedirectResponse
    {
        $this->autorizar($request, $pedido);

        $id = $request->string('id')->trim()->value();

        if ($id !== '') {
            $transaccion = $this->wompi->consultarTransaccion($id);

            if ($transaccion && ($transaccion['reference'] ?? null) === $pedido->codigo) {
                $this->wompi->aplicarTransaccion($transaccion);
            }
        }

        return redirect()->route('checkout.confirmacion', $pedido);
    }

    /**
     * "Ya pagué, verificar mi pago": busca en Wompi los pagos del pedido y lo actualiza.
     * Sirve cuando el cliente no volvió a la tienda o el aviso de Wompi no ha llegado
     * (por ejemplo, al probar la tienda en un equipo local).
     */
    public function verificar(Request $request, Pedido $pedido): RedirectResponse
    {
        $this->autorizar($request, $pedido);

        $transaccion = $pedido->metodo_pago === 'wompi' ? $this->wompi->buscarTransaccionDelPedido($pedido) : null;

        if ($transaccion) {
            $this->wompi->aplicarTransaccion($transaccion);
        }

        return redirect()->route('checkout.confirmacion', $pedido)
            ->with('status', $transaccion ? null : 'Todavía no encontramos un pago para este pedido. Si acabas de pagar, espera unos segundos y vuelve a verificar.');
    }

    /**
     * URL de eventos (webhook) que se registra en el panel de Wompi.
     */
    public function evento(Request $request): JsonResponse
    {
        $evento = $request->json()->all();

        if (! $this->wompi->eventoValido($evento, $request->header('X-Event-Checksum'))) {
            Log::warning('Wompi: evento con firma inválida', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 401);
        }

        if (($evento['event'] ?? null) === 'transaction.updated' && is_array(data_get($evento, 'data.transaction'))) {
            $this->wompi->aplicarTransaccion(data_get($evento, 'data.transaction'));
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Sólo quien hizo el pedido (en esta sesión o con su cuenta) puede verlo o pagarlo.
     */
    private function autorizar(Request $request, Pedido $pedido): void
    {
        $esDelUsuario = $request->user() && $pedido->user_id === $request->user()->id;

        abort_unless($esDelUsuario || $request->session()->get('pedido_confirmado') === $pedido->codigo, 404);
    }
}
