<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConAlcanceDeSucursal;
use App\Models\Auditoria;
use App\Models\DetallePedido;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Services\ProcesadorPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Gestión de pedidos por el personal (cada sucursal ve los suyos; el Administrador todos). */
class PedidoPanelController extends Controller
{
    use ConAlcanceDeSucursal;

    public function index(Request $request): Response
    {
        $propia = $this->idSucursalPermitida($request);
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = $request->integer('estado') ?: null;

        $pedidos = DB::table('pedidos as p')
            ->join('estados_pedido as e', 'e.id_estado_pedido', '=', 'p.id_estado_pedido')
            ->join('usuarios as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->join('sucursales as s', 's.id_sucursal', '=', 'p.id_sucursal')
            ->when($propia, fn ($q) => $q->where('p.id_sucursal', $propia))
            ->when($estado, fn ($q) => $q->where('p.id_estado_pedido', $estado))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('p.numero_pedido', 'like', "%{$buscar}%")
                ->orWhere('u.nombre_usuario', 'like', "%{$buscar}%")))
            ->orderByDesc('p.id_pedido')
            ->select(['p.id_pedido as id', 'p.numero_pedido as numero', 'p.fecha_pedido', 'p.valor_total as total',
                'p.domicilio', 'e.nombre_estado_pedido as estado', 'u.nombre_usuario as cliente', 's.nombre_sucursal as sucursal'])
            ->paginate(12)
            ->withQueryString()
            ->through(fn ($p) => [
                'id' => $p->id,
                'numero' => $p->numero,
                'fecha' => \Carbon\Carbon::parse($p->fecha_pedido)->format('d/m/Y h:i a'),
                'cliente' => $p->cliente,
                'sucursal' => $p->sucursal,
                'entrega' => $p->domicilio ? 'Domicilio' : 'Recoge en sucursal',
                'total' => $p->total,
                'estado' => $p->estado,
            ]);

        return Inertia::render('Admin/Pedidos', [
            'pedidos' => $pedidos,
            'estados' => EstadoPedido::orderBy('id_estado_pedido')->get(['id_estado_pedido', 'nombre_estado_pedido']),
            'filtros' => ['buscar' => $buscar, 'estado' => $estado ?? ''],
        ]);
    }

    public function show(Request $request, Pedido $pedido): Response
    {
        $this->autorizar($request, $pedido);

        $pedido->load(['estado', 'sucursal', 'cliente', 'detalles.producto.unidad']);
        $actual = $pedido->estado?->nombre_estado_pedido;

        $siguientes = EstadoPedido::SIGUIENTES[$actual] ?? [];
        // Entregar directamente solo tiene sentido si el cliente recoge en la sucursal.
        if ($pedido->domicilio) {
            $siguientes = array_values(array_diff($siguientes, [EstadoPedido::ENTREGADO]));
            if ($actual === EstadoPedido::EN_PREPARACION) {
                $siguientes = [EstadoPedido::DESPACHADO];
            }
            if ($actual === EstadoPedido::DESPACHADO) {
                $siguientes = [EstadoPedido::EN_CAMINO];
            }
            if ($actual === EstadoPedido::EN_CAMINO) {
                $siguientes = [EstadoPedido::ENTREGADO];
            }
        } elseif ($actual === EstadoPedido::EN_PREPARACION) {
            $siguientes = [EstadoPedido::ENTREGADO];
        }

        if (in_array($actual, EstadoPedido::CANCELABLES, true)) {
            $siguientes[] = EstadoPedido::CANCELADO;
        }

        return Inertia::render('Admin/PedidoDetalle', [
            'pedido' => [
                'id' => $pedido->id_pedido,
                'numero' => $pedido->numero_pedido,
                'estado' => $actual,
                'fecha' => $pedido->fecha_pedido?->format('d/m/Y h:i a'),
                'total' => $pedido->valor_total,
                'domicilio' => $pedido->domicilio,
                'costo_domicilio' => $pedido->costo_domicilio,
                'direccion' => $pedido->direccion_entrega,
                'observaciones' => $pedido->observaciones,
                'sucursal' => $pedido->sucursal?->nombre_sucursal,
            ],
            'cliente' => [
                'nombre' => $pedido->cliente?->nombre_usuario,
                'email' => $pedido->cliente?->email,
                'telefono' => $pedido->cliente?->telefono,
            ],
            'detalles' => $pedido->detalles->map(fn (DetallePedido $d) => [
                'id' => $d->id_detalle_pedido,
                'nombre' => $d->producto?->nombre_producto,
                'unidad' => $d->producto?->unidad?->abreviatura,
                'cantidad' => $d->cantidad,
                'precio' => $d->precio_unitario,
                'subtotal' => $d->subtotal,
            ]),
            'pagos' => $pedido->pagos()->orderByDesc('id_pago')->get()->map(fn ($p) => [
                'id' => $p->id_pago,
                'estado' => $p->estado_pago,
                'valor' => $p->valor_pago,
                'referencia' => $p->referencia_pago,
                'fecha' => $p->fecha_pago?->format('d/m/Y h:i a'),
                'metodo' => DB::table('metodos_pago')->where('id_metodo_pago', $p->id_metodo_pago)->value('nombre_metodo_pago'),
            ]),
            'siguientes' => $siguientes,
        ]);
    }

    public function update(Request $request, Pedido $pedido): RedirectResponse
    {
        $this->autorizar($request, $pedido);

        $datos = $request->validate(['estado' => ['required', 'string']]);

        DB::transaction(function () use ($pedido, $datos, $request) {
            $pedido = Pedido::whereKey($pedido->id_pedido)->lockForUpdate()->first();
            $actual = EstadoPedido::find($pedido->id_estado_pedido)?->nombre_estado_pedido;
            $nuevo = $datos['estado'];

            $permitidos = EstadoPedido::SIGUIENTES[$actual] ?? [];
            if (in_array($actual, EstadoPedido::CANCELABLES, true)) {
                $permitidos[] = EstadoPedido::CANCELADO;
            }

            if (! in_array($nuevo, $permitidos, true)) {
                throw ValidationException::withMessages(['estado' => "No se puede pasar de «{$actual}» a «{$nuevo}»."]);
            }

            $pedido->update(['id_estado_pedido' => EstadoPedido::idDe($nuevo)]);

            if ($nuevo === EstadoPedido::CANCELADO && $pedido->pagoAprobado()) {
                ProcesadorPagos::reintegrarInventario($pedido, $request->user()->id_usuario);
            }

            Auditoria::registrar('estado', 'Pedidos', "Pedido {$pedido->numero_pedido}: {$actual} → {$nuevo}");
        });

        $aviso = $datos['estado'] === EstadoPedido::CANCELADO && $pedido->pagoAprobado()
            ? 'Pedido cancelado y existencias devueltas. El reembolso del dinero se hace desde el panel de Wompi.'
            : 'Estado del pedido actualizado.';

        return back()->with('success', $aviso);
    }

    private function autorizar(Request $request, Pedido $pedido): void
    {
        $propia = $this->idSucursalPermitida($request);
        abort_if($propia && (int) $pedido->id_sucursal !== $propia, 404);
    }
}
