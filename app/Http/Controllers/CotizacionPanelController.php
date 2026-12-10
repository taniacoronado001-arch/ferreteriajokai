<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConAlcanceDeSucursal;
use App\Models\Auditoria;
use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\EstadoCotizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestión de cotizaciones por el personal.
 * Administrador: todas las sucursales. Administrador de Sucursal y Vendedor: solo la suya.
 */
class CotizacionPanelController extends Controller
{
    use ConAlcanceDeSucursal;

    public function index(Request $request): Response
    {
        $propia = $this->idSucursalPermitida($request);
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = $request->integer('estado') ?: null;

        $cotizaciones = DB::table('cotizaciones as c')
            ->join('estados_cotizacion as e', 'e.id_estado_cotizacion', '=', 'c.id_estado_cotizacion')
            ->join('clientes_cotizacion as cl', 'cl.id_cliente_cotizacion', '=', 'c.id_cliente_cotizacion')
            ->join('sucursales as s', 's.id_sucursal', '=', 'c.id_sucursal')
            ->when($propia, fn ($q) => $q->where('c.id_sucursal', $propia))
            ->when($estado, fn ($q) => $q->where('c.id_estado_cotizacion', $estado))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('c.numero_cotizacion', 'like', "%{$buscar}%")
                        ->orWhere('cl.nombre', 'like', "%{$buscar}%")
                        ->orWhere('cl.razon_social', 'like', "%{$buscar}%");
                });
            })
            ->orderByDesc('c.id_cotizacion')
            ->select([
                'c.id_cotizacion as id', 'c.numero_cotizacion as numero', 'c.fecha_solicitud',
                'c.valor_total as total', 'e.nombre_estado_cotizacion as estado',
                'cl.nombre as cliente', 'cl.razon_social', 's.nombre_sucursal as sucursal',
            ])
            ->paginate(12)
            ->withQueryString()
            ->through(fn ($c) => [
                'id' => $c->id,
                'numero' => $c->numero,
                'fecha' => \Carbon\Carbon::parse($c->fecha_solicitud)->format('d/m/Y h:i a'),
                'cliente' => $c->razon_social ?: $c->cliente,
                'sucursal' => $c->sucursal,
                'total' => $c->total,
                'estado' => $c->estado,
            ]);

        return Inertia::render('Admin/Cotizaciones', [
            'cotizaciones' => $cotizaciones,
            'estados' => EstadoCotizacion::orderBy('id_estado_cotizacion')->get(['id_estado_cotizacion', 'nombre_estado_cotizacion']),
            'filtros' => ['buscar' => $buscar, 'estado' => $estado ?? ''],
        ]);
    }

    public function show(Request $request, Cotizacion $cotizacion): Response
    {
        $this->autorizar($request, $cotizacion);

        $cotizacion->load(['estado', 'cliente.tipoUsuario', 'sucursal', 'responsable', 'detalles.producto.unidad']);

        return Inertia::render('Admin/CotizacionDetalle', [
            'cotizacion' => [
                'id' => $cotizacion->id_cotizacion,
                'numero' => $cotizacion->numero_cotizacion,
                'id_estado' => $cotizacion->id_estado_cotizacion,
                'estado' => $cotizacion->estado?->nombre_estado_cotizacion,
                'fecha' => $cotizacion->fecha_solicitud?->format('d/m/Y h:i a'),
                'respuesta_fecha' => $cotizacion->fecha_respuesta?->format('d/m/Y h:i a'),
                'vencimiento' => $cotizacion->fecha_vencimiento?->format('Y-m-d'),
                'sucursal' => $cotizacion->sucursal?->nombre_sucursal,
                'responsable' => $cotizacion->responsable?->nombre_usuario,
                'subtotal' => $cotizacion->subtotal,
                'descuento' => $cotizacion->valor_descuento,
                'total' => $cotizacion->valor_total,
                'observaciones_cliente' => $cotizacion->observaciones_cliente,
                'observaciones_administrador' => $cotizacion->observaciones_administrador,
                'editable' => in_array($cotizacion->estado?->nombre_estado_cotizacion, EstadoCotizacion::EDITABLES, true),
            ],
            'cliente' => [
                'nombre' => $cotizacion->cliente?->nombre,
                'razon_social' => $cotizacion->cliente?->razon_social,
                'documento' => $cotizacion->cliente?->nit ?: $cotizacion->cliente?->cedula,
                'email' => $cotizacion->cliente?->email,
                'telefono' => $cotizacion->cliente?->telefono,
                'direccion' => $cotizacion->cliente?->direccion,
            ],
            'detalles' => $cotizacion->detalles->map(fn (DetalleCotizacion $d) => [
                'id' => $d->id_detalle_cotizacion,
                'codigo' => $d->producto?->codigo_producto,
                'nombre' => $d->producto?->nombre_producto,
                'unidad' => $d->producto?->unidad?->abreviatura,
                'cantidad' => $d->cantidad,
                'precio_actual' => $d->producto?->precio_producto,
                'precio' => $d->precio_unitario,
                'subtotal' => $d->subtotal,
            ]),
            'estados' => EstadoCotizacion::orderBy('id_estado_cotizacion')->get(['id_estado_cotizacion', 'nombre_estado_cotizacion']),
        ]);
    }

    public function update(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->autorizar($request, $cotizacion);

        $cotizacion->load('estado');
        $editable = in_array($cotizacion->estado?->nombre_estado_cotizacion, EstadoCotizacion::EDITABLES, true);

        $datos = $request->validate([
            'id_estado_cotizacion' => ['required', 'integer', 'exists:estados_cotizacion,id_estado_cotizacion'],
            // Una fecha de vencimiento nueva no puede estar en el pasado (las ya cerradas no se revalidan).
            'fecha_vencimiento' => $editable ? ['nullable', 'date', 'after_or_equal:today'] : ['nullable', 'date'],
            'observaciones_administrador' => ['nullable', 'string', 'max:1000'],
            'valor_descuento' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'precios' => ['nullable', 'array'],
            'precios.*' => ['numeric', 'min:0', 'max:9999999999'],
        ]);

        DB::transaction(function () use ($request, $cotizacion, $datos, $editable) {
            $estadoAnterior = $cotizacion->estado?->nombre_estado_cotizacion;
            $cambios = [
                'id_estado_cotizacion' => $datos['id_estado_cotizacion'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                'observaciones_administrador' => $datos['observaciones_administrador'] ?? null,
                // Quien atiende la cotización queda como responsable.
                'id_usuario_responsable' => $request->user()->id_usuario,
            ];

            // Los precios y el descuento solo se tocan mientras la cotización siga abierta.
            if ($editable) {
                $subtotal = 0;

                foreach ($cotizacion->detalles as $detalle) {
                    $precio = round((float) ($datos['precios'][$detalle->id_detalle_cotizacion] ?? $detalle->precio_unitario), 2);
                    $linea = round($precio * (float) $detalle->cantidad, 2);
                    $detalle->update(['precio_unitario' => $precio, 'subtotal' => $linea]);
                    $subtotal += $linea;
                }

                $descuento = min(round((float) ($datos['valor_descuento'] ?? 0), 2), $subtotal);
                $cambios += [
                    'subtotal' => $subtotal,
                    'valor_descuento' => $descuento,
                    'valor_total' => $subtotal - $descuento,
                ];
            }

            $nuevoNombre = EstadoCotizacion::whereKey($datos['id_estado_cotizacion'])->value('nombre_estado_cotizacion');

            // La primera vez que se responde (cotizada, aceptada o rechazada) queda la fecha.
            if (! $cotizacion->fecha_respuesta
                && in_array($nuevoNombre, [EstadoCotizacion::COTIZADA, EstadoCotizacion::ACEPTADA, EstadoCotizacion::RECHAZADA], true)) {
                $cambios['fecha_respuesta'] = now();
            }

            $cotizacion->update($cambios);

            Auditoria::registrar(
                'actualizar',
                'Cotizaciones',
                "Cotización {$cotizacion->numero_cotizacion}: {$estadoAnterior} → {$nuevoNombre}"
            );
        });

        return back()->with('success', 'Cotización actualizada.');
    }

    /** Fuera de su sucursal, una cotización «no existe» para quien no es Administrador. */
    private function autorizar(Request $request, Cotizacion $cotizacion): void
    {
        $propia = $this->idSucursalPermitida($request);

        abort_if($propia && (int) $cotizacion->id_sucursal !== $propia, 404);
    }
}