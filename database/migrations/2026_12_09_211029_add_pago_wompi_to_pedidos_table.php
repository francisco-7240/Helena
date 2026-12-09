<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos del pago en línea con Wompi y método de pago como texto libre
 * (antes era una lista fija que no incluía "wompi").
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('metodo_pago', 30)->default('transferencia')->change();
            $table->string('wompi_transaccion_id', 60)->nullable()->after('metodo_pago');
            $table->string('pago_estado', 20)->nullable()->after('wompi_transaccion_id');
            $table->string('pago_medio', 40)->nullable()->after('pago_estado');
            $table->timestamp('pagado_en')->nullable()->after('pago_medio');

            $table->index('wompi_transaccion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex(['wompi_transaccion_id']);
            $table->dropColumn(['wompi_transaccion_id', 'pago_estado', 'pago_medio', 'pagado_en']);
        });
    }
};
