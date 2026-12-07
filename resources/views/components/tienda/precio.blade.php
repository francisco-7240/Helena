@props(['producto'])
{{--
    Precio de un producto en tarjetas: "Desde $ X" si sus tamaños tienen precios distintos;
    si no, el precio (con el anterior tachado cuando está en oferta).
--}}
@php
    $variante = $producto->productoColores->sortByDesc('es_predeterminado')->first()?->setRelation('producto', $producto);
@endphp
<span {{ $attributes }}>
    @if ($producto->tieneVariosPrecios())
        <span class="font-normal text-helena-oscuro/60">Desde</span> <span class="font-semibold">@precio($producto->precioDesde())</span>
    @elseif ($variante?->enOferta() ?? $producto->enOferta())
        <span class="font-semibold text-rose-700">@precio($variante?->precioFinal() ?? $producto->precioFinal())</span>
        <span class="ml-1 text-helena-oscuro/40 line-through">@precio($variante?->precioNormal() ?? $producto->precio)</span>
    @else
        <span class="font-semibold">@precio($variante?->precioFinal() ?? $producto->precioFinal())</span>
    @endif
</span>
