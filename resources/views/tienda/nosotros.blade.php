<x-tienda-layout titulo="Nosotros">
    {{-- Encabezado --}}
    <section class="bg-helena-rosa">
        <div class="max-w-6xl mx-auto px-6 pt-16 pb-28 text-center">
            <p class="text-xs sm:text-sm text-white">{{ contenido('nosotros.encabezado.etiqueta') }}</p>
            <h1 class="mt-5 font-serif italic text-5xl sm:text-6xl lg:text-7xl leading-[1.05] text-helena-oscuro">
                <x-contenido.titulo clave="nosotros.encabezado" etiqueta="span" clase-destacado="text-helena-verde" />
            </h1>
        </div>
    </section>

    {{-- Sobre Helena Baüt --}}
    <section class="relative">
        <div class="absolute inset-x-0 top-0 h-4 bg-helena-rosa"></div>
        <div class="relative max-w-6xl mx-auto -mt-4 bg-white grid items-center gap-10 md:grid-cols-2">
            <div class="px-6 sm:px-12 py-14">
                <p class="text-xs sm:text-sm font-medium text-helena-oscuro">{{ contenido('nosotros.historia.etiqueta') }}</p>
                <h2 class="mt-4 font-serif italic text-5xl lg:text-6xl leading-[1.05]">
                    <x-contenido.titulo clave="nosotros.historia" etiqueta="span" clase-destacado="text-helena-verde" />
                </h2>
                <div class="mt-8 max-w-md space-y-4 text-sm sm:text-base leading-relaxed text-helena-oscuro/80">
                    @foreach (contenido_parrafos('nosotros.historia.texto') as $parrafo)
                        <p>{!! nl2br(e($parrafo), false) !!}</p>
                    @endforeach
                </div>
            </div>
            <x-foto :src="contenido('nosotros.historia.imagen')" alt="Fundadora de Helena Baüt junto a sus productos" class="block h-auto w-full" relacion="aspect-square" />
        </div>
    </section>

    {{-- Nuestra historia: línea de tiempo (etapas en Admin → Nuestra historia) --}}
    <section class="relative mt-12 overflow-hidden bg-gradient-to-br from-helena-crema via-[#f1e2d4] to-helena-arena">
        @include('partials.hojas', ['clase' => 'pointer-events-none absolute -right-10 bottom-0 h-[30rem] w-[30rem] opacity-40'])
        <div class="relative max-w-6xl mx-auto px-6 sm:px-12 py-24">
            <div class="text-center">
                <p class="text-xs sm:text-sm font-medium uppercase tracking-[0.3em] text-helena-verde">{{ contenido('nosotros.linea_tiempo.etiqueta') }}</p>
                <h2 class="mt-4 font-serif italic text-4xl sm:text-5xl lg:text-6xl"><x-contenido.titulo clave="nosotros.linea_tiempo" etiqueta="span" clase-destacado="text-helena-verde" en-linea /></h2>
                <p class="mx-auto mt-4 max-w-2xl text-sm sm:text-base leading-relaxed text-helena-oscuro/80">{{ contenido_html('nosotros.linea_tiempo.texto') }}</p>
            </div>

            @if ($hitos->isNotEmpty())
                <ol class="relative mt-16">
                    {{-- Línea vertical: a la izquierda en el celular, al centro en computador --}}
                    <span class="absolute left-4 top-2 bottom-2 w-px bg-helena-verde/30 md:left-1/2 md:-translate-x-1/2" aria-hidden="true"></span>

                    @foreach ($hitos as $hito)
                        @php($izquierda = $loop->even)
                        <li class="relative pl-12 pb-14 last:pb-0 md:grid md:grid-cols-2 md:gap-16 md:pl-0">
                            {{-- Punto sobre la línea --}}
                            <span class="absolute left-4 top-1 flex h-4 w-4 -translate-x-1/2 items-center justify-center rounded-full bg-helena-verde ring-4 ring-helena-crema md:left-1/2" aria-hidden="true"></span>

                            {{-- Texto --}}
                            <div @class(['md:pt-0', 'md:col-start-2 md:row-start-1' => ! $izquierda, 'md:col-start-1 md:row-start-1 md:text-right' => $izquierda])>
                                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-helena-verde">{{ $hito->etiqueta }}</p>
                                <h3 class="mt-2 font-serif italic text-3xl leading-tight">{{ $hito->titulo }}</h3>
                                @if ($hito->texto)
                                    <p @class(['mt-3 max-w-md text-sm sm:text-base leading-relaxed text-helena-oscuro/75', 'md:ml-auto' => $izquierda])>{!! nl2br(e($hito->texto), false) !!}</p>
                                @endif
                            </div>

                            {{-- Foto --}}
                            <div @class(['mt-5 md:mt-0', 'md:col-start-1 md:row-start-1' => ! $izquierda, 'md:col-start-2 md:row-start-1' => $izquierda])>
                                @if ($hito->imagenUrl())
                                    <img src="{{ $hito->imagenUrl() }}" alt="{{ $hito->titulo }}" loading="lazy"
                                         @class(['block h-auto w-full max-w-md rounded-xl shadow-sm', 'md:ml-auto' => ! $izquierda])>
                                @else
                                    <div @class(['aspect-[4/3] w-full max-w-md rounded-xl bg-gradient-to-br from-helena-arena via-white/60 to-[#e6d6c8]', 'md:ml-auto' => ! $izquierda]) aria-hidden="true"></div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>

    {{-- Más allá del cabello --}}
    <section class="py-20">
        <div class="max-w-6xl mx-auto px-6 sm:px-12 grid items-center gap-12 md:grid-cols-[0.85fr_1fr]">
            <x-foto :src="contenido('nosotros.mas_alla.imagen')" alt="Mujer con cabello rizado y flores" class="block h-auto w-full" relacion="aspect-[4/5]" />
            <div>
                <p class="text-xs sm:text-sm font-semibold text-helena-oscuro">{{ contenido('nosotros.mas_alla.etiqueta') }}</p>
                <div class="mt-4 max-w-md space-y-4 text-sm sm:text-base leading-relaxed text-helena-oscuro/80">
                    @foreach (contenido_parrafos('nosotros.mas_alla.texto') as $parrafo)
                        <p>{!! nl2br(e($parrafo), false) !!}</p>
                    @endforeach
                </div>
                <p class="mt-10 font-serif text-5xl lg:text-6xl leading-[1.05]">
                    <x-contenido.titulo clave="nosotros.mas_alla" clase-destacado="text-helena-verde" />
                </p>
                <p class="mt-6 text-xs font-semibold text-helena-oscuro">{{ contenido('nosotros.mas_alla.firma') }}</p>
                <x-tienda.boton-flecha :href="route('autocuidado')" class="mt-6">{{ contenido('nosotros.mas_alla.boton') }}</x-tienda.boton-flecha>
            </div>
        </div>
    </section>
</x-tienda-layout>
