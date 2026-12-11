@props(['producto', 'url' => null])
{{-- Foto de un producto: se ve completa dentro de su recuadro (object-contain); el espacio sobrante queda en color crema. --}}
@php($url ??= $producto->portadaUrl())
@if ($url)
    <img src="{{ $url }}" alt="{{ $producto->nombre }}" loading="lazy" {{ $attributes->merge(['class' => 'object-contain bg-helena-crema']) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center justify-center bg-gradient-to-br from-helena-arena via-stone-100 to-helena-crema']) }}>
        <span class="font-serif text-4xl text-helena-verde/40">{{ Str::upper(Str::substr($producto->nombre, 0, 1)) }}</span>
    </div>
@endif
