<x-tienda-layout titulo="Pedido confirmado">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        @php
            $esWompi = $pedido->metodo_pago === 'wompi';
            $pagado = $pedido->pago_estado === 'APPROVED';
            $fallido = $esWompi && ! $pagado && ($pedido->estado === 'cancelado' || in_array($pedido->pago_estado, \App\Services\Wompi::ESTADOS_FALLIDOS, true));
            $porPagar = $esWompi && ! $pagado && ! $fallido;
        @endphp

        <div class="text-center">
            <div @class(['mx-auto flex h-14 w-14 items-center justify-center rounded-full',
                'bg-emerald-100 text-emerald-700' => ! $fallido && ! $porPagar,
                'bg-amber-100 text-amber-700' => $porPagar,
                'bg-rose-100 text-rose-700' => $fallido])>
                @if ($fallido)
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                @elseif ($porPagar)
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                @else
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                @endif
            </div>

            @if ($fallido)
                <h1 class="mt-4 font-serif text-4xl font-semibold">El pago no se completó</h1>
                <p class="mt-3 text-stone-600">
                    El pago del pedido <strong>{{ $pedido->codigo }}</strong> fue {{ Str::lower($pedido->estadoPagoTexto() ?? 'cancelado') }} y el pedido se canceló. No se hizo ningún cobro.
                    Puedes volver a la tienda y hacer tu compra de nuevo.
                </p>
            @elseif ($porPagar)
                <h1 class="mt-4 font-serif text-4xl font-semibold">Estamos esperando tu pago</h1>
                <p class="mt-3 text-stone-600">
                    Tu pedido <strong>{{ $pedido->codigo }}</strong> está reservado.
                    @if ($pedido->pago_estado === 'PENDING')
                        Wompi está procesando tu pago (con PSE puede tardar unos minutos); esta página se actualizará cuando lo confirme.
                    @else
                        Aún no recibimos la confirmación del pago.
                    @endif
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    @if (! $pedido->pago_estado && ! app(\App\Services\Wompi::class)->pagoVencido($pedido))
                        <a href="{{ route('pago.wompi', $pedido) }}" class="inline-flex rounded-full bg-helena-verde px-6 py-3 text-sm font-semibold text-white hover:bg-helena-verde-oscuro">Pagar ahora con Wompi</a>
                    @endif
                    <form method="POST" action="{{ route('pago.wompi.verificar', $pedido) }}">
                        @csrf
                        <button class="inline-flex rounded-full border border-helena-oscuro/40 px-6 py-3 text-sm font-semibold text-helena-oscuro hover:bg-helena-oscuro hover:text-white">Ya pagué, verificar mi pago</button>
                    </form>
                </div>
                @if ($pedido->pago_estado === 'PENDING')
                    <script>setTimeout(() => window.location.reload(), 20000);</script>
                @endif
            @else
                <h1 class="mt-4 font-serif text-4xl font-semibold">¡Gracias por tu compra!</h1>
                <p class="mt-3 text-stone-600">
                    @if ($pagado)
                        Recibimos el pago de tu pedido <strong>{{ $pedido->codigo }}</strong>. Te escribiremos a {{ $pedido->email }} para coordinar el envío.
                    @else
                        Tu pedido <strong>{{ $pedido->codigo }}</strong> fue registrado. Te contactaremos a {{ $pedido->email }} para coordinar el pago y el envío.
                    @endif
                </p>
            @endif
        </div>

        @if ($pedido->metodo_pago === 'transferencia')
            <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                Para completar tu compra realiza una transferencia por <strong>@precio($pedido->total)</strong> indicando el código <strong>{{ $pedido->codigo }}</strong>. Te enviaremos los datos bancarios por correo.
            </div>
        @endif

        <div class="mt-8">
            <x-tienda.detalle-pedido :pedido="$pedido" />
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('tienda.catalogo') }}" class="inline-flex rounded-full bg-helena-oscuro px-6 py-3 text-sm font-semibold text-white hover:bg-helena-verde">Seguir comprando</a>
        </div>
    </div>
</x-tienda-layout>
