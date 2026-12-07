<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnviosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }

    private function general(): TarifaEnvio
    {
        return TarifaEnvio::whereNull('departamento')->whereNull('ciudad')->sole();
    }

    public function test_la_migracion_crea_la_tarifa_general(): void
    {
        $this->assertSame('Resto del país', $this->general()->ubicacion());
    }

    public function test_el_admin_agrega_tarifas_por_departamento_y_ciudad(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.envios.store'), ['departamento' => 'Huila', 'ciudad' => '', 'costo' => 8000])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.envios.store'), ['departamento' => 'Huila', 'ciudad' => ' Neiva ', 'costo' => 5000])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tarifas_envio', ['departamento' => 'Huila', 'ciudad' => null, 'costo' => 8000]);
        $this->assertDatabaseHas('tarifas_envio', ['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 5000]);

        $this->actingAs($admin)->get(route('admin.envios.index'))
            ->assertOk()
            ->assertSeeInOrder(['Resto del país', 'Huila (todo el departamento)', 'Neiva (Huila)']);
    }

    public function test_no_se_repite_una_tarifa_para_la_misma_ubicacion(): void
    {
        TarifaEnvio::create(['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 5000]);

        $this->actingAs($this->admin())
            ->post(route('admin.envios.store'), ['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 7000])
            ->assertSessionHasErrors('ciudad');

        $this->assertDatabaseCount('tarifas_envio', 2);
    }

    public function test_el_admin_cambia_el_costo_y_no_puede_borrar_la_tarifa_general(): void
    {
        $admin = $this->admin();
        $general = $this->general();

        $this->actingAs($admin)->patch(route('admin.envios.update', $general), ['costo' => 13000])->assertSessionHasNoErrors();
        $this->assertEquals(13000, $general->fresh()->costo);

        $this->actingAs($admin)->delete(route('admin.envios.destroy', $general))->assertSessionHasErrors('tarifa');
        $this->assertModelExists($general);

        $ciudad = TarifaEnvio::create(['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 5000]);
        $this->actingAs($admin)->delete(route('admin.envios.destroy', $ciudad));
        $this->assertModelMissing($ciudad);
    }

    public function test_el_carrito_no_ofrece_envio_gratis_y_el_checkout_muestra_las_tarifas(): void
    {
        TarifaEnvio::create(['departamento' => 'Huila', 'ciudad' => 'Neiva', 'costo' => 5000]);
        $variante = Producto::factory()->conStock()->create(['precio' => 900000])->productoColores->first();

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->get(route('carrito.index'))
            ->assertOk()
            ->assertDontSee('Gratis')
            ->assertDontSee('gratis')
            ->assertSee('Según tu ubicación');

        $this->withSession(['carrito' => [$variante->id => 1]])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Departamento')
            ->assertSee('huila|neiva', false);
    }

    public function test_un_cliente_no_puede_administrar_envios(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.envios.index'))
            ->assertForbidden();
    }
}
