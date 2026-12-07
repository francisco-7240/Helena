<?php

namespace Tests\Feature;

use App\Models\HistoriaHito;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HistoriaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }

    public function test_nosotros_muestra_la_linea_de_tiempo_en_orden_sin_las_etapas_ocultas(): void
    {
        HistoriaHito::query()->delete();
        HistoriaHito::factory()->create(['etiqueta' => '2023', 'titulo' => 'Llegamos a Neiva', 'orden' => 2]);
        HistoriaHito::factory()->create(['etiqueta' => '2019', 'titulo' => 'El primer jabón', 'orden' => 1]);
        HistoriaHito::factory()->oculto()->create(['titulo' => 'Etapa oculta']);

        $this->get(route('nosotros'))
            ->assertOk()
            ->assertSeeInOrder(['2019', 'El primer jabón', '2023', 'Llegamos a Neiva'])
            ->assertDontSee('Etapa oculta');
    }

    public function test_la_migracion_crea_las_etapas_iniciales(): void
    {
        $this->assertSame(['El comienzo', 'Primeros pasos', 'Crecimos contigo', 'Hoy'], HistoriaHito::visibles()->pluck('etiqueta')->all());
    }

    public function test_el_admin_agrega_una_etapa_con_foto_al_final(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post(route('admin.historia.store'), [
            'etiqueta' => '2026',
            'titulo' => 'Tienda en línea',
            'texto' => 'Abrimos nuestra tienda.',
            'imagen' => UploadedFile::fake()->image('Tienda en linea.jpg'),
        ])->assertRedirect(route('admin.historia.index'));

        $hito = HistoriaHito::where('titulo', 'Tienda en línea')->sole();
        $this->assertSame(5, $hito->orden);
        $this->assertTrue($hito->activo);
        $this->assertSame('historia/Tienda en linea.jpg', $hito->imagen);
        Storage::disk('public')->assertExists('historia/Tienda en linea.jpg');
    }

    public function test_el_admin_edita_oculta_y_quita_la_foto_de_una_etapa(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('historia/vieja.jpg', 'x');
        $hito = HistoriaHito::factory()->create(['orden' => 3, 'imagen' => 'historia/vieja.jpg']);

        $this->actingAs($this->admin())->patch(route('admin.historia.update', $hito), [
            'etiqueta' => 'Hoy',
            'titulo' => 'Seguimos creciendo',
            'orden' => '',
            'activo' => '0',
            'quitar_imagen' => '1',
        ])->assertSessionHasNoErrors();

        $hito->refresh();
        $this->assertSame('Seguimos creciendo', $hito->titulo);
        $this->assertSame(3, $hito->orden);
        $this->assertFalse($hito->activo);
        $this->assertNull($hito->imagen);
        Storage::disk('public')->assertMissing('historia/vieja.jpg');
    }

    public function test_el_admin_elimina_una_etapa(): void
    {
        $hito = HistoriaHito::factory()->create();

        $this->actingAs($this->admin())->delete(route('admin.historia.destroy', $hito));

        $this->assertModelMissing($hito);
    }

    public function test_la_etapa_requiere_etiqueta_y_titulo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.historia.store'), ['texto' => 'Sin título'])
            ->assertSessionHasErrors(['etiqueta', 'titulo']);
    }

    public function test_un_cliente_no_puede_editar_la_historia(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.historia.index'))
            ->assertForbidden();
    }
}
