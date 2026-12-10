<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de los datos del cliente en el momento de cotizar. */
class ClienteCotizacion extends Model
{
    protected $table = 'clientes_cotizacion';
    protected $primaryKey = 'id_cliente_cotizacion';

    protected $fillable = [
        'id_usuario', 'id_tipo_usuario', 'nombre', 'cedula', 'razon_social', 'nit',
        'email', 'telefono', 'direccion', 'id_municipio',
    ];

    public function tipoUsuario(): BelongsTo
    {
        return $this->belongsTo(TipoUsuario::class, 'id_tipo_usuario', 'id_tipo_usuario');
    }
}