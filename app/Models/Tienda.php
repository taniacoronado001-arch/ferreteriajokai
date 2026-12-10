<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tienda extends Model
{
    protected $table = 'tiendas';
    protected $primaryKey = 'id_tienda';

    protected $fillable = [
        'nombre_tienda', 'nit', 'correo_tienda', 'telefono_tienda',
        'logo_tienda', 'descripcion_tienda', 'estado',
    ];
}