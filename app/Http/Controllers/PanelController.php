<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Dashboard del personal. Sustituye a la ruta «/» de la Parte 1. */
class PanelController extends Controller
{
    public function index(Request $request): Response
    {
        $usuario = $request->user();

        // El Administrador ve todas las sucursales; los demás, solo la suya.
        $idSucursal = $usuario->tieneRol(Rol::ADMINISTRADOR) ? null : $usuario->id_sucursal;

        $resumen = [
            'productos' => DB::table('productos')->where('estado', 'Activo')->count(),
            'categorias' => DB::table('categorias')->where('estado', 'Activo')->count(),
            'sucursales' => DB::table('sucursales')->where('estado', 'Activo')->count(),
            'clientes' => DB::table('usuarios as u')
                ->join('roles as r', 'r.id_rol', '=', 'u.id_rol')
                ->where('r.nombre_rol', Rol::CLIENTE)
                ->count(),
        ];

        // Cotizaciones por estado. La condición de la sucursal va DENTRO del join
        // para que los estados sin cotizaciones sigan apareciendo con cero.
        $cotizacionesPorEstado = DB::table('estados_cotizacion as e')
            ->leftJoin('cotizaciones as c', function ($join) use ($idSucursal) {
                $join->on('c.id_estado_cotizacion', '=', 'e.id_estado_cotizacion');

                if ($idSucursal) {
                    $join->where('c.id_sucursal', '=', $idSucursal);
                }
            })
            ->groupBy('e.id_estado_cotizacion', 'e.nombre_estado_cotizacion')
            ->orderBy('e.id_estado_cotizacion')
            ->get([
                'e.nombre_estado_cotizacion as estado',
                DB::raw('COUNT(c.id_cotizacion) as total'),
            ]);

        $stockBajo = DB::table('inventarios as i')
            ->join('productos as p', 'p.id_producto', '=', 'i.id_producto')
            ->join('sucursales as s', 's.id_sucursal', '=', 'i.id_sucursal')
            ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
            ->whereColumn('i.stock', '<=', 'i.stock_minimo')
            ->when($idSucursal, fn ($q) => $q->where('i.id_sucursal', $idSucursal))
            ->orderBy('i.stock')
            ->limit(6)
            ->get([
                'p.nombre_producto as producto',
                's.nombre_sucursal as sucursal',
                'i.stock',
                'i.stock_minimo as minimo',
                'u.abreviatura as unidad',
            ]);

        $productosRecientes = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
            ->orderByDesc('p.id_producto')
            ->limit(6)
            ->get([
                'p.codigo_producto as codigo',
                'p.nombre_producto as nombre',
                'c.nombre_categoria as categoria',
                'p.precio_producto as precio',
                'u.abreviatura as unidad',
            ]);

        return Inertia::render('Admin/Dashboard', [
            'resumen' => $resumen,
            'cotizacionesPorEstado' => $cotizacionesPorEstado,
            'stockBajo' => $stockBajo,
            'productosRecientes' => $productosRecientes,
            'alcance' => $idSucursal
                ? ($usuario->sucursal?->nombre_sucursal ?? 'Tu sucursal')
                : 'Todas las sucursales',
        ]);
    }
}