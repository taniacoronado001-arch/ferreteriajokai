<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\EstadoPedido;
use App\Models\Inventario;
use App\Models\MovimientoInventario;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

/** Aplica el resultado de un pago al pedido y al inventario. Es seguro llamarlo varias veces. */
class ProcesadorPagos
{
    /**
     * @param  string  $estadoWompi  APPROVED, DECLINED, VOIDED, ERROR o PENDING
     * @param  string|null  $tipoMetodo  CARD, PSE, NEQUI…
     * @param  string|null  $tipoTarjeta  CREDIT o DEBIT (solo tarjetas)
     */
    public static function aplicar(Pago $pago, string $estadoWompi, ?string $tipoMetodo = null, ?string $tipoTarjeta = null): void
    {
        DB::transaction(function () use ($pago, $estadoWompi, $tipoMetodo, $tipoTarjeta) {
            $pago = Pago::whereKey($pago->id_pago)->lockForUpdate()->first();

            // Ya resuelto antes (por ejemplo, el cliente recargó la página de retorno).
            if ($pago->estado_pago !== 'pendiente') {
                return;
            }

            if ($estadoWompi === 'APPROVED') {
                $pago->update([
                    'estado_pago' => 'aprobado',
                    'fecha_pago' => now(),
                    'id_metodo_pago' => self::idMetodo($tipoMetodo, $tipoTarjeta) ?: $pago->id_metodo_pago,
                ]);

                $pedido = Pedido::with('detalles')->whereKey($pago->id_pedido)->lockForUpdate()->first();
                $pedido->update(['id_estado_pedido' => EstadoPedido::idDe(EstadoPedido::CONFIRMADO)]);
                self::descontarInventario($pedido);

                Auditoria::registrar('pagar', 'Pedidos', "Pago aprobado del pedido {$pedido->numero_pedido} (ref. {$pago->referencia_pago})");
            } elseif (in_array($estadoWompi, ['DECLINED', 'VOIDED', 'ERROR'], true)) {
                $pago->update(['estado_pago' => 'rechazado', 'fecha_pago' => now()]);

                Auditoria::registrar('pagar', 'Pedidos', "Pago rechazado (ref. {$pago->referencia_pago})");
            }
            // PENDING: se deja como está; el cliente puede volver a consultar.
        });
    }

    private static function idMetodo(?string $tipo, ?string $tarjeta): ?int
    {
        $nombre = match (strtoupper((string) $tipo)) {
            'PSE' => 'PSE',
            'NEQUI' => 'Nequi',
            'CARD' => strtoupper((string) $tarjeta) === 'DEBIT' ? 'Tarjeta débito' : 'Tarjeta crédito',
            default => null,
        };

        return $nombre ? (int) DB::table('metodos_pago')->where('nombre_metodo_pago', $nombre)->value('id_metodo_pago') : null;
    }

    /** Una SALIDA de inventario por cada producto del pedido, en la sucursal que lo atiende. */
    private static function descontarInventario(Pedido $pedido): void
    {
        foreach ($pedido->detalles as $d) {
            $inv = Inventario::where('id_producto', $d->id_producto)
                ->where('id_sucursal', $pedido->id_sucursal)
                ->lockForUpdate()
                ->first();

            if (! $inv) {
                continue;
            }

            $antes = (float) $inv->stock;
            $sale = min($antes, (float) $d->cantidad); // el stock nunca queda negativo
            $nota = "Venta del pedido {$pedido->numero_pedido}";

            if ($sale < (float) $d->cantidad) {
                $nota .= ' (stock insuficiente: revisar manualmente)';
            }

            $inv->update(['stock' => $antes - $sale]);

            MovimientoInventario::create([
                'id_inventario' => $inv->id_inventario,
                'id_usuario' => $pedido->id_usuario,
                'id_pedido' => $pedido->id_pedido,
                'tipo_movimiento' => 'SALIDA',
                'cantidad' => $sale,
                'stock_anterior' => $antes,
                'stock_nuevo' => $antes - $sale,
                'observacion' => $nota,
            ]);
        }
    }

    /** Si se cancela un pedido ya pagado, devuelve al inventario lo que se había descontado. */
    public static function reintegrarInventario(Pedido $pedido, int $idUsuario): void
    {
        $salidas = MovimientoInventario::where('id_pedido', $pedido->id_pedido)
            ->where('tipo_movimiento', 'SALIDA')->get();

        foreach ($salidas as $m) {
            $inv = Inventario::whereKey($m->id_inventario)->lockForUpdate()->first();
            $antes = (float) $inv->stock;
            $inv->update(['stock' => $antes + (float) $m->cantidad]);

            MovimientoInventario::create([
                'id_inventario' => $inv->id_inventario,
                'id_usuario' => $idUsuario,
                'id_pedido' => $pedido->id_pedido,
                'tipo_movimiento' => 'ENTRADA',
                'cantidad' => $m->cantidad,
                'stock_anterior' => $antes,
                'stock_nuevo' => $antes + (float) $m->cantidad,
                'observacion' => "Reintegro por cancelación del pedido {$pedido->numero_pedido}",
            ]);
        }
    }
}
