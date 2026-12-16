{{-- Widget anti-bots de Cloudflare Turnstile. No muestra nada si las claves no están configuradas. --}}
@if (\App\Rules\Turnstile::activo())
    <div class="mt-4">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="es"></div>
        <x-input-error :messages="$errors->get('cf-turnstile-response')" class="mt-2" />
    </div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
