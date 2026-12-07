<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tarifas de envío por ubicación (reemplaza el costo fijo y el envío gratis).
 *
 * departamento y ciudad vacíos = tarifa general para todo el país;
 * sólo departamento = tarifa del departamento; departamento y ciudad = tarifa de la ciudad.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tarifas_envio', function (Blueprint $table) {
            $table->id();
            $table->string('departamento', 60)->nullable();
            $table->string('ciudad', 100)->nullable();
            $table->decimal('costo', 10, 2);
            $table->timestamps();

            $table->unique(['departamento', 'ciudad']);
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('departamento', 60)->nullable()->after('ciudad');
        });

        // La tarifa general arranca con el costo de envío que la tienda usaba hasta ahora.
        $costoActual = DB::table('contenidos')->where('clave', 'general.envios.envio')->value('valor')
            ?? env('TIENDA_ENVIO', 12000);

        DB::table('tarifas_envio')->insert([
            'departamento' => null,
            'ciudad' => null,
            'costo' => (float) $costoActual,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('contenidos')->whereIn('clave', ['general.envios.envio', 'general.envios.envio_gratis_desde'])->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('departamento');
        });

        Schema::dropIfExists('tarifas_envio');
    }
};
