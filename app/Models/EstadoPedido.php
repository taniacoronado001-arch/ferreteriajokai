<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoPedido extends Model
{
    // Nombres exactos sembrados en la Parte 1.
    public const PENDIENTE = 'Pendiente';
    public const CONFIRMADO = 'Confirmado';
    public const EN_PREPARACION = 'En preparación';
    public const DESPACHADO = 'Despachado';
    public const EN_CAMINO = 'En camino';
    public const ENTREGADO = 'Entregado';
    public const CANCELADO = 'Cancelado';

    /** Siguientes estados permitidos desde cada uno (cancelar se agrega aparte). */
    public const SIGUIENTES = [
        self::CONFIRMADO => [self::EN_PREPARACION],
        self::EN_PREPARACION => [self::DESPACHADO, self::ENTREGADO],
        self::DESPACHADO => [self::EN_CAMINO, self::ENTREGADO],
        self::EN_CAMINO => [self::ENTREGADO],
    ];

    /** Estados desde los que todavía se puede cancelar. */
    public const CANCELABLES = [self::PENDIENTE, self::CONFIRMADO, self::EN_PREPARACION];

    protected $table = 'estados_pedido';
    protected $primaryKey = 'id_estado_pedido';

    protected $fillable = ['nombre_estado_pedido'];

    public static function idDe(string $nombre): int
    {
        return (int) self::where('nombre_estado_pedido', $nombre)->value('id_estado_pedido');
    }
}
