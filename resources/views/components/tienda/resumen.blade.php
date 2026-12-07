@props(['subtotal', 'envio' => null, 'total'])
{{-- Si $envio es null, todavía no se conoce la ubicación y el envío se calcula al finalizar la compra. --}}
<dl class="space-y-3 text-sm">
    <div class="flex justify-between">
        <dt class="text-stone-600">Subtotal</dt>
        <dd>@precio($subtotal)</dd>
    </div>
    <div class="flex justify-between">
        <dt class="text-stone-600">Envío</dt>
        <dd @class(['text-right', 'text-stone-500' => $envio === null])>{{ $envio === null ? 'Según tu ubicación' : \App\Support\Precio::formato($envio) }}</dd>
    </div>
    <div class="flex justify-between border-t border-stone-200 pt-3 text-base font-semibold">
        <dt>{{ $envio === null ? 'Total sin envío' : 'Total' }}</dt>
        <dd>@precio($total)</dd>
    </div>
</dl>
