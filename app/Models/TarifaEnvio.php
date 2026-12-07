<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Costo de envío para una ubicación. Sin departamento ni ciudad es la tarifa general del país.
 */
class TarifaEnvio extends Model
{
    protected $table = 'tarifas_envio';

    protected $fillable = [
        'departamento',
        'ciudad',
        'costo',
    ];

    protected $casts = [
        'costo' => 'decimal:2',
    ];

    public function esGeneral(): bool
    {
        return $this->departamento === null && $this->ciudad === null;
    }

    /**
     * Descripción legible de la ubicación que cubre.
     */
    public function ubicacion(): string
    {
        return match (true) {
            $this->esGeneral() => 'Resto del país',
            $this->ciudad !== null => "{$this->ciudad} ({$this->departamento})",
            default => "{$this->departamento} (todo el departamento)",
        };
    }
}
