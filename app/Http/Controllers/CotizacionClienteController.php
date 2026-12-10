<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Carrito;
use App\Models\ClienteCotizacion;
use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\EstadoCotizacion;
use App\Models\TipoUsuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Cotizaciones del cliente: crearlas desde el carrito y consultarlas. */
class CotizacionClienteController extends Controller
{
    /** POST /cotizar: convierte el carrito abierto en una cotización. */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id_sucursal'],
            'observaciones_cliente' => ['nullable', 'string', 'max:1000'],
        ]);

        abort_unless(
            DB::table('sucursales')->where('id_sucursal', $datos['id_sucursal'])->where('estado', 'Activo')->exists(),
            422,
            'La sucursal elegida no está disponible.'
        );

        $usuario = $request->user();

        $cotizacion = DB::transaction(function () use ($usuario, $datos) {
            $carrito = Carrito::where('id_usuario', $usuario->id_usuario)
                ->where('estado', 'activo')
                ->lockForUpdate()
                ->first();

            // Solo productos activos, con el precio de HOY.
            $lineas = $carrito
                ? DB::table('detalle_carrito as d')
                    ->join('productos as p', 'p.id_producto', '=', 'd.id_producto')
                    ->where('d.id_carrito', $carrito->id_carrito)
                    ->where('p.estado', 'Activo')
                    ->get(['p.id_producto', 'p.precio_producto', 'd.cantidad'])
                : collect();

            if ($lineas->isEmpty()) {
                throw ValidationException::withMessages([
                    'id_sucursal' => 'Tu carrito está vacío o sus productos ya no están disponibles.',
                ]);
            }

            $cliente = $this->copiarDatosDelCliente($usuario);

            $subtotal = $lineas->sum(fn ($l) => round((float) $l->precio_producto * (float) $l->cantidad, 2));

            $cotizacion = Cotizacion::create([
                'numero_cotizacion' => $this->siguienteNumero(),
                'id_usuario' => $usuario->id_usuario,
                'id_cliente_cotizacion' => $cliente->id_cliente_cotizacion,
                'id_sucursal' => $datos['id_sucursal'],
                'id_estado_cotizacion' => EstadoCotizacion::idDe(EstadoCotizacion::PENDIENTE),
                'fecha_solicitud' => now(),
                'subtotal' => $subtotal,
                'valor_descuento' => 0,
                'valor_total' => $subtotal,
                'observaciones_cliente' => $datos['observaciones_cliente'] ?? null,
            ]);

            foreach ($lineas as $l) {
                DetalleCotizacion::create([
                    'id_cotizacion' => $cotizacion->id_cotizacion,
                    'id_producto' => $l->id_producto,
                    'cantidad' => $l->cantidad,
                    'precio_unitario' => $l->precio_producto,
                    'subtotal' => round((float) $l->precio_producto * (float) $l->cantidad, 2),
                ]);
            }

            // El carrito queda «procesado»; la próxima vez se abre uno nuevo.
            $carrito->update(['estado' => 'procesado']);

            return $cotizacion;
        });

        Auditoria::registrar('crear', 'Cotizaciones', "Cotización {$cotizacion->numero_cotizacion} solicitada");

        return redirect()
            ->route('mis.cotizacion', $cotizacion)
            ->with('success', "Tu cotización {$cotizacion->numero_cotizacion} fue creada. Envíala por WhatsApp para agilizar la respuesta.");
    }

    public function index(Request $request): Response
    {
        $cotizaciones = DB::table('cotizaciones as c')
            ->join('estados_cotizacion as e', 'e.id_estado_cotizacion', '=', 'c.id_estado_cotizacion')
            ->join('sucursales as s', 's.id_sucursal', '=', 'c.id_sucursal')
            ->where('c.id_usuario', $request->user()->id_usuario)
            ->orderByDesc('c.id_cotizacion')
            ->select([
                'c.id_cotizacion as id', 'c.numero_cotizacion as numero', 'c.fecha_solicitud',
                'c.valor_total as total', 'e.nombre_estado_cotizacion as estado',
                's.nombre_sucursal as sucursal',
            ])
            ->paginate(10)
            ->through(fn ($c) => [
                'id' => $c->id,
                'numero' => $c->numero,
                'fecha' => \Carbon\Carbon::parse($c->fecha_solicitud)->format('d/m/Y'),
                'total' => $c->total,
                'estado' => $c->estado,
                'sucursal' => $c->sucursal,
            ]);

        return Inertia::render('Cotizaciones/Mias', ['cotizaciones' => $cotizaciones]);
    }

    public function show(Request $request, Cotizacion $cotizacion): Response
    {
        // Un cliente solo ve SUS cotizaciones; las demás responden como si no existieran.
        abort_unless((int) $cotizacion->id_usuario === (int) $request->user()->id_usuario, 404);

        $cotizacion->load(['estado', 'sucursal', 'detalles.producto.unidad']);

        return Inertia::render('Cotizaciones/Mia', [
            'cotizacion' => [
                'id' => $cotizacion->id_cotizacion,
                'numero' => $cotizacion->numero_cotizacion,
                'estado' => $cotizacion->estado?->nombre_estado_cotizacion,
                'fecha' => $cotizacion->fecha_solicitud?->format('d/m/Y h:i a'),
                'vencimiento' => $cotizacion->fecha_vencimiento?->format('d/m/Y'),
                'subtotal' => $cotizacion->subtotal,
                'descuento' => $cotizacion->valor_descuento,
                'total' => $cotizacion->valor_total,
                'observaciones_cliente' => $cotizacion->observaciones_cliente,
                'respuesta' => $cotizacion->observaciones_administrador,
                'pedido_id' => \App\Models\Pedido::where('id_cotizacion', $cotizacion->id_cotizacion)->value('id_pedido'),
                'puede_comprar' => $cotizacion->estado?->nombre_estado_cotizacion === EstadoCotizacion::COTIZADA,
            ],
            'sucursal' => [
                'nombre' => $cotizacion->sucursal?->nombre_sucursal,
                'telefono' => $cotizacion->sucursal?->telefono_sucursal,
                'whatsapp' => $cotizacion->sucursal?->whatsapp_sucursal,
            ],
            'detalles' => $cotizacion->detalles->map(fn (DetalleCotizacion $d) => [
                'id' => $d->id_detalle_cotizacion,
                'codigo' => $d->producto?->codigo_producto,
                'nombre' => $d->producto?->nombre_producto,
                'unidad' => $d->producto?->unidad?->abreviatura,
                'cantidad' => $d->cantidad,
                'precio' => $d->precio_unitario,
                'subtotal' => $d->subtotal,
            ]),
        ]);
    }

    // ----------------------------------------------------------------- privados

    /**
     * Guarda una «foto» de los datos del cliente: si después cambia su teléfono o dirección,
     * las cotizaciones antiguas conservan lo que él dio en ese momento.
     */
    private function copiarDatosDelCliente($usuario): ClienteCotizacion
    {
        $esPersona = (int) $usuario->id_tipo_usuario === (int) TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario');

        return ClienteCotizacion::create([
            'id_usuario' => $usuario->id_usuario,
            'id_tipo_usuario' => $usuario->id_tipo_usuario,
            'nombre' => $usuario->nombre_usuario,
            'cedula' => $esPersona ? $usuario->documento : null,
            'razon_social' => $esPersona ? null : $usuario->razon_social,
            'nit' => $esPersona ? null : $usuario->documento,
            'email' => $usuario->email,
            'telefono' => $usuario->telefono,
            'direccion' => $usuario->direccion,
            'id_municipio' => $usuario->id_municipio,
        ]);
    }

    /** COT-2026-0001, COT-2026-0002… El consecutivo reinicia cada año. */
    private function siguienteNumero(): string
    {
        $prefijo = 'COT-'.now()->year.'-';

        $ultimo = Cotizacion::where('numero_cotizacion', 'like', $prefijo.'%')
            ->lockForUpdate()
            ->orderByDesc('id_cotizacion')
            ->value('numero_cotizacion');

        $siguiente = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }
}
