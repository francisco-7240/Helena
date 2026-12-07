<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo de ejemplo para la tienda Helena.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $marca = Marca::firstOrCreate(['slug' => 'helena'], ['nombre' => 'Helena', 'descripcion' => 'Cuido de ti.']);

        // [nombre, descripción, precio, oferta, destacado, tamaños [tamaño => precio]]
        $catalogo = [
            'Cuidado capilar' => [
                ['Raíz Viva', 'Shampoo natural. Limpieza suave para volver a lo esencial.', 42000, null, true, ['250 ml' => 42000, '500 ml' => 68000]],
                ['Acondicionador', 'Suavidad, brillo y calma en cada lavado.', 38000, null, true, ['250 ml' => 38000, '500 ml' => 62000]],
                ['Tratamiento Capilar', 'Nutrición profunda para días de reparación.', 48000, 43000, true, ['300 g' => null]],
                ['Keratina de Aguacate', 'Transforma la textura, conserva tu esencia.', 55000, null, true, ['120 ml' => 55000, '250 ml' => 89000]],
            ],
            'Cuidado facial' => [
                ['Jabón Facial', 'Jabón artesanal de limpieza suave para tu rostro.', 18000, null, false, ['90 g' => null]],
            ],
        ];

        foreach ($catalogo as $nombreCategoria => $productos) {
            $categoria = Categoria::firstOrCreate(
                ['slug' => Str::slug($nombreCategoria)],
                ['nombre' => $nombreCategoria, 'descripcion' => "Rituales de {$nombreCategoria} para volver a ti."],
            );

            foreach ($productos as [$nombre, $descripcion, $precio, $oferta, $destacado, $tamanos]) {
                $producto = Producto::firstOrCreate(
                    ['slug' => Str::slug($nombre)],
                    [
                        'categoria_id' => $categoria->id,
                        'marca_id' => $marca->id,
                        'nombre' => $nombre,
                        'sku' => 'HEL-'.strtoupper(Str::random(6)),
                        'descripcion' => $descripcion,
                        'precio' => $precio,
                        'precio_oferta' => $oferta,
                        'destacado' => $destacado,
                    ],
                );

                if (! $producto->productoColores()->exists()) {
                    foreach (array_keys($tamanos) as $posicion => $tamano) {
                        $producto->productoColores()->create([
                            'tamano' => $tamano,
                            'precio' => $tamanos[$tamano],
                            'stock' => 20,
                            'es_predeterminado' => $posicion === 0,
                        ]);
                    }
                }
            }
        }
    }
}
