<?php

use App\Models\Pedido;
use App\Models\User;
use App\Services\Wompi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Cancela los pedidos pagados con Wompi que siguen pendientes después del plazo para pagar
 * (más 15 minutos de margen para pagos que tardan, como PSE) y devuelve su stock.
 */
Artisan::command('pedidos:cancelar-vencidos', function (Wompi $wompi) {
    $limite = now()->subMinutes(config('wompi.minutos_para_pagar') + 15);
    $cancelados = 0;

    Pedido::where('metodo_pago', 'wompi')
        ->where('estado', 'pendiente')
        ->where('created_at', '<', $limite)
        ->each(function (Pedido $pedido) use ($wompi, &$cancelados) {
            // Antes de cancelar se pregunta a Wompi por si el aviso del pago no llegó.
            $transaccion = $pedido->wompi_transaccion_id
                ? $wompi->consultarTransaccion($pedido->wompi_transaccion_id)
                : $wompi->buscarTransaccionDelPedido($pedido);

            if ($transaccion) {
                $wompi->aplicarTransaccion($transaccion);
                $pedido->refresh();
            }

            if ($pedido->estado === 'pendiente') {
                DB::transaction(function () use ($pedido) {
                    $pedido->devolverStock();
                    $pedido->update(['estado' => 'cancelado']);
                });
                $cancelados++;
            }
        });

    $this->info("Pedidos vencidos cancelados: {$cancelados}");
})->purpose('Cancela los pedidos de Wompi que no se pagaron a tiempo y devuelve su stock');

/*
 * Da el rol de administrador a un usuario ya registrado: php artisan usuarios:hacer-admin correo@ejemplo.com
 */
Artisan::command('usuarios:hacer-admin {email}', function (string $email) {
    $usuario = User::where('email', $email)->first();

    if (! $usuario) {
        $this->error("No existe un usuario con el correo {$email}.");

        return 1;
    }

    Role::findOrCreate('admin');
    $usuario->assignRole('admin');
    $this->info("{$usuario->name} ({$email}) ahora es administrador.");

    return 0;
})->purpose('Da el rol de administrador a un usuario existente');

Schedule::command('pedidos:cancelar-vencidos')->everyTenMinutes()->withoutOverlapping();
