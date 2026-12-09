<?php

namespace App\Models;

use App\Services\Wompi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Pedido extends Model
{
    use HasFactory;

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'pagado' => 'Pagado',
        'enviado' => 'Enviado',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    /**
     * Nombres de todos los métodos de pago (incluye los que ya no se ofrecen, para pedidos antiguos).
     */
    public const METODOS_PAGO = [
        'wompi' => 'Pago en línea (tarjeta, PSE, Nequi y más)',
        'transferencia' => 'Transferencia bancaria',
        'contra_entrega' => 'Pago contra entrega',
    ];

    public const ESTADOS_PAGO = [
        'APPROVED' => 'Aprobado',
        'PENDING' => 'En proceso',
        'DECLINED' => 'Rechazado',
        'VOIDED' => 'Anulado',
        'ERROR' => 'Con error',
    ];

    protected $table = 'pedidos';

    protected $fillable = [
        'user_id',
        'codigo',
        'nombre',
        'email',
        'telefono',
        'direccion',
        'ciudad',
        'departamento',
        'codigo_postal',
        'notas',
        'metodo_pago',
        'wompi_transaccion_id',
        'pago_estado',
        'pago_medio',
        'pagado_en',
        'subtotal',
        'envio',
        'total',
        'estado',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'envio' => 'decimal:2',
        'total' => 'decimal:2',
        'pagado_en' => 'datetime',
    ];

    /**
     * Métodos de pago que se ofrecen hoy en el checkout.
     *
     * @return array<string, string>
     */
    public static function metodosDisponibles(): array
    {
        $metodos = ['transferencia' => self::METODOS_PAGO['transferencia']];

        if (app(Wompi::class)->configurado()) {
            $metodos = ['wompi' => self::METODOS_PAGO['wompi'], ...$metodos];
        }

        return $metodos;
    }

    public function getRouteKeyName(): string
    {
        return 'codigo';
    }

    public static function generarCodigo(): string
    {
        do {
            $codigo = 'HEL-'.strtoupper(Str::random(8));
        } while (static::where('codigo', $codigo)->exists());

        return $codigo;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function estadoTexto(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function metodoPagoTexto(): string
    {
        return self::METODOS_PAGO[$this->metodo_pago] ?? $this->metodo_pago;
    }

    public function estadoPagoTexto(): ?string
    {
        return $this->pago_estado ? (self::ESTADOS_PAGO[$this->pago_estado] ?? $this->pago_estado) : null;
    }

    /**
     * Devuelve al inventario las unidades del pedido (al cancelarlo).
     */
    public function devolverStock(): void
    {
        foreach ($this->items()->with('productoColor')->get() as $item) {
            $item->productoColor?->increment('stock', $item->cantidad);
        }
    }

    /**
     * Vuelve a descontar del inventario las unidades del pedido (al reactivar uno cancelado).
     */
    public function descontarStock(): void
    {
        foreach ($this->items()->with('productoColor')->get() as $item) {
            if ($item->productoColor) {
                $item->productoColor->stock = max(0, $item->productoColor->stock - $item->cantidad);
                $item->productoColor->save();
            }
        }
    }
}
