<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProteccionAccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_login_se_bloquea_tras_cinco_intentos_fallidos(): void
    {
        $usuario = User::factory()->create();

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta']);
        }

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_recuperar_contrasena_responde_igual_exista_o_no_el_correo(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();
        $mensaje = 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.';

        $this->post('/forgot-password', ['email' => $usuario->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', $mensaje);

        $this->post('/forgot-password', ['email' => 'no-existe@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', $mensaje);

        Notification::assertSentTo($usuario, ResetPassword::class);
    }

    public function test_registro_y_recuperacion_tienen_limite_de_peticiones(): void
    {
        for ($intento = 0; $intento < 5; $intento++) {
            $this->post('/forgot-password', ['email' => "correo{$intento}@example.com"]);
        }
        $this->post('/forgot-password', ['email' => 'otro@example.com'])->assertTooManyRequests();

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post('/register', ['name' => 'x']);
        }
        $this->post('/register', ['name' => 'x'])->assertTooManyRequests();
    }

    public function test_turnstile_no_se_exige_si_no_hay_claves(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('cf-turnstile');

        $this->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'password-seguro-123',
            'password_confirmation' => 'password-seguro-123',
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_con_claves_turnstile_se_exige_y_se_verifica_con_cloudflare(): void
    {
        config(['services.turnstile.site_key' => 'sitio', 'services.turnstile.secret_key' => 'secreto']);
        $usuario = User::factory()->create();

        $this->get('/login')->assertSee('cf-turnstile')->assertSee('challenges.cloudflare.com/turnstile', false);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors('cf-turnstile-response');

        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true])]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password', 'cf-turnstile-response' => 'malo'])
            ->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password', 'cf-turnstile-response' => 'bueno'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($usuario);

        Http::assertSent(fn ($peticion) => $peticion['secret'] === 'secreto' && $peticion['response'] === 'bueno');
    }

    public function test_las_pantallas_y_mensajes_de_acceso_estan_en_espanol(): void
    {
        $this->get('/login')->assertSee('Iniciar sesión')->assertSee('¿Olvidaste tu contraseña?')->assertDontSee('Log in');
        $this->get('/register')->assertSee('Crear cuenta')->assertDontSee('Already registered?');

        $usuario = User::factory()->create();
        $this->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);

        $this->post('/register', [])->assertSessionHasErrors(['email' => 'El campo correo electrónico es obligatorio.']);
    }
}
