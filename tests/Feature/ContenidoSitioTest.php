<?php

namespace Tests\Feature;

use App\Models\Contenido;
use App\Models\User;
use App\Services\Contenidos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContenidoSitioTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }

    public function test_un_cliente_no_puede_editar_el_contenido(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.paginas.index'))
            ->assertForbidden();
    }

    public function test_el_admin_ve_el_editor_de_cada_pagina(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.paginas.index'))->assertOk()->assertSee('Nosotros');

        foreach (array_keys(config('paginas')) as $pagina) {
            $this->actingAs($admin)->get(route('admin.paginas.edit', $pagina))->assertOk();
        }

        $this->actingAs($admin)->get(route('admin.paginas.edit', 'no-existe'))->assertNotFound();
    }

    public function test_el_admin_cambia_un_texto_y_se_ve_en_la_pagina(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.paginas.update', 'nosotros'), [
                'nosotros__encabezado__titulo' => 'Nuestra historia',
            ])
            ->assertRedirect(route('admin.paginas.edit', 'nosotros'))
            ->assertSessionHasNoErrors();

        $this->get(route('nosotros'))
            ->assertOk()
            ->assertSee('Nuestra historia')
            ->assertDontSee('Nacimos para');
    }

    public function test_dejar_un_campo_vacio_vuelve_al_texto_original(): void
    {
        Contenido::create(['clave' => 'nosotros.encabezado.titulo', 'valor' => 'Nuestra historia']);

        $this->actingAs($this->admin())
            ->put(route('admin.paginas.update', 'nosotros'), ['nosotros__encabezado__titulo' => '']);

        $this->assertDatabaseMissing('contenidos', ['clave' => 'nosotros.encabezado.titulo']);
        $this->get(route('nosotros'))->assertSee('Nacimos para');
    }

    public function test_un_texto_igual_al_original_no_se_guarda(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.paginas.update', 'nosotros'), ['nosotros__encabezado__titulo' => 'Nacimos para']);

        $this->assertDatabaseCount('contenidos', 0);
    }

    public function test_el_admin_sube_y_restaura_una_imagen(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen' => UploadedFile::fake()->image('fundadora.jpg'),
        ])->assertSessionHasNoErrors();

        $ruta = Contenido::where('clave', 'nosotros.historia.imagen')->value('valor');
        $this->assertStringStartsWith('storage/contenidos/', $ruta);
        Storage::disk('public')->assertExists(substr($ruta, strlen('storage/')));

        $this->actingAs($admin)->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen_restaurar' => '1',
        ]);

        $this->assertDatabaseMissing('contenidos', ['clave' => 'nosotros.historia.imagen']);
        Storage::disk('public')->assertMissing(substr($ruta, strlen('storage/')));
    }

    public function test_las_imagenes_se_guardan_con_su_nombre_original_sin_sobrescribir(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen' => UploadedFile::fake()->image('Foto fundadora.jpg'),
            'nosotros__mas_alla__imagen' => UploadedFile::fake()->image('Foto fundadora.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contenidos', ['clave' => 'nosotros.historia.imagen', 'valor' => 'storage/contenidos/Foto fundadora.jpg']);
        $this->assertDatabaseHas('contenidos', ['clave' => 'nosotros.mas_alla.imagen', 'valor' => 'storage/contenidos/Foto fundadora-1.jpg']);
        Storage::disk('public')->assertExists(['contenidos/Foto fundadora.jpg', 'contenidos/Foto fundadora-1.jpg']);
    }

    public function test_un_nombre_con_doble_extension_no_se_guarda_como_php(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen' => UploadedFile::fake()->image('shell.php.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contenidos', ['clave' => 'nosotros.historia.imagen', 'valor' => 'storage/contenidos/shell-php.jpg']);
    }

    public function test_no_se_aceptan_svg_ni_archivos_php_disfrazados(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('nosotros__historia__imagen');

        // Archivo real (no "fake") para que el tipo se detecte por su contenido y no por el nombre.
        $ruta = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($ruta, '<?php system($_GET["c"]); ?>');

        $this->actingAs($admin)->put(route('admin.paginas.update', 'nosotros'), [
            'nosotros__historia__imagen' => new UploadedFile($ruta, 'foto.jpg', null, null, true),
        ])->assertSessionHasErrors('nosotros__historia__imagen');

        @unlink($ruta);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_solo_se_aceptan_imagenes(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.paginas.update', 'nosotros'), [
                'nosotros__historia__imagen' => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('nosotros__historia__imagen');
    }

    public function test_la_configuracion_general_cambia_los_datos_de_contacto(): void
    {
        $this->actingAs($this->admin())->put(route('admin.paginas.update', 'general'), [
            'general__contacto__email' => 'hola@helena.test',
        ])->assertSessionHasNoErrors();

        // En cada visita real la configuración se aplica al arrancar la aplicación.
        app(Contenidos::class)->aplicarConfiguracion();

        $this->assertSame('hola@helena.test', config('tienda.email'));
        $this->get(route('inicio'))->assertSee('hola@helena.test');
    }

    public function test_las_politicas_se_muestran_con_los_datos_de_la_tienda(): void
    {
        config(['tienda.email' => 'hola@helena.test']);

        $this->get(route('politica-privacidad'))
            ->assertOk()
            ->assertSee('Política de privacidad y tratamiento de datos personales')
            ->assertSee('hola@helena.test')
            ->assertDontSee('{correo}');

        $this->get(route('terminos'))
            ->assertOk()
            ->assertSee('Derecho de retracto')
            ->assertDontSee('{tienda}');
    }

    public function test_el_admin_edita_una_politica_sin_permitir_html(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.paginas.update', 'privacidad'), [
                'privacidad__documento__contenido' => "## Nueva sección\n\nEscríbenos a {correo}. <script>alert(1)</script>",
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('politica-privacidad'))
            ->assertOk()
            ->assertSee('<h2>Nueva sección</h2>', false)
            ->assertSee(config('tienda.email'))
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
