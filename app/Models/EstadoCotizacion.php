<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoCotizacion extends Model
{
    // Nombres exactos sembrados en la Parte 1.
    public const PENDIENTE = 'Pendiente';
    public const EN_REVISION = 'En revisión';
    public const COTIZADA = 'Cotizada';
    public const ACEPTADA = 'Aceptada';
    public const RECHAZADA = 'Rechazada';
    public const VENCIDA = 'Vencida';

    /** Estados en los que el personal todavía puede ajustar precios. */
    public const EDITABLES = [self::PENDIENTE, self::EN_REVISION, self::COTIZADA];

    protected $table = 'estados_cotizacion';
    protected $primaryKey = 'id_estado_cotizacion';

    protected $fillable = ['nombre_estado_cotizacion'];

    public static function idDe(string $nombre): int
    {
        return (int) self::where('nombre_estado_cotizacion', $nombre)->value('id_estado_cotizacion');
    }
}