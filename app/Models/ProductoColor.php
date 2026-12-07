<?php

namespace App\Models;

use App\Support\ArchivoSubido;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductoColor extends Model
{
    use HasFactory;

    protected $table = 'producto_colores';

    protected $fillable = [
        'producto_id',
        'color_id',
        'tamano',
        'precio',
        'precio_oferta',
        'imagen',
        'stock',
        'es_predeterminado',
    ];

    protected $casts = [
        'stock' => 'integer',
        'es_predeterminado' => 'boolean',
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
    ];

    /**
     * Nombre que se muestra de la variante (su tamaño).
     */
    public function etiqueta(): string
    {
        return $this->tamano ?: 'Único';
    }

    /**
     * Precio normal de la variante: el suyo o, si no tiene, el del producto.
     */
    public function precioNormal(): float
    {
        return $this->precio !== null ? (float) $this->precio : (float) $this->producto->precio;
    }

    /**
     * Precio que paga el cliente por esta variante (considera la oferta).
     */
    public function precioFinal(): float
    {
        return $this->enOferta() ? (float) $this->precioOferta() : $this->precioNormal();
    }

    public function enOferta(): bool
    {
        $oferta = $this->precioOferta();

        return $oferta !== null && (float) $oferta < $this->precioNormal();
    }

    /**
     * URL de la imagen propia de la variante, o null si usa la del producto.
     */
    public function imagenUrl(): ?string
    {
        return $this->imagen ? ArchivoSubido::url($this->imagen) : null;
    }

    /**
     * Precio de oferta aplicable: el de la variante si tiene precio propio; si no, el del producto.
     */
    private function precioOferta(): ?string
    {
        return $this->precio !== null ? $this->precio_oferta : $this->producto->precio_oferta;
    }

    /**
     * Producto asociado.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * Color asociado.
     */
    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class, 'color_id');
    }

    /**
     * Imágenes correspondientes a este color.
     */
    public function imagenes(): HasMany
    {
        return $this->hasMany(ProductoImagen::class, 'producto_color_id');
    }
}
