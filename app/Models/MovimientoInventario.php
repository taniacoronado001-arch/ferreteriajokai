<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    protected $primaryKey = 'id_movimiento_inventario';

    // La tabla solo tiene fecha_movimiento (la llena MySQL).
    public $timestamps = false;

    protected $fillable = [
        'id_inventario', 'id_usuario', 'id_pedido', 'tipo_movimiento',
        'cantidad', 'stock_anterior', 'stock_nuevo', 'observacion',
    ];
}