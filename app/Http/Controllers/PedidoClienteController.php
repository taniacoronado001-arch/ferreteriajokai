<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\DetallePedido;
use App\Models\EstadoCotizacion;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Services\Wompi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pedidos del cliente: aceptar una cotización, ver sus pedidos y pagarlos. */
class PedidoClienteController extends Controller
{
    /** GET /mis-cotizaciones/{cotizacion}/pedido: elegir entrega antes de crear el pedido. */
    public function crear(Request $request, Cotizacion $cotizacion): Response|RedirectResponse
    {
        $this->autorizar($request, $cotizacion);

        if ($existente = Pedido::where('id_cotizacion', $cotizacion->id_cotizacion)->first()) {
            return redirect()->route('mis.pedido', $existente);
        }

        $cotizacion->load(['estado', 'sucursal', 'detalles.producto.unidad']);
        abort_unless($cotizacion->estado?->nombre_estado_cotizacion === EstadoCotizacion::COTIZADA, 403, 'Esta cotización no está disponible para comprar.');

        return Inertia::render('Pedidos/Nuevo', [
            'cotizacion' => [
                'id' => $cotizacion->id_cotizacion,
                'numero' => $cotizacion->numero_cotizacion,
                'total' => $cotizacion->valor_total,
                'sucursal' => $cotizacion->sucursal?->nombre_sucursal,
            ],
            'detalles' => $cotizacion->detalles->map(fn (DetalleCotizacion $d) => [
                'id' => $d->id_detalle_cotizacion,
                'nombre' => $d->producto?->nombre_producto,
                'unidad' => $d->producto?->unidad?->abreviatura,
                'cantidad' => $d->cantidad,
                'subtotal' => $d->subtotal,
            ]),
            'costoDomicilio' => config('wompi.costo_domicilio'),
            'direccion' => (string) $request->user()->direccion,
        ]);
    }

