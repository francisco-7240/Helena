<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }

    public function test_un_cliente_no_puede_entrar_al_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_todas_las_rutas_del_panel_exigen_ser_administrador(): void
    {
        $rutasDelPanel = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($ruta) => str_starts_with((string) $ruta->getName(), 'admin.'));

        $this->assertNotEmpty($rutasDelPanel);

        foreach ($rutasDelPanel as $ruta) {
            $this->assertContains('admin', $ruta->gatherMiddleware(), "La ruta {$ruta->getName()} no exige ser administrador.");
        }
    }

    public function test_un_cliente_no_puede_crear_ni_borrar_en_el_panel(): void
    {
        $cliente = User::factory()->create();
        $producto = Producto::factory()->create();

        $this->actingAs($cliente)->post(route('admin.productos.store'), ['nombre' => 'Intruso'])->assertForbidden();
        $this->actingAs($cliente)->delete(route('admin.productos.destroy', $producto))->assertForbidden();
        $this->actingAs($cliente)->patch(route('admin.usuarios.update', $cliente), ['admin' => 1])->assertForbidden();

        $this->assertModelExists($producto);
        $this->assertFalse($cliente->fresh()->esAdmin());
    }

    public function test_un_usuario_registrado_nunca_recibe_el_rol_de_administrador(): void
    {
        Role::findOrCreate('admin');

        $this->post(route('register'), [
            'name' => 'Nuevo',
            'email' => 'nuevo@example.com',
            'password' => 'password-seguro-123',
            'password_confirmation' => 'password-seguro-123',
            'is_admin' => 1,
            'role' => 'admin',
            'roles' => ['admin'],
        ]);

        $this->assertFalse(User::where('email', 'nuevo@example.com')->sole()->esAdmin());
    }

    public function test_el_comando_hace_administrador_a_un_usuario(): void
    {
        $usuario = User::factory()->create(['email' => 'duena@example.com']);

        $this->artisan('usuarios:hacer-admin', ['email' => 'duena@example.com'])->assertSuccessful();
        $this->artisan('usuarios:hacer-admin', ['email' => 'nadie@example.com'])->assertFailed();

        $this->assertTrue($usuario->fresh()->esAdmin());
        $this->actingAs($usuario->fresh())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get(route('admin.productos.index'))->assertRedirect(route('login'));
    }

    public function test_el_admin_ve_las_pantallas_del_panel(): void
    {
        $admin = $this->admin();
        $producto = Producto::factory()->conStock()->create();
        $pedido = Pedido::factory()->create();

        foreach ([
            route('admin.dashboard'),
            route('admin.productos.index'),
            route('admin.productos.create'),
            route('admin.productos.edit', $producto),
            route('admin.categorias.index'),
            route('admin.marcas.index'),
            route('admin.pedidos.index'),
            route('admin.pedidos.show', $pedido),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_el_admin_crea_un_producto_con_tamanos_e_imagenes(): void
    {
        Storage::fake('public');
        $categoria = Categoria::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.productos.store'), [
            'nombre' => 'Bolso Helena',
            'categoria_id' => $categoria->id,
            'precio' => '99.90',
            'estado' => '1',
            'variantes' => [
                ['tamano' => '250 ml', 'precio' => '', 'stock' => 4],
                ['tamano' => '500 ml', 'precio' => '150', 'precio_oferta' => '130', 'stock' => 2, 'imagen' => UploadedFile::fake()->image('grande.jpg')],
            ],
            'imagenes' => [UploadedFile::fake()->image('bolso.jpg')],
        ])->assertSessionHasNoErrors();

        $producto = Producto::sole();
        $this->assertSame('bolso-helena', $producto->slug);
        $this->assertSame(6, $producto->stockTotal());
        $this->assertTrue($producto->imagenes->sole()->es_portada);
        $this->assertSame("productos/{$producto->id}/bolso.jpg", $producto->imagenes->sole()->imagen);
        Storage::disk('public')->assertExists($producto->imagenes->sole()->imagen);

        [$pequeno, $grande] = $producto->productoColores()->orderBy('id')->get()->all();
        $this->assertSame('250 ml', $pequeno->tamano);
        $this->assertNull($pequeno->precio);
        $this->assertNull($pequeno->imagen);
        $this->assertTrue($pequeno->es_predeterminado);
        $this->assertSame('500 ml', $grande->tamano);
        $this->assertSame('150.00', $grande->precio);
        $this->assertSame("productos/{$producto->id}/tamanos/grande.jpg", $grande->imagen);
        Storage::disk('public')->assertExists($grande->imagen);
    }

    public function test_actualizar_un_producto_sincroniza_los_tamanos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('productos/tamanos/viejo.jpg', 'x');
        $producto = Producto::factory()->create();
        $queda = $producto->productoColores()->create(['tamano' => '250 ml', 'stock' => 5, 'imagen' => 'productos/tamanos/viejo.jpg']);
        $sale = $producto->productoColores()->create(['tamano' => '1 litro', 'stock' => 1]);

        $this->actingAs($this->admin())->put(route('admin.productos.update', $producto), [
            'nombre' => $producto->nombre,
            'slug' => $producto->slug,
            'categoria_id' => $producto->categoria_id,
            'precio' => 50,
            'variantes' => [
                ['id' => $queda->id, 'tamano' => '250 ml', 'precio' => 45, 'stock' => 7, 'quitar_imagen' => '1'],
                ['tamano' => '500 ml', 'stock' => 3],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($sale);
        $queda->refresh();
        $this->assertSame(7, $queda->stock);
        $this->assertSame('45.00', $queda->precio);
        $this->assertNull($queda->imagen);
        Storage::disk('public')->assertMissing('productos/tamanos/viejo.jpg');
        $this->assertSame(['250 ml', '500 ml'], $producto->productoColores()->orderBy('id')->pluck('tamano')->all());
    }

    public function test_los_tamanos_deben_tener_nombre_distinto_y_oferta_menor_que_su_precio(): void
    {
        $datos = [
            'nombre' => 'Shampoo',
            'categoria_id' => Categoria::factory()->create()->id,
            'precio' => 50,
        ];
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.productos.store'), [...$datos, 'variantes' => [
            ['tamano' => '250 ml', 'stock' => 1],
            ['tamano' => '', 'stock' => 1],
        ]])->assertSessionHasErrors('variantes');

        $this->actingAs($admin)->post(route('admin.productos.store'), [...$datos, 'variantes' => [
            ['tamano' => '250 ml', 'stock' => 1],
            ['tamano' => '250 ML', 'stock' => 1],
        ]])->assertSessionHasErrors('variantes.1.tamano');

        $this->actingAs($admin)->post(route('admin.productos.store'), [...$datos, 'variantes' => [
            ['tamano' => '500 ml', 'precio' => 80, 'precio_oferta' => 90, 'stock' => 1],
        ]])->assertSessionHasErrors('variantes.0.precio_oferta');

        $this->assertDatabaseCount('productos', 0);
    }

    public function test_el_precio_de_oferta_debe_ser_menor_al_precio(): void
    {
        $this->actingAs($this->admin())->post(route('admin.productos.store'), [
            'nombre' => 'Bolso',
            'categoria_id' => Categoria::factory()->create()->id,
            'precio' => 50,
            'precio_oferta' => 60,
            'variantes' => [['tamano' => '', 'stock' => 1]],
        ])->assertSessionHasErrors('precio_oferta');
    }

    public function test_cancelar_un_pedido_devuelve_el_stock(): void
    {
        $variante = Producto::factory()->conStock(2)->create()->productoColores->first();
        $pedido = Pedido::factory()->create();
        $pedido->items()->create([
            'producto_id' => $variante->producto_id,
            'producto_color_id' => $variante->id,
            'nombre_producto' => 'Bolso',
            'precio' => 10,
            'cantidad' => 3,
            'subtotal' => 30,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.pedidos.update', $pedido), ['estado' => 'cancelado'])
            ->assertRedirect(route('admin.pedidos.show', $pedido));

        $this->assertSame('cancelado', $pedido->fresh()->estado);
        $this->assertSame(5, $variante->fresh()->stock);
    }

    public function test_no_se_elimina_una_categoria_con_productos(): void
    {
        $categoria = Producto::factory()->create()->categoria;

        $this->actingAs($this->admin())
            ->delete(route('admin.categorias.destroy', $categoria))
            ->assertSessionHasErrors('categoria');

        $this->assertModelExists($categoria);
    }
}
