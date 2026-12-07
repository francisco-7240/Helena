<?php

namespace App\Models;

use App\Support\ArchivoSubido;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Etapa de la línea de tiempo "Nuestra historia". "imagen" es una ruta del disco "public".
 */
class HistoriaHito extends Model
{
    use HasFactory;

    protected $table = 'historia_hitos';

    protected $fillable = [
        'etiqueta',
        'titulo',
        'texto',
        'imagen',
        'orden',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    /**
     * Etapas visibles, en orden.
     */
    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('id');
    }

    public function imagenUrl(): ?string
    {
        return $this->imagen ? ArchivoSubido::url($this->imagen) : null;
    }
}
