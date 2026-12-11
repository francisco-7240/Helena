@php
    $imagenes = $producto->imagenes->map(fn ($img) => \App\Support\ArchivoSubido::url($img->imagen))->values();
    $portada = $producto->portadaUrl();
    $variantes = $producto->productoColores->sortByDesc('es_predeterminado')->values()
        ->each(fn ($v) => $v->setRelation('producto', $producto));
    $varianteInicial = $variantes->firstWhere('stock', '>', 0) ?? $variantes->first();
    $hayImagen = $portada || $variantes->contains(fn ($v) => $v->imagen);

    // Datos de cada tamaño para cambiar precio, imagen y stock al seleccionarlo.
    $datosVariantes = $variantes->mapWithKeys(fn ($v) => [$v->id => [
        'precio' => \App\Support\Precio::formato($v->precioFinal()),
        'anterior' => $v->enOferta() ? \App\Support\Precio::formato($v->precioNormal()) : null,
        'imagen' => $v->imagenUrl(),
        'stock' => $v->stock,
    ]]);
    $inicial = $varianteInicial ? $datosVariantes[$varianteInicial->id] : null;
@endphp
<x-tienda-layout :titulo="$producto->nombre">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <nav class="text-sm text-stone-500">
            <a href="{{ route('inicio') }}" class="hover:text-helena-verde">Inicio</a> /
            <a href="{{ route('tienda.categoria', $producto->categoria) }}" class="hover:text-helena-verde">{{ $producto->categoria->nombre }}</a> /
            <span class="text-stone-800">{{ $producto->nombre }}</span>
        </nav>

        <div class="mt-6 grid gap-10 md:grid-cols-2"
             x-data="{
                portada: @js($portada),
                datos: @js($datosVariantes),
                variante: @js($varianteInicial?->id),
                actual: @js($inicial['imagen'] ?? $portada),
                elegir(id) {
                    this.variante = id;
                    {{-- Si el tamaño no tiene imagen propia se conserva la imagen principal --}}
                    this.actual = this.datos[id]?.imagen ?? this.portada;
                },
             }">
            <div>
                <div class="aspect-square overflow-hidden rounded-xl bg-helena-crema">
                    @if ($hayImagen)
                        <img x-show="actual" :src="actual" src="{{ $inicial['imagen'] ?? $portada }}" alt="{{ $producto->nombre }}" class="h-full w-full object-contain">
                        <div x-show="!actual" x-cloak class="h-full w-full"><x-tienda.imagen :producto="$producto" url="" class="h-full w-full" /></div>
                    @else
                        <x-tienda.imagen :producto="$producto" class="h-full w-full" />
                    @endif
                </div>
                @if ($imagenes->count() > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($imagenes as $url)
                            <button type="button" @click="actual = @js($url)" class="aspect-square overflow-hidden rounded-md border-2 bg-helena-crema" :class="actual === @js($url) ? 'border-helena-verde' : 'border-transparent'">
                                <img src="{{ $url }}" alt="" class="h-full w-full object-contain">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if ($producto->marca)
                    <p class="text-sm uppercase tracking-wider text-stone-500">{{ $producto->marca->nombre }}</p>
                @endif
                <h1 class="mt-2 font-serif text-4xl font-semibold text-stone-900">{{ $producto->nombre }}</h1>

                <p class="mt-4 text-2xl" aria-live="polite">
                    <span class="font-semibold" :class="datos[variante]?.anterior && 'text-rose-700'" x-text="datos[variante]?.precio">{{ $inicial['precio'] ?? \App\Support\Precio::formato($producto->precioFinal()) }}</span>
                    <span class="ml-2 text-lg text-stone-400 line-through" x-show="datos[variante]?.anterior" x-text="datos[variante]?.anterior" @if (! ($inicial['anterior'] ?? null)) x-cloak @endif>{{ $inicial['anterior'] ?? '' }}</span>
                </p>

                @if ($producto->descripcion)
                    <div class="mt-6 text-stone-600 leading-relaxed">{!! nl2br(e($producto->descripcion)) !!}</div>
                @endif

                @if ($variantes->sum('stock') > 0)
                    <form method="POST" action="{{ route('carrito.agregar') }}" class="mt-8 space-y-6">
                        @csrf

                        @if ($variantes->count() > 1)
                            <fieldset>
                                <legend class="text-sm font-semibold">Tamaño</legend>
                                <div class="mt-3 flex flex-wrap gap-3">
                                    @foreach ($variantes as $variante)
                                        <label @class(['cursor-pointer', 'cursor-not-allowed opacity-40' => $variante->stock < 1]) title="{{ $variante->etiqueta() }}{{ $variante->stock < 1 ? ' (agotado)' : '' }}">
                                            <input type="radio" name="producto_color_id" value="{{ $variante->id }}" class="peer sr-only"
                                                   @change="elegir({{ $variante->id }})" @disabled($variante->stock < 1) @checked($variante->is($varianteInicial))>
                                            <span class="block rounded-full border border-stone-300 px-4 py-2 text-sm peer-checked:border-helena-verde peer-checked:bg-helena-verde peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-helena-verde">
                                                {{ $variante->etiqueta() }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @else
                            @if ($varianteInicial->tamano)
                                <p class="text-sm"><span class="font-semibold">Tamaño:</span> {{ $varianteInicial->tamano }}</p>
                            @endif
                            <input type="hidden" name="producto_color_id" value="{{ $varianteInicial->id }}">
                        @endif

                        <div class="flex items-end gap-4">
                            <div>
                                <label for="cantidad" class="text-sm font-semibold">Cantidad</label>
                                <input id="cantidad" type="number" name="cantidad" value="1" min="1" :max="datos[variante]?.stock" class="mt-2 w-24 rounded-md border-stone-300">
                            </div>
                            <button class="flex-1 rounded-full bg-helena-oscuro px-6 py-3 text-sm font-semibold text-white hover:bg-helena-verde transition">Agregar al carrito</button>
                        </div>
                        <p class="text-sm text-stone-500" x-text="datos[variante]?.stock <= 3 ? '¡Últimas ' + datos[variante].stock + ' unidades!' : 'En stock'"></p>
                    </form>
                @else
                    <p class="mt-8 rounded-md bg-stone-100 px-4 py-3 text-sm font-medium text-stone-600">Producto agotado por el momento.</p>
                @endif

                <dl class="mt-10 border-t border-stone-200 pt-6 text-sm grid grid-cols-2 gap-y-2">
                    <dt class="text-stone-500">Categoría</dt>
                    <dd>{{ $producto->categoria->nombre }}</dd>
                    @if ($producto->sku)
                        <dt class="text-stone-500">SKU</dt>
                        <dd>{{ $producto->sku }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        @if ($relacionados->isNotEmpty())
            <section class="mt-20">
                <h2 class="font-serif text-2xl font-semibold">También te puede gustar</h2>
                <div class="mt-6 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-10">
                    @foreach ($relacionados as $relacionado)
                        <x-tienda.producto-card :producto="$relacionado" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-tienda-layout>
