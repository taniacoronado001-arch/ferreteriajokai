<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Producto extends Model
{
    public const ACTIVO = 'Activo';

    protected $table = 'productos';
    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'codigo_producto', 'nombre_producto', 'descripcion', 'caracteristicas',
        'precio_producto', 'id_categoria', 'id_marca', 'id_unidad_medida',
        'peso', 'fotografia', 'destacado', 'estado',
    ];

    protected function casts(): array
    {
        return [
            'precio_producto' => 'decimal:2',
            'destacado' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'id_marca', 'id_marca');
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'id_unidad_medida', 'id_unidad_medida');
    }

    public function inventarios(): HasMany
    {
        return $this->hasMany(Inventario::class, 'id_producto', 'id_producto');
    }

    /**
     * Dirección pública de la fotografía (null si el producto no tiene).
     * Las fotos se guardan en storage/app/public/productos y se sirven por /storage
     * (requiere ejecutar una vez: php artisan storage:link).
     */
    public static function urlFoto(?string $ruta): ?string
    {
        return $ruta ? Storage::disk('public')->url($ruta) : null;
    }

    /** «Disponible», «Pocas unidades», «Agotado» o «Consultar» según el stock. */
    public static function textoDisponibilidad(?float $stock, ?float $minimo = 0): string
    {
        if ($stock === null) {
            return 'Consultar';
        }

        if ($stock <= 0) {
            return 'Agotado';
        }

        return $stock <= (float) $minimo ? 'Pocas unidades' : 'Disponible';
    }
}