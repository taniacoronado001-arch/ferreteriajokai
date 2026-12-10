<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Models\DetalleCarrito;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Carrito de compras del cliente. Solo el rol Cliente (ver routes/web.php). */
class CarritoController extends Controller
{
    private const MAXIMO = 99999;

    public function index(Request $request): Response
    {
        $usuario = $request->user();
        $carrito = Carrito::activoDe($usuario);

        // Siempre con el precio ACTUAL del catálogo; los productos inactivos no se cotizan.
        $items = DB::table('detalle_carrito as d')
            ->join('productos as p', 'p.id_producto', '=', 'd.id_producto')
            ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
            ->where('d.id_carrito', $carrito->id_carrito)
            ->orderBy('d.id_detalle_carrito')
            ->get([
                'd.id_detalle_carrito', 'p.id_producto', 'p.codigo_producto', 'p.nombre_producto',
                'p.estado', 'p.precio_producto', 'p.fotografia', 'd.cantidad',
                'u.abreviatura', 'u.permite_decimales',
            ])
            ->map(fn ($i) => [
                'id' => $i->id_detalle_carrito,
                'id_producto' => $i->id_producto,
                'codigo' => $i->codigo_producto,
                'nombre' => $i->nombre_producto,
                'activo' => $i->estado === 'Activo',
                'precio' => (float) $i->precio_producto,
                'cantidad' => (float) $i->cantidad,
                'unidad' => $i->abreviatura,
                'permite_decimales' => (bool) $i->permite_decimales,
                'foto' => Producto::urlFoto($i->fotografia),
                'subtotal' => round((float) $i->precio_producto * (float) $i->cantidad, 2),
            ]);

        $total = $items->where('activo', true)->sum('subtotal');

        return Inertia::render('Carrito/Index', [
            'items' => $items->values(),
            'total' => $total,
            'sucursales' => DB::table('sucursales as s')
                ->join('municipios as m', 'm.id_municipio', '=', 's.id_municipio')
                ->where('s.estado', 'Activo')
                ->orderBy('s.nombre_sucursal')
                ->get(['s.id_sucursal', 's.nombre_sucursal', 'm.nombre_municipio']),
            'cliente' => [
                'nombre' => $usuario->nombre_usuario,
                'telefono' => $usuario->telefono,
                'email' => $usuario->email,
            ],
        ]);
    }

    public function agregar(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless($producto->estado === Producto::ACTIVO, 404);

        $cantidad = $this->validarCantidad($request, $producto);
        $carrito = Carrito::activoDe($request->user());

        $detalle = DetalleCarrito::firstOrNew([
            'id_carrito' => $carrito->id_carrito,
            'id_producto' => $producto->id_producto,
        ]);

        // Si ya estaba en el carrito, se suma a lo que había (sin pasar del máximo).
        $detalle->cantidad = min(self::MAXIMO, (float) ($detalle->cantidad ?? 0) + $cantidad);
        $detalle->precio_unitario = $producto->precio_producto;
        $detalle->save();

        return back()->with('success', "«{$producto->nombre_producto}» se agregó a tu carrito.");
    }

    public function actualizar(Request $request, DetalleCarrito $detalle): RedirectResponse
    {
        $this->autorizar($request, $detalle);

        $cantidad = $this->validarCantidad($request, $detalle->producto);
        $detalle->update(['cantidad' => $cantidad]);

        return back()->with('success', 'Cantidad actualizada.');
    }

    public function quitar(Request $request, DetalleCarrito $detalle): RedirectResponse
    {
        $this->autorizar($request, $detalle);
        $detalle->delete();

        return back()->with('success', 'Producto quitado del carrito.');
    }

    // ----------------------------------------------------------------- privados

    /** Solo se puede tocar un renglón del propio carrito abierto. */
    private function autorizar(Request $request, DetalleCarrito $detalle): void
    {
        $carrito = $detalle->carrito;

        abort_unless(
            $carrito
            && $carrito->estado === 'activo'
            && (int) $carrito->id_usuario === (int) $request->user()->id_usuario,
            404
        );
    }

    /** Productos por unidad: solo enteros. Por metro, kilo, libra o litro: hasta 2 decimales. */
    private function validarCantidad(Request $request, Producto $producto): float
    {
        $permiteDecimales = (bool) $producto->unidad?->permite_decimales;

        $reglas = ['required', 'numeric', 'min:0.01', 'max:'.self::MAXIMO];
        if (! $permiteDecimales) {
            $reglas = ['required', 'integer', 'min:1', 'max:'.self::MAXIMO];
        }

        $datos = $request->validate(['cantidad' => $reglas], [
            'cantidad.integer' => 'Este producto se vende por unidades completas.',
        ]);

        return round((float) $datos['cantidad'], 2);
    }
}