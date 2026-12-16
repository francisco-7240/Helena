<x-admin-layout :titulo="'Pedido '.$pedido->codigo">
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-tienda.detalle-pedido :pedido="$pedido" />
        </div>
        <aside class="space-y-6">
            <form method="POST" action="{{ route('admin.pedidos.update', $pedido) }}" class="rounded-xl bg-white p-6 shadow-sm space-y-4">
                @csrf
                @method('PATCH')
                <x-input-label for="estado" value="Estado del pedido" />
                <select id="estado" name="estado" class="block w-full rounded-md border-gray-300 shadow-sm">
                    @foreach (\App\Models\Pedido::ESTADOS as $valor => $texto)
                        <option value="{{ $valor }}" @selected($pedido->estado === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-stone-500">Al cancelar un pedido el stock se devuelve al inventario.</p>
                <x-admin.boton>Actualizar estado</x-admin.boton>
            </form>

            @if ($pedido->metodo_pago === 'wompi')
                <div class="rounded-xl bg-white p-6 shadow-sm text-sm">
                    <p class="font-semibold">Pago con Wompi</p>
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                        <dt class="text-stone-500">Estado</dt>
                        <dd @class(['font-medium', 'text-emerald-700' => $pedido->pago_estado === 'APPROVED', 'text-rose-700' => in_array($pedido->pago_estado, \App\Services\Wompi::ESTADOS_FALLIDOS, true)])>
                            {{ $pedido->estadoPagoTexto() ?? 'Sin pago todavía' }}
                        </dd>
                        @if ($pedido->pago_medio)
                            <dt class="text-stone-500">Medio</dt>
                            <dd>{{ $pedido->pago_medio }}</dd>
                        @endif
                        @if ($pedido->wompi_transaccion_id)
                            <dt class="text-stone-500">Transacción</dt>
                            <dd class="break-all font-mono text-xs">{{ $pedido->wompi_transaccion_id }}</dd>
                        @endif
                        @if ($pedido->pagado_en)
                            <dt class="text-stone-500">Pagado el</dt>
                            <dd>{{ $pedido->pagado_en->format('d/m/Y H:i') }}</dd>
                        @endif
                    </dl>
                    <p class="mt-3 text-xs text-stone-500">El estado se actualiza solo cuando Wompi confirma el pago. También puedes verlo en comercios.wompi.co.</p>
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm text-sm">
                <p class="font-semibold">Cliente</p>
                @if ($pedido->terminos_aceptados_en)
                    <p class="mt-1 text-xs text-stone-500">Aceptó los términos y el tratamiento de datos el {{ $pedido->terminos_aceptados_en->format('d/m/Y H:i') }}.</p>
                @endif
                @if ($pedido->user)
                    <p class="mt-1">Cuenta registrada: {{ $pedido->user->name }} ({{ $pedido->user->email }})</p>
                @else
                    <p class="mt-1 text-stone-500">Compra como invitado</p>
                @endif
            </div>
            <a href="{{ route('admin.pedidos.index') }}" class="inline-block text-sm text-stone-600 hover:underline">← Volver a pedidos</a>
        </aside>
    </div>
</x-admin-layout>
