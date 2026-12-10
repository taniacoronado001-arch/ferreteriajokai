<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';
    protected $primaryKey = 'id_pedido';

    protected $fillable = [
        'numero_pedido', 'id_usuario', 'id_cotizacion', 'id_sucursal', 'id_tipo_pedido',
        'id_estado_pedido', 'fecha_pedido', 'valor_total', 'domicilio', 'costo_domicilio',
        'direccion_entrega', 'id_municipio_entrega', 'observaciones',
    ];

    protected function casts(): array
    {
        return ['fecha_pedido' => 'datetime', 'domicilio' => 'boolean'];
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPedido::class, 'id_estado_pedido', 'id_estado_pedido');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido', 'id_pedido');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_pedido', 'id_pedido');
    }

    public function pagoAprobado(): bool
    {
        return $this->pagos()->where('estado_pago', 'aprobado')->exists();
    }
}
