<?php

namespace App\Http\Controllers;

use App\Models\EstadoPedido;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\ProcesadorPagos;
use App\Services\Wompi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pago de un pedido con Wompi (tarjeta, PSE, Nequi). Los datos de pago nunca pasan por Jokai. */
class PagoController extends Controller
{
    /** POST /mis-pedidos/{pedido}/pagar: crea el intento de pago y manda al cliente a pagar. */
    public function iniciar(Request $request, Pedido $pedido): RedirectResponse
    {
        abort_unless((int) $pedido->id_usuario === (int) $request->user()->id_usuario, 404);

        if ($pedido->pagoAprobado() || $pedido->estado?->nombre_estado_pedido !== EstadoPedido::PENDIENTE) {
            return redirect()->route('mis.pedido', $pedido)->with('info', 'Este pedido no tiene pagos pendientes.');
        }

        $simulado = config('wompi.simulado') && app()->environment('local');

        if (! $simulado && ! Wompi::configurado()) {
            return redirect()->route('mis.pedido', $pedido)
                ->with('error', 'El pago en línea aún no está configurado. Avisa a la ferretería.');
        }

        // Un intento anterior sin resolver se descarta: cada intento tiene su propia referencia.
        $pedido->pagos()->where('estado_pago', 'pendiente')->update(['estado_pago' => 'rechazado']);

        $pago = Pago::create([
            'id_pedido' => $pedido->id_pedido,
            // Se corrige con el método real que informa Wompi al aprobarse.
            'id_metodo_pago' => (int) DB::table('metodos_pago')->where('nombre_metodo_pago', 'Tarjeta crédito')->value('id_metodo_pago'),
            'valor_pago' => $pedido->valor_total,
            'estado_pago' => 'pendiente',
            'referencia_pago' => 'JK-'.$pedido->id_pedido.'-'.now()->format('ymdHis').'-'.random_int(100, 999),
        ]);

        if ($simulado) {
            return redirect()->route('pago.simulado.ver', $pago);
        }

        return redirect()->away(Wompi::urlCheckout($pago, route('pago.retorno')));
    }

    /** GET /pagos/retorno?id=…: Wompi devuelve aquí al cliente. Se consulta el resultado real. */
    public function retorno(Request $request): RedirectResponse
    {
        $idTransaccion = (string) $request->query('id', '');
        $tx = $idTransaccion !== '' ? Wompi::consultar($idTransaccion) : null;

        if (! $tx) {
            return redirect()->route('mis.pedidos')->with('error', 'No pudimos confirmar el pago con Wompi. Revisa tu pedido en unos minutos.');
        }

        $pago = Pago::where('referencia_pago', (string) ($tx['reference'] ?? ''))->first();

        // La transacción debe ser de un pago de ESTE cliente y por el valor exacto del pedido.
        $pedido = $pago ? Pedido::find($pago->id_pedido) : null;
        $centavos = (int) round(((float) $pago?->valor_pago) * 100);

        if (! $pago || ! $pedido
            || (int) $pedido->id_usuario !== (int) $request->user()->id_usuario
            || (int) ($tx['amount_in_cents'] ?? 0) !== $centavos) {
            abort(404);
        }

        ProcesadorPagos::aplicar(
            $pago,
            (string) ($tx['status'] ?? 'PENDING'),
            $tx['payment_method_type'] ?? null,
            $tx['payment_method']['extra']['card_type'] ?? null,
        );

        $pago->refresh();

        $mensaje = match ($pago->estado_pago) {
            'aprobado' => ['success', '¡Pago aprobado! Tu pedido quedó confirmado.'],
            'rechazado' => ['error', 'El pago fue rechazado. Puedes intentarlo de nuevo con otro medio.'],
            default => ['info', 'Tu pago aún está en proceso. Actualiza esta página en unos minutos.'],
        };

        return redirect()->route('mis.pedido', $pedido)->with($mensaje[0], $mensaje[1]);
    }

    /** Pantalla de DEMOSTRACIÓN (solo local): simula que el banco aprueba o rechaza. */
    public function simuladoVer(Request $request, Pago $pago)
    {
        $pedido = $this->pedidoSimulado($request, $pago);

        return inertia('Pedidos/PagoSimulado', [
            'pago' => ['id' => $pago->id_pago, 'valor' => $pago->valor_pago, 'referencia' => $pago->referencia_pago],
            'pedido' => ['id' => $pedido->id_pedido, 'numero' => $pedido->numero_pedido],
        ]);
    }

    public function simuladoResolver(Request $request, Pago $pago): RedirectResponse
    {
        $pedido = $this->pedidoSimulado($request, $pago);

        $datos = $request->validate([
            'resultado' => ['required', 'in:APPROVED,DECLINED'],
            'metodo' => ['required', 'in:CREDIT,DEBIT,PSE,NEQUI'],
        ]);

        [$tipo, $tarjeta] = match ($datos['metodo']) {
            'CREDIT' => ['CARD', 'CREDIT'],
            'DEBIT' => ['CARD', 'DEBIT'],
            'PSE' => ['PSE', null],
            'NEQUI' => ['NEQUI', null],
        };

        ProcesadorPagos::aplicar($pago, $datos['resultado'], $tipo, $tarjeta);

        return redirect()->route('mis.pedido', $pedido)->with(
            $datos['resultado'] === 'APPROVED' ? 'success' : 'error',
            $datos['resultado'] === 'APPROVED' ? '¡Pago aprobado (simulado)! Tu pedido quedó confirmado.' : 'El pago fue rechazado (simulado).'
        );
    }

    private function pedidoSimulado(Request $request, Pago $pago): Pedido
    {
        abort_unless(config('wompi.simulado') && app()->environment('local'), 404);

        $pedido = Pedido::findOrFail($pago->id_pedido);
        abort_unless((int) $pedido->id_usuario === (int) $request->user()->id_usuario, 404);

        return $pedido;
    }
}
