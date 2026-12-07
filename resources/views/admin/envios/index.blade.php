<x-admin-layout titulo="Envíos">
    <p class="mb-6 max-w-3xl text-sm text-stone-600">
        El costo de envío se calcula según la ubicación que el cliente elige al finalizar la compra. Se usa la tarifa más específica:
        primero la de su <strong>ciudad</strong>, luego la de su <strong>departamento</strong> y, si no hay ninguna, la
        <strong>tarifa general</strong> para el resto del país. No hay envío gratis.
    </p>

    {{-- Nueva tarifa --}}
    <form method="POST" action="{{ route('admin.envios.store') }}" class="mb-8 grid gap-4 rounded-xl bg-white p-6 shadow-sm sm:grid-cols-[1fr_1fr_10rem_auto] sm:items-end">
        @csrf
        <div>
            <x-input-label for="departamento" value="Departamento" />
            <select id="departamento" name="departamento" required class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                <option value="">Selecciona…</option>
                @foreach ($departamentos as $departamento)
                    <option value="{{ $departamento }}" @selected(old('departamento') === $departamento)>{{ $departamento }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="ciudad" value="Ciudad (vacío = todo el departamento)" />
            <x-text-input id="ciudad" name="ciudad" class="mt-1 block w-full text-sm" :value="old('ciudad')" placeholder="Ej: Neiva" />
        </div>
        <div>
            <x-input-label for="costo" value="Costo" />
            <x-text-input id="costo" name="costo" type="number" min="0" step="any" class="mt-1 block w-full text-sm" :value="old('costo')" required />
        </div>
        <x-admin.boton>Agregar tarifa</x-admin.boton>
    </form>

    {{-- Tarifas actuales --}}
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Ubicación</th>
                    <th class="px-4 py-3 font-medium">Costo de envío</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($tarifas as $tarifa)
                    <tr @class(['bg-helena-crema/40' => $tarifa->esGeneral()])>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $tarifa->ubicacion() }}</span>
                            @if ($tarifa->esGeneral())
                                <span class="block text-xs text-stone-500">Se aplica cuando la ubicación no tiene una tarifa propia.</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <form id="tarifa-{{ $tarifa->id }}" method="POST" action="{{ route('admin.envios.update', $tarifa) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <span class="text-stone-500">{{ config('tienda.moneda') }}</span>
                                <input type="number" name="costo" min="0" step="any" value="{{ (float) $tarifa->costo }}" required
                                       aria-label="Costo de envío para {{ $tarifa->ubicacion() }}"
                                       class="w-32 rounded-md border-gray-300 text-sm">
                                <button class="rounded-md border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50">Guardar</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @unless ($tarifa->esGeneral())
                                <x-admin.eliminar :action="route('admin.envios.destroy', $tarifa)" mensaje="¿Eliminar esta tarifa? Esa ubicación pasará a usar la tarifa del departamento o la general." />
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>
