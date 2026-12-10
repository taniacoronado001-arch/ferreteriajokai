<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Página de inicio pública del sitio. */
class InicioController extends Controller
{
    public function __invoke(): Response
    {
        $sucursales = Sucursal::query()
            ->with('municipio:id_municipio,nombre_municipio')
            ->where('estado', 'Activo')
            ->orderBy('nombre_sucursal')
            ->get()
            ->map(fn (Sucursal $s) => [
                'id_sucursal' => $s->id_sucursal,
                'nombre' => $s->nombre_sucursal,
                'municipio' => $s->municipio?->nombre_municipio,
                'direccion' => $s->direccion_sucursal,
                'telefono' => $s->telefono_sucursal,
                'whatsapp' => $s->whatsapp_sucursal,
                'horario' => $s->horario_atencion,
            ]);

        // Productos marcados como «destacado» en el catálogo.
        $destacados = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->join('unidades_medida as u', 'u.id_unidad_medida', '=', 'p.id_unidad_medida')
            ->where('p.estado', 'Activo')
            ->where('p.destacado', true)
            ->orderByDesc('p.id_producto')
            ->limit(8)
            ->get([
                'p.id_producto as id',
                'p.nombre_producto as nombre',
                'c.nombre_categoria as categoria',
                'p.precio_producto as precio',
                'u.abreviatura as unidad',
                'p.fotografia',
            ])
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'categoria' => $p->categoria,
                'precio' => $p->precio,
                'unidad' => $p->unidad,
                'foto' => Producto::urlFoto($p->fotografia),
            ]);

        return Inertia::render('Inicio', [
            'sucursales' => $sucursales,
            'destacados' => $destacados,
        ]);
    }
}