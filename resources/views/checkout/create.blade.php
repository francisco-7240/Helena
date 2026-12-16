<x-tienda-layout titulo="Finalizar compra">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="font-serif text-4xl font-semibold">Finalizar compra</h1>

        @guest
            <p class="mt-3 text-sm text-stone-600">
                ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="text-helena-verde hover:underline">Inicia sesión</a> para ver tus pedidos más tarde.
            </p>
        @endguest

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-10 lg:grid-cols-[1fr_380px]"
              x-data="{
                  tarifas: @js($tarifas),
                  subtotal: {{ $subtotal }},
                  departamento: @js(old('departamento', '')),
                  ciudad: @js(old('ciudad', '')),
                  normalizar(texto) {
                      return (texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
                  },
                  {{-- Misma regla que el servidor: ciudad, luego departamento, luego tarifa general --}}
                  get envio() {
                      if (! this.departamento) { return null; }
                      const d = this.normalizar(this.departamento);
                      const c = this.normalizar(this.ciudad);
                      return this.tarifas.ciudades[d + '|' + c] ?? this.tarifas.departamentos[d] ?? this.tarifas.general;
                  },
                  dinero(valor) {
                      return @js(config('tienda.moneda')) + ' ' + Number(valor).toLocaleString('es-CO', { minimumFractionDigits: {{ (int) config('tienda.decimales') }}, maximumFractionDigits: {{ (int) config('tienda.decimales') }} });
                  },
              }">
            @csrf
            <div class="space-y-8">
                <section class="rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="font-semibold text-lg">Datos de contacto y envío</h2>
                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-input-label for="nombre" value="Nombre completo" />
                            <x-text-input id="nombre" name="nombre" class="mt-1 block w-full" :value="old('nombre', $usuario?->name)" required />
                            <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="email" value="Correo electrónico" />
                            <x-text-input id="email" type="email" name="email" class="mt-1 block w-full" :value="old('email', $usuario?->email)" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="telefono" value="Teléfono" />
                            <x-text-input id="telefono" name="telefono" class="mt-1 block w-full" :value="old('telefono')" required />
                            <x-input-error :messages="$errors->get('telefono')" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="direccion" value="Dirección" />
                            <x-text-input id="direccion" name="direccion" class="mt-1 block w-full" :value="old('direccion')" required />
                            <x-input-error :messages="$errors->get('direccion')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="departamento" value="Departamento" />
                            <select id="departamento" name="departamento" x-model="departamento" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Selecciona…</option>
                                @foreach ($departamentos as $departamento)
                                    <option value="{{ $departamento }}" @selected(old('departamento') === $departamento)>{{ $departamento }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('departamento')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="ciudad" value="Ciudad o municipio" />
                            <x-text-input id="ciudad" name="ciudad" x-model.debounce.300ms="ciudad" class="mt-1 block w-full" :value="old('ciudad')" required />
                            <x-input-error :messages="$errors->get('ciudad')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="codigo_postal" value="Código postal (opcional)" />
                            <x-text-input id="codigo_postal" name="codigo_postal" class="mt-1 block w-full" :value="old('codigo_postal')" />
                            <x-input-error :messages="$errors->get('codigo_postal')" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="notas" value="Notas del pedido (opcional)" />
                            <textarea id="notas" name="notas" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notas') }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="font-semibold text-lg">Método de pago</h2>
                    <div class="mt-4 space-y-3">
                        @php($metodos = \App\Models\Pedido::metodosDisponibles())
                        @if ($metodos === [])
                            {{-- Faltan las llaves de Wompi en el .env (ver config/wompi.php) --}}
                            <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                El pago en línea no está disponible en este momento. Por favor inténtalo más tarde o escríbenos.
                            </p>
                        @endif
                        @foreach ($metodos as $valor => $texto)
                            <label class="flex items-center gap-3 rounded-md border border-stone-200 p-4 cursor-pointer has-[:checked]:border-stone-900">
                                <input type="radio" name="metodo_pago" value="{{ $valor }}" class="text-stone-900 focus:ring-stone-900" @checked(old('metodo_pago', array_key_first($metodos)) === $valor)>
                                <span>
                                    <span class="block text-sm font-medium">{{ $texto }}</span>
                                    @if ($valor === 'wompi')
                                        <span class="block text-xs text-stone-500">Pagas de forma segura con Wompi (Bancolombia): tarjeta débito o crédito, PSE, Nequi, Daviplata o botón Bancolombia.</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                        <x-input-error :messages="$errors->get('metodo_pago')" class="mt-1" />
                    </div>
                </section>
            </div>

            <aside class="rounded-xl bg-white p-6 shadow-sm h-fit">
                <h2 class="font-semibold text-lg">Tu pedido</h2>
                <ul class="mt-4 divide-y divide-stone-100 text-sm">
                    @foreach ($lineas as $linea)
                        <li class="flex justify-between gap-4 py-3">
                            <span>
                                {{ $linea->producto->nombre }}
                                @if ($linea->variante->tamano)
                                    <span class="text-stone-500">({{ $linea->variante->tamano }})</span>
                                @endif
                                × {{ $linea->cantidad }}
                            </span>
                            <span class="whitespace-nowrap">@precio($linea->subtotal)</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-4 space-y-3 border-t border-stone-200 pt-4 text-sm" aria-live="polite">
                    <div class="flex justify-between">
                        <dt class="text-stone-600">Subtotal</dt>
                        <dd>@precio($subtotal)</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-600">Envío</dt>
                        <dd class="text-right" :class="envio === null && 'text-stone-500'" x-text="envio === null ? 'Elige tu departamento' : dinero(envio)">Elige tu departamento</dd>
                    </div>
                    <div class="flex justify-between border-t border-stone-200 pt-3 text-base font-semibold">
                        <dt>Total</dt>
                        <dd x-text="dinero(subtotal + (envio ?? 0))">@precio($subtotal)</dd>
                    </div>
                </dl>
                <label class="mt-6 flex items-start gap-3 text-xs leading-relaxed text-stone-600">
                    <input type="checkbox" name="acepto_terminos" value="1" required @checked(old('acepto_terminos'))
                           class="mt-0.5 rounded border-gray-300 text-helena-verde focus:ring-helena-verde">
                    <span>
                        Acepto los <a href="{{ route('terminos') }}" target="_blank" class="text-helena-verde underline">términos y condiciones</a>
                        y autorizo el tratamiento de mis datos personales según la
                        <a href="{{ route('politica-privacidad') }}" target="_blank" class="text-helena-verde underline">política de privacidad</a>.
                    </span>
                </label>
                <x-input-error :messages="$errors->get('acepto_terminos')" class="mt-1" />
                <button @disabled($metodos === []) class="mt-4 w-full rounded-full bg-helena-oscuro px-6 py-3 text-sm font-semibold text-white hover:bg-helena-verde disabled:cursor-not-allowed disabled:opacity-40">
                    {{ $metodos === [] ? 'Pago no disponible' : 'Confirmar y pagar' }}
                </button>
            </aside>
        </form>
    </div>
</x-tienda-layout>
