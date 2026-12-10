<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Catálogo público: cualquier visitante puede ver productos y precios. */
class CatalogoController extends Controller
{
    public function index(Request $request): Response
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $categoria = $request->integer('categoria') ?: null;

        $productos = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
            ->where('p.estado', 'Activo')
            ->where('c.estado', 'Activo')
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('p.nombre_producto', 'like', "%{$buscar}%")
                        ->orWhere('p.codigo_producto', 'like', "%{$buscar}%");
                });
            })
            ->when($categoria, fn ($q) => $q->where('p.id_categoria', $categoria))
            ->select([
                'p.id_producto as id',
                'p.codigo_producto as codigo',
                'p.nombre_producto as nombre',
                'p.precio_producto as precio',
                'p.fotografia',
                'c.nombre_categoria as categoria',
                'u.abreviatura as unidad',
            ])
            // Suma del stock en todas las sucursales (null = nunca se registró inventario).
            ->selectSub(
                DB::table('inventarios as i')
                    ->selectRaw('SUM(i.stock)')
                    ->whereColumn('i.id_producto', 'p.id_producto'),
                'stock_total'
            )
            ->orderBy('p.nombre_producto')
            ->paginate(12)
            ->withQueryString()
            ->through(fn ($p) => [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'precio' => $p->precio,
                'categoria' => $p->categoria,
                'unidad' => $p->unidad,
                'foto' => Producto::urlFoto($p->fotografia),
                'disponibilidad' => Producto::textoDisponibilidad($p->stock_total === null ? null : (float) $p->stock_total),
            ]);

        return Inertia::render('Catalogo/Index', [
            'productos' => $productos,
            'categorias' => DB::table('categorias')
                ->where('estado', 'Activo')
                ->orderBy('nombre_categoria')
                ->get(['id_categoria', 'nombre_categoria']),
            'filtros' => ['buscar' => $buscar, 'categoria' => $categoria ?? ''],
        ]);
    }

    public function show(Producto $producto): Response
    {
        // Un producto inactivo no se muestra al público.
        abort_unless($producto->estado === Producto::ACTIVO, 404);

        $producto->load(['categoria:id_categoria,nombre_categoria,estado', 'marca:id_marca,nombre_marca', 'unidad']);

        // Disponibilidad por sucursal: se muestra un texto, no la cantidad exacta.
        $sucursales = DB::table('sucursales as s')
            ->join('municipios as m', 'm.id_municipio', '=', 's.id_municipio')
            ->leftJoin('inventarios as i', function ($join) use ($producto) {
                $join->on('i.id_sucursal', '=', 's.id_sucursal')
                    ->where('i.id_producto', '=', $producto->id_producto);
            })
            ->where('s.estado', 'Activo')
            ->orderBy('s.nombre_sucursal')
            ->get(['s.nombre_sucursal', 'm.nombre_municipio', 'i.stock', 'i.stock_minimo'])
            ->map(fn ($s) => [
                'sucursal' => $s->nombre_sucursal,
                'municipio' => $s->nombre_municipio,
                'disponibilidad' => Producto::textoDisponibilidad(
                    $s->stock === null ? null : (float) $s->stock,
                    (float) $s->stock_minimo
                ),
            ]);

        $relacionados = Producto::query()
            ->with('unidad:id_unidad_medida,abreviatura')
            ->where('estado', Producto::ACTIVO)
            ->where('id_categoria', $producto->id_categoria)
            ->where('id_producto', '!=', $producto->id_producto)
            ->orderBy('nombre_producto')
            ->limit(4)
            ->get()
            ->map(fn (Producto $r) => [
                'id' => $r->id_producto,
                'nombre' => $r->nombre_producto,
                'precio' => $r->precio_producto,
                'unidad' => $r->unidad?->abreviatura,
                'categoria' => $producto->categoria?->nombre_categoria,
                'foto' => Producto::urlFoto($r->fotografia),
            ]);

        return Inertia::render('Catalogo/Show', [
            'producto' => [
                'id' => $producto->id_producto,
                'codigo' => $producto->codigo_producto,
                'nombre' => $producto->nombre_producto,
                'descripcion' => $producto->descripcion,
                'caracteristicas' => $producto->caracteristicas,
                'precio' => $producto->precio_producto,
                'categoria' => $producto->categoria?->nombre_categoria,
                'marca' => $producto->marca?->nombre_marca,
                'unidad' => $producto->unidad?->abreviatura,
                'unidad_nombre' => $producto->unidad?->nombre_unidad,
                'permite_decimales' => (bool) $producto->unidad?->permite_decimales,
                'peso' => $producto->peso,
                'foto' => Producto::urlFoto($producto->fotografia),
            ],
            'sucursales' => $sucursales,
            'relacionados' => $relacionados,
        ]);
    }
}