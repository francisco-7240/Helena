<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verifica con Cloudflare el token del widget Turnstile (anti-bots).
 *
 * Solo se aplica cuando TURNSTILE_SITE_KEY y TURNSTILE_SECRET_KEY están configuradas.
 */
class Turnstile implements ValidationRule
{
    private const URL_VERIFICACION = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function activo(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    /**
     * Reglas para el campo "cf-turnstile-response" (vacías si Turnstile no está configurado).
     *
     * @return array<string, array<int, mixed>>
     */
    public static function reglas(): array
    {
        return self::activo() ? ['cf-turnstile-response' => ['required', 'string', new self]] : [];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $respuesta = Http::asForm()->timeout(5)->post(self::URL_VERIFICACION, [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

            $valido = $respuesta->successful() && $respuesta->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile: no se pudo verificar el token', ['error' => $e->getMessage()]);
            $valido = false;
        }

        if (! $valido) {
            $fail('No pudimos verificar que no eres un robot. Inténtalo de nuevo.');
        }
    }
}
