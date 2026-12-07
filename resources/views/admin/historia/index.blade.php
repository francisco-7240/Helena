<x-admin-layout titulo="Nuestra historia">
    <x-slot name="acciones">
        <a href="{{ route('nosotros') }}" target="_blank" class="text-sm text-stone-600 hover:underline">Ver página ↗</a>
    </x-slot>

    <p class="mb-6 max-w-3xl text-sm text-stone-600">
        Estas etapas forman la línea de tiempo «Nuestra historia» de la página Nosotros. Se muestran en el orden indicado
        (de menor a mayor), alternando a izquierda y derecha. La etiqueta puede ser un año (2019) o una etapa (El comienzo).
        El título y el texto de introducción de la sección se cambian en «Contenido del sitio → Nosotros».
    </p>

    {{-- Nueva etapa --}}
    <details class="mb-8 rounded-xl bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer px-6 py-4 font-semibold">+ Agregar etapa</summary>
        <form method="POST" action="{{ route('admin.historia.store') }}" enctype="multipart/form-data" class="grid gap-4 border-t border-stone-100 px-6 py-6 md:grid-cols-2">
            @csrf
            <div>
                <x-input-label for="etiqueta" value="Año o etapa" />
                <x-text-input id="etiqueta" name="etiqueta" class="mt-1 block w-full" :value="old('etiqueta')" placeholder="Ej: 2021 o Primeros pasos" required />
            </div>
            <div>
                <x-input-label for="titulo" value="Título" />
                <x-text-input id="titulo" name="titulo" class="mt-1 block w-full" :value="old('titulo')" required />
            </div>
            <div class="md:col-span-2">
                <x-input-label for="texto" value="Texto" />
                <textarea id="texto" name="texto" rows="3" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ old('texto') }}</textarea>
            </div>
            <div>
                <x-input-label for="imagen" value="Foto (opcional)" />
                <input id="imagen" type="file" name="imagen" accept="image/*" class="mt-2 block text-sm">
            </div>
            <div>
                <x-input-label for="orden" value="Orden (vacío = al final)" />
                <x-text-input id="orden" name="orden" type="number" min="0" class="mt-1 block w-28" :value="old('orden')" />
            </div>
            <div class="md:col-span-2">
                <x-admin.boton>Agregar etapa</x-admin.boton>
            </div>
        </form>
    </details>

    {{-- Etapas actuales --}}
    @if ($hitos->isEmpty())
        <p class="rounded-xl bg-white p-6 text-sm text-stone-500 shadow-sm">Todavía no hay etapas: la sección «Nuestra historia» solo mostrará el título.</p>
    @else
        <div class="space-y-4">
            @foreach ($hitos as $hito)
                <article @class(['rounded-xl bg-white shadow-sm', 'opacity-60' => ! $hito->activo])>
                    <form id="hito-{{ $hito->id }}" method="POST" action="{{ route('admin.historia.update', $hito) }}" enctype="multipart/form-data"
                          class="grid gap-5 p-5 md:grid-cols-[10rem_1fr]">
                        @csrf
                        @method('PATCH')

                        <div class="space-y-2">
                            @if ($hito->imagenUrl())
                                <img src="{{ $hito->imagenUrl() }}" alt="" class="aspect-[4/3] w-full rounded-lg object-cover">
                                <label class="flex items-center gap-2 text-xs text-rose-700">
                                    <input type="checkbox" name="quitar_imagen" value="1" class="rounded border-gray-300"> Quitar foto
                                </label>
                            @else
                                <div class="flex aspect-[4/3] w-full items-center justify-center rounded-lg bg-stone-100 text-xs text-stone-400">Sin foto</div>
                            @endif
                            <input type="file" name="imagen" accept="image/*" class="block w-full text-xs" aria-label="Cambiar foto">
                        </div>

                        <div class="grid gap-3 text-sm sm:grid-cols-[1fr_2fr_6rem]">
                            <div>
                                <x-input-label :for="'etiqueta-'.$hito->id" value="Año o etapa" />
                                <x-text-input :id="'etiqueta-'.$hito->id" name="etiqueta" class="mt-1 block w-full text-sm" :value="$hito->etiqueta" required />
                            </div>
                            <div>
                                <x-input-label :for="'titulo-'.$hito->id" value="Título" />
                                <x-text-input :id="'titulo-'.$hito->id" name="titulo" class="mt-1 block w-full text-sm" :value="$hito->titulo" required />
                            </div>
                            <div>
                                <x-input-label :for="'orden-'.$hito->id" value="Orden" />
                                <x-text-input :id="'orden-'.$hito->id" name="orden" type="number" min="0" class="mt-1 block w-full text-sm" :value="$hito->orden" />
                            </div>
                            <div class="sm:col-span-3">
                                <x-input-label :for="'texto-'.$hito->id" value="Texto" />
                                <textarea id="texto-{{ $hito->id }}" name="texto" rows="2" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">{{ $hito->texto }}</textarea>
                            </div>
                            <label class="flex items-center gap-2">
                                <input type="hidden" name="activo" value="0">
                                <input type="checkbox" name="activo" value="1" class="rounded border-gray-300" @checked($hito->activo)>
                                Visible
                            </label>
                        </div>
                    </form>
                    <div class="flex items-center justify-between border-t border-stone-100 px-5 py-3 text-sm">
                        <button form="hito-{{ $hito->id }}" class="rounded-md border border-stone-300 px-3 py-1.5 hover:bg-stone-50">Guardar</button>
                        <x-admin.eliminar :action="route('admin.historia.destroy', $hito)" mensaje="¿Eliminar esta etapa de la historia?" />
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-admin-layout>
