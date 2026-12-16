<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_respuestas_llevan_las_cabeceras_de_seguridad(): void
    {
        $respuesta = $this->get('https://localhost/')->assertOk();

        $respuesta->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self)')
            ->assertHeaderMissing('X-Powered-By');

        $politica = $respuesta->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'unsafe-eval'", $politica);
        $this->assertStringContainsString('form-action \'self\' https://checkout.wompi.co', $politica);
        $this->assertStringNotContainsString('*', $politica);
        $this->assertStringNotContainsString('challenges.cloudflare.com', $politica);
    }

    public function test_hsts_solo_se_envia_por_https(): void
    {
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }
}
