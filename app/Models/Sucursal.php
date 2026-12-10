<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sucursal extends Model
{
    // Laravel pluraliza en inglés; por eso indicamos el nombre real de la tabla.
    protected $table = 'sucursales';
    protected $primaryKey = 'id_sucursal';

    protected $fillable = [
        'nombre_sucursal', 'id_tienda', 'id_usuario_administrador', 'id_municipio',
        'direccion_sucursal', 'telefono_sucursal', 'whatsapp_sucursal',
        'horario_atencion', 'estado',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'id_tienda', 'id_tienda');
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'id_municipio', 'id_municipio');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_administrador', 'id_usuario');
    }

    /** Usuarios (personal) que trabajan en esta sucursal. */
    public function personal(): HasMany
    {
        return $this->hasMany(Usuario::class, 'id_sucursal', 'id_sucursal');
    }
}