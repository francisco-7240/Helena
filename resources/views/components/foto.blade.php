@props(['src', 'alt' => '', 'relacion' => 'aspect-[4/3]'])
{{--
    Imagen de public/. Con class="block w-full h-auto" el recuadro toma la proporción de la foto
    (se ve completa, sin recortes). Si el archivo aún no existe se muestra un fondo suave con la
    proporción indicada en "relacion" (sólo se usa para ese fondo).
--}}
@if (file_exists(public_path($src)))
    <img src="{{ asset($src) }}" alt="{{ $alt }}" loading="lazy" {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    <div role="img" aria-label="{{ $alt }}" {{ $attributes->class([$relacion, 'bg-gradient-to-br from-helena-arena via-helena-crema to-[#e6d6c8]']) }}></div>
@endif