    /** POST: crea el pedido desde la cotización aceptada. */
    public function store(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->autorizar($request, $cotizacion);

        $datos = $request->validate([
            'entrega' => ['required', 'in:recoger,domicilio'],
            'direccion_entrega' => ['required_if:entrega,domicilio', 'nullable', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $usuario = $request->user();
        $domicilio = $datos['entrega'] === 'domicilio';

        $pedido = DB::transaction(function () use ($cotizacion, $datos, $usuario, $domicilio) {
            $cot = Cotizacion::whereKey($cotizacion->id_cotizacion)->lockForUpdate()->first();

            if (Pedido::where('id_cotizacion', $cot->id_cotizacion)->exists()) {
                throw ValidationException::withMessages(['entrega' => 'Esta cotización ya tiene un pedido.']);
            }

            if ((int) $cot->id_estado_cotizacion !== EstadoCotizacion::idDe(EstadoCotizacion::COTIZADA)) {
                throw ValidationException::withMessages(['entrega' => 'Esta cotización ya no está disponible para comprar.']);
            }

            $detalles = DetalleCotizacion::with('producto')->where('id_cotizacion', $cot->id_cotizacion)->get();

            // Que haya existencias en la sucursal que atiende (no se reservan: se descuentan al pagar).
            foreach ($detalles as $d) {
                $stock = (float) DB::table('inventarios')
                    ->where('id_producto', $d->id_producto)
                    ->where('id_sucursal', $cot->id_sucursal)
                    ->value('stock');

                if ($stock < (float) $d->cantidad || $d->producto?->estado !== 'Activo') {
                    throw ValidationException::withMessages([
                        'entrega' => "Ya no hay existencias suficientes de «{$d->producto?->nombre_producto}». Comunícate con la sucursal.",
                    ]);
                }
            }

            $costo = $domicilio ? (float) config('wompi.costo_domicilio') : 0;

            $pedido = Pedido::create([
                'numero_pedido' => $this->siguienteNumero(),
                'id_usuario' => $usuario->id_usuario,
                'id_cotizacion' => $cot->id_cotizacion,
                'id_sucursal' => $cot->id_sucursal,
                'id_tipo_pedido' => (int) DB::table('tipos_pedido')->where('nombre_tipo_pedido', 'Web')->value('id_tipo_pedido'),
                'id_estado_pedido' => EstadoPedido::idDe(EstadoPedido::PENDIENTE),
                'fecha_pedido' => now(),
                'valor_total' => (float) $cot->valor_total + $costo,
                'domicilio' => $domicilio,
                'costo_domicilio' => $costo,
                'direccion_entrega' => $domicilio ? $datos['direccion_entrega'] : null,
                'id_municipio_entrega' => $domicilio ? $usuario->id_municipio : null,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            foreach ($detalles as $d) {
                DetallePedido::create([
                    'id_pedido' => $pedido->id_pedido,
                    'id_producto' => $d->id_producto,
                    'cantidad' => $d->cantidad,
                    'precio_unitario' => $d->precio_unitario,
                    'subtotal' => $d->subtotal,
                ]);
            }

            $cot->update(['id_estado_cotizacion' => EstadoCotizacion::idDe(EstadoCotizacion::ACEPTADA)]);

            return $pedido;
        });

        Auditoria::registrar('crear', 'Pedidos', "Pedido {$pedido->numero_pedido} creado desde la cotización {$cotizacion->numero_cotizacion}");

        return redirect()->route('mis.pedido', $pedido)->with('success', "Tu pedido {$pedido->numero_pedido} fue creado. Ahora puedes pagarlo.");
    }

    public function index(Request $request): Response
    {
        $pedidos = DB::table('pedidos as p')
            ->join('estados_pedido as e', 'e.id_estado_pedido', '=', 'p.id_estado_pedido')
            ->join('sucursales as s', 's.id_sucursal', '=', 'p.id_sucursal')
            ->where('p.id_usuario', $request->user()->id_usuario)
            ->orderByDesc('p.id_pedido')
            ->select(['p.id_pedido as id', 'p.numero_pedido as numero', 'p.fecha_pedido', 'p.valor_total as total',
                'e.nombre_estado_pedido as estado', 's.nombre_sucursal as sucursal'])
            ->paginate(10)
            ->through(fn ($p) => [
                'id' => $p->id,
                'numero' => $p->numero,
                'fecha' => \Carbon\Carbon::parse($p->fecha_pedido)->format('d/m/Y'),
                'total' => $p->total,
                'estado' => $p->estado,
                'sucursal' => $p->sucursal,
            ]);

        return Inertia::render('Pedidos/Mis', ['pedidos' => $pedidos]);
    }

    public function show(Request $request, Pedido $pedido): Response
    {
        abort_unless((int) $pedido->id_usuario === (int) $request->user()->id_usuario, 404);

        $pedido->load(['estado', 'sucursal', 'detalles.producto.unidad']);

        $pago = $pedido->pagos()->orderByDesc('id_pago')->first();
        $aprobado = $pedido->pagos()->where('estado_pago', 'aprobado')->exists();

        return Inertia::render('Pedidos/Mio', [
            'pedido' => [
                'id' => $pedido->id_pedido,
                'numero' => $pedido->numero_pedido,
                'estado' => $pedido->estado?->nombre_estado_pedido,
                'fecha' => $pedido->fecha_pedido?->format('d/m/Y h:i a'),
                'total' => $pedido->valor_total,
                'domicilio' => $pedido->domicilio,
                'costo_domicilio' => $pedido->costo_domicilio,
                'direccion' => $pedido->direccion_entrega,
                'observaciones' => $pedido->observaciones,
            ],
            'sucursal' => [
                'nombre' => $pedido->sucursal?->nombre_sucursal,
                'direccion' => $pedido->sucursal?->direccion_sucursal,
                'telefono' => $pedido->sucursal?->telefono_sucursal,
            ],
            'detalles' => $pedido->detalles->map(fn (DetallePedido $d) => [
                'id' => $d->id_detalle_pedido,
                'nombre' => $d->producto?->nombre_producto,
                'unidad' => $d->producto?->unidad?->abreviatura,
                'cantidad' => $d->cantidad,
                'precio' => $d->precio_unitario,
                'subtotal' => $d->subtotal,
            ]),
            'pago' => $pago ? [
                'estado' => $pago->estado_pago,
                'referencia' => $pago->referencia_pago,
                'fecha' => $pago->fecha_pago?->format('d/m/Y h:i a'),
                'metodo' => DB::table('metodos_pago')->where('id_metodo_pago', $pago->id_metodo_pago)->value('nombre_metodo_pago'),
            ] : null,
            'puedePagar' => ! $aprobado && $pedido->estado?->nombre_estado_pedido === EstadoPedido::PENDIENTE,
            'simulado' => config('wompi.simulado') && app()->environment('local'),
        ]);
    }

    private function autorizar(Request $request, Cotizacion $cotizacion): void
    {
        abort_unless((int) $cotizacion->id_usuario === (int) $request->user()->id_usuario, 404);
    }

    /** PED-2026-0001, PED-2026-0002… El consecutivo reinicia cada año. */
    private function siguienteNumero(): string
    {
        $prefijo = 'PED-'.now()->year.'-';

        $ultimo = Pedido::where('numero_pedido', 'like', $prefijo.'%')
            ->lockForUpdate()
            ->orderByDesc('id_pedido')
            ->value('numero_pedido');

        $siguiente = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }
}
