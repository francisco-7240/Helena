<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Etapas de la línea de tiempo "Nuestra historia" de la página Nosotros.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('historia_hitos', function (Blueprint $table) {
            $table->id();
            $table->string('etiqueta', 60);
            $table->string('titulo');
            $table->text('texto')->nullable();
            $table->string('imagen')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        $etapas = [
            ['El comienzo', 'Una necesidad personal', 'Helena Baüt nació de la búsqueda de productos de cuidado elaborados con buenos ingredientes y con la menor cantidad posible de componentes sintéticos.'],
            ['Primeros pasos', 'Jabones y shampoo en barra', 'Comenzamos con jabones y shampoo en barra, hechos con cuidado y pensados para el uso diario.'],
            ['Crecimos contigo', 'Nuestra línea capilar', 'Escuchamos a nuestras clientas y fuimos construyendo, paso a paso, nuestra línea de cuidado capilar.'],
            ['Hoy', 'Cuidado consciente', 'Seguimos haciendo lo mismo: crear productos de buena calidad y elegir cuidadosamente aquello que ponemos en ellos.'],
        ];

        foreach ($etapas as $indice => [$etiqueta, $titulo, $texto]) {
            DB::table('historia_hitos')->insert([
                'etiqueta' => $etiqueta,
                'titulo' => $titulo,
                'texto' => $texto,
                'orden' => $indice + 1,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historia_hitos');
    }
};
