<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las variantes de producto pasan de "color" a "tamaño": cada una puede tener
 * su propio precio, precio de oferta e imagen.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('producto_colores', function (Blueprint $table) {
            $table->string('tamano', 60)->nullable()->after('color_id');
            $table->decimal('precio', 10, 2)->nullable()->after('tamano');
            $table->decimal('precio_oferta', 10, 2)->nullable()->after('precio');
            $table->string('imagen')->nullable()->after('precio_oferta');
        });

        // Las variantes que tenían color conservan su nombre como tamaño.
        DB::table('producto_colores')
            ->whereNotNull('color_id')
            ->orderBy('id')
            ->each(function (object $variante) {
                $nombre = DB::table('colores')->where('id', $variante->color_id)->value('nombre');
                DB::table('producto_colores')->where('id', $variante->id)->update(['tamano' => $nombre]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('producto_colores', function (Blueprint $table) {
            $table->dropColumn(['tamano', 'precio', 'precio_oferta', 'imagen']);
        });
    }
};
