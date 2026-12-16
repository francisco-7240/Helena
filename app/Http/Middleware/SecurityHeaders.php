<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas del sitio.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self)');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Con el servidor de desarrollo de Vite (npm run dev) los recursos vienen de otro origen.
        if (! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->politicaDeContenido($request));
        }

        return $response;
    }

    /**
     * Content-Security-Policy del sitio.
     *
     * - Scripts: solo los propios (Vite). 'unsafe-eval' es necesario para Alpine.js,
     *   que evalúa las expresiones de x-data / @click. No se permite JavaScript en línea.
     * - Estilos: los propios y Bunny Fonts; 'unsafe-inline' solo para atributos style.
     * - Formularios: la tienda y el Web Checkout de Wompi.
     * - Cloudflare Turnstile se permite solo cuando está configurado.
     */
    private function politicaDeContenido(Request $request): string
    {
        $turnstile = filled(config('services.turnstile.site_key')) ? ' https://challenges.cloudflare.com' : '';

        $directivas = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-eval'{$turnstile}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: blob:",
            "connect-src 'self'{$turnstile}",
            "frame-src 'self'{$turnstile}",
            "form-action 'self' https://checkout.wompi.co",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ];

        if ($request->isSecure()) {
            $directivas[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directivas);
    }
}
