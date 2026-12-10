<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cotizacion extends Model
{
    protected $table = 'cotizaciones';
    protected $primaryKey = 'id_cotizacion';

    protected $fillable = [
        'numero_cotizacion', 'id_usuario', 'id_cliente_cotizacion', 'id_sucursal',
        'id_usuario_responsable', 'id_estado_cotizacion', 'fecha_solicitud',
        'fecha_respuesta', 'fecha_vencimiento', 'subtotal', 'valor_descuento',
        'valor_total', 'observaciones_cliente', 'observaciones_administrador',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'fecha_respuesta' => 'datetime',
            'fecha_vencimiento' => 'date',
        ];
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoCotizacion::class, 'id_estado_cotizacion', 'id_estado_cotizacion');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteCotizacion::class, 'id_cliente_cotizacion', 'id_cliente_cotizacion');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_responsable', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'id_cotizacion', 'id_cotizacion');
    }
}