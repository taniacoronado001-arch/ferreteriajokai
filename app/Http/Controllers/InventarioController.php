<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConAlcanceDeSucursal;
use App\Models\Auditoria;
use App\Models\Inventario;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inventario por sucursal.
 * Administrador: elige cualquier sucursal. Administrador de Sucursal y Empleado: solo la suya.
 */
class InventarioController extends Controller
{
    use ConAlcanceDeSucursal;

    public function index(Request $request): Response
    {
        $propia = $this->idSucursalPermitida($request);

        $sucursales = DB::table('sucursales')
            ->where('estado', 'Activo')
            ->when($propia, fn ($q) => $q->where('id_sucursal', $propia))
            ->orderBy('nombre_sucursal')
            ->get(['id_sucursal', 'nombre_sucursal']);

        // Sucursal elegida: la solicitada si está permitida; si no, la primera.
        $idSucursal = $sucursales->firstWhere('id_sucursal', $request->integer('sucursal'))?->id_sucursal
            ?? $sucursales->first()?->id_sucursal;

        $buscar = trim((string) $request->query('buscar', ''));
        $soloBajos = $request->boolean('bajos');

        $filas = collect();
        $movimientos = collect();

        if ($idSucursal) {
            // Todos los productos activos; los que nunca tuvieron inventario aparecen con 0.
            $filas = DB::table('productos as p')
                ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
                ->leftJoin('inventarios as i', function ($join) use ($idSucursal) {
                    $join->on('i.id_producto', '=', 'p.id_producto')->where('i.id_sucursal', '=', $idSucursal);
                })
                ->where('p.estado', 'Activo')
                ->when($buscar !== '', function ($q) use ($buscar) {
                    $q->where(function ($q) use ($buscar) {
                        $q->where('p.nombre_producto', 'like', "%{$buscar}%")
                            ->orWhere('p.codigo_producto', 'like', "%{$buscar}%");
                    });
                })
                ->when($soloBajos, fn ($q) => $q->whereRaw('COALESCE(i.stock, 0) <= COALESCE(i.stock_minimo, 0)'))
                ->orderBy('p.nombre_producto')
                ->select([
                    'p.id_producto', 'p.codigo_producto', 'p.nombre_producto',
                    'u.abreviatura', 'u.permite_decimales',
                    DB::raw('COALESCE(i.stock, 0) as stock'),
                    DB::raw('COALESCE(i.stock_minimo, 0) as stock_minimo'),
                ])
                ->paginate(12)
                ->withQueryString()
                ->through(fn ($f) => [
                    'id_producto' => $f->id_producto,
                    'codigo' => $f->codigo_producto,
                    'nombre' => $f->nombre_producto,
                    'unidad' => $f->abreviatura,
                    'permite_decimales' => (bool) $f->permite_decimales,
                    'stock' => (float) $f->stock,
                    'minimo' => (float) $f->stock_minimo,
                    'bajo' => (float) $f->stock <= (float) $f->stock_minimo,
                ]);

            $movimientos = DB::table('movimientos_inventario as m')
                ->join('inventarios as i', 'i.id_inventario', '=', 'm.id_inventario')
                ->join('productos as p', 'p.id_producto', '=', 'i.id_producto')
                ->join('usuarios as u', 'u.id_usuario', '=', 'm.id_usuario')
                ->where('i.id_sucursal', $idSucursal)
                ->orderByDesc('m.id_movimiento_inventario')
                ->limit(8)
                ->get([
                    'm.fecha_movimiento', 'm.tipo_movimiento', 'm.cantidad', 'm.stock_anterior',
                    'm.stock_nuevo', 'm.observacion', 'p.nombre_producto', 'u.nombre_usuario',
                ])
                ->map(fn ($m) => [
                    'fecha' => \Carbon\Carbon::parse($m->fecha_movimiento)->format('d/m/Y h:i a'),
                    'tipo' => $m->tipo_movimiento,
                    'producto' => $m->nombre_producto,
                    'cantidad' => (float) $m->cantidad,
                    'anterior' => (float) $m->stock_anterior,
                    'nuevo' => (float) $m->stock_nuevo,
                    'persona' => $m->nombre_usuario,
                    'observacion' => $m->observacion,
                ]);
        }

        return Inertia::render('Admin/Inventario', [
            'filas' => $filas,
            'movimientos' => $movimientos,
            'sucursales' => $sucursales,
            'filtros' => ['sucursal' => $idSucursal, 'buscar' => $buscar, 'bajos' => $soloBajos],
        ]);
    }

    /** Entrada, salida o ajuste de stock. Deja siempre un registro en movimientos_inventario. */
    public function movimiento(Request $request): RedirectResponse
    {
        $propia = $this->idSucursalPermitida($request);

        $datos = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id_sucursal'],
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'tipo_movimiento' => ['required', Rule::in(['ENTRADA', 'SALIDA', 'AJUSTE'])],
            // ENTRADA y SALIDA: cantidad a sumar o restar. AJUSTE: el stock real contado (puede ser 0).
            'cantidad' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'observacion' => ['nullable', 'string', 'max:255', 'required_if:tipo_movimiento,AJUSTE'],
        ], ['observacion.required_if' => 'Explica el motivo del ajuste.']);

        abort_if($propia && (int) $datos['id_sucursal'] !== $propia, 403);

        $producto = Producto::with('unidad')->findOrFail($datos['id_producto']);
        $cantidad = round((float) $datos['cantidad'], 2);

        if ($datos['tipo_movimiento'] !== 'AJUSTE' && $cantidad <= 0) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser mayor que cero.']);
        }

        if (! $producto->unidad?->permite_decimales && floor($cantidad) !== $cantidad) {
            throw ValidationException::withMessages(['cantidad' => 'Este producto se maneja por unidades completas.']);
        }

        DB::transaction(function () use ($request, $datos, $cantidad, $producto) {
            $inventario = Inventario::where('id_producto', $producto->id_producto)
                ->where('id_sucursal', $datos['id_sucursal'])
                ->lockForUpdate()
                ->first()
                ?? Inventario::create([
                    'id_producto' => $producto->id_producto,
                    'id_sucursal' => $datos['id_sucursal'],
                    'stock' => 0,
                    'stock_minimo' => 0,
                ]);

            $anterior = (float) $inventario->stock;

            $nuevo = match ($datos['tipo_movimiento']) {
                'ENTRADA' => $anterior + $cantidad,
                'SALIDA' => $anterior - $cantidad,
                'AJUSTE' => $cantidad,
            };

            if ($nuevo < 0) {
                throw ValidationException::withMessages(['cantidad' => "No hay suficiente stock: hay {$anterior} y quieres sacar {$cantidad}."]);
            }

            $inventario->update(['stock' => $nuevo]);

            MovimientoInventario::create([
                'id_inventario' => $inventario->id_inventario,
                'id_usuario' => $request->user()->id_usuario,
                'tipo_movimiento' => $datos['tipo_movimiento'],
                // En un ajuste se guarda la diferencia real que se aplicó.
                'cantidad' => $datos['tipo_movimiento'] === 'AJUSTE' ? abs($nuevo - $anterior) : $cantidad,
                'stock_anterior' => $anterior,
                'stock_nuevo' => $nuevo,
                'observacion' => $datos['observacion'] ?? null,
            ]);

            Auditoria::registrar(
                'inventario',
                'Inventario',
                "{$datos['tipo_movimiento']} · {$producto->nombre_producto}: {$anterior} → {$nuevo} (sucursal {$datos['id_sucursal']})"
            );
        });

        return back()->with('success', 'Inventario actualizado.');
    }

    /** Stock mínimo: por debajo de este valor el producto aparece en «Stock bajo». */
    public function minimo(Request $request): RedirectResponse
    {
        $propia = $this->idSucursalPermitida($request);

        $datos = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id_sucursal'],
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ]);

        abort_if($propia && (int) $datos['id_sucursal'] !== $propia, 403);

        Inventario::updateOrCreate(
            ['id_producto' => $datos['id_producto'], 'id_sucursal' => $datos['id_sucursal']],
            ['stock_minimo' => $datos['stock_minimo']]
        );

        return back()->with('success', 'Stock mínimo actualizado.');
    }
}