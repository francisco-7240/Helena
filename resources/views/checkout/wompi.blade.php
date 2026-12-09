<x-tienda-layout titulo="Pagar pedido">
    <div class="max-w-xl mx-auto px-4 sm:px-6 py-16 text-center">
        <h1 class="font-serif text-4xl font-semibold">Vamos a Wompi para pagar</h1>
        <p class="mt-3 text-stone-600">
            Pedido <strong>{{ $pedido->codigo }}</strong> por <strong>@precio($pedido->total)</strong>.
            Te llevamos a la página segura de Wompi; al terminar volverás aquí automáticamente.
        </p>

        @if ($sandbox)
            <p class="mt-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <strong>Modo de pruebas (Sandbox):</strong> no se cobra dinero real. Tarjeta aprobada 4242 4242 4242 4242,
                rechazada 4111 1111 1111 1111; Nequi aprobado 3991111111, rechazado 3992222222.
            </p>
        @endif

        @if ($sinRetorno)
            <p class="mt-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                La tienda está corriendo en un equipo local, así que Wompi no podrá devolverte aquí al terminar.
                Cuando acabes de pagar, vuelve a esta pestaña y pulsa <strong>«Ya pagué, verificar mi pago»</strong> en la página del pedido.
            </p>
        @endif

        {{-- Web Checkout de Wompi: formulario GET con los datos firmados (https://docs.wompi.co/docs/colombia/widget-checkout-web/) --}}
        <form id="pago-wompi" action="{{ $accion }}" method="GET" class="mt-8">
            @foreach ($campos as $nombre => $valor)
                <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
            @endforeach
            <button class="inline-flex rounded-full bg-helena-verde px-8 py-3 text-sm font-semibold text-white hover:bg-helena-verde-oscuro">
                Ir a pagar con Wompi
            </button>
        </form>
        <p class="mt-4 text-xs text-stone-500">Si no te redirige en unos segundos, pulsa el botón.</p>
    </div>

    @unless ($sandbox)
        <script>setTimeout(() => document.getElementById('pago-wompi').submit(), 1500);</script>
    @endunless
</x-tienda-layout>
