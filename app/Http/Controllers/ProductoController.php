<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Productos del catálogo. Solo el Administrador. Los productos no se borran: se inactivan. */
class ProductoController extends Controller
{
    public function index(Request $request): Response
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $categoria = $request->integer('categoria') ?: null;
        $estado = in_array($request->query('estado'), ['Activo', 'Inactivo'], true) ? $request->query('estado') : '';

        $productos = Producto::query()
            ->with(['categoria:id_categoria,nombre_categoria', 'unidad:id_unidad_medida,abreviatura'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('nombre_producto', 'like', "%{$buscar}%")
                        ->orWhere('codigo_producto', 'like', "%{$buscar}%");
                });
            })
            ->when($categoria, fn ($q) => $q->where('id_categoria', $categoria))
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->orderBy('nombre_producto')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Producto $p) => [
                'id_producto' => $p->id_producto,
                'codigo_producto' => $p->codigo_producto,
                'nombre_producto' => $p->nombre_producto,
                'descripcion' => $p->descripcion,
                'caracteristicas' => $p->caracteristicas,
                'precio_producto' => $p->precio_producto,
                'id_categoria' => $p->id_categoria,
                'categoria' => $p->categoria?->nombre_categoria,
                'id_marca' => $p->id_marca,
                'id_unidad_medida' => $p->id_unidad_medida,
                'unidad' => $p->unidad?->abreviatura,
                'peso' => $p->peso,
                'destacado' => $p->destacado,
                'estado' => $p->estado,
                'foto' => Producto::urlFoto($p->fotografia),
            ]);

        return Inertia::render('Admin/Productos', [
            'productos' => $productos,
            'filtros' => ['buscar' => $buscar, 'categoria' => $categoria ?? '', 'estado' => $estado],
            'categorias' => DB::table('categorias')->orderBy('nombre_categoria')->get(['id_categoria', 'nombre_categoria', 'estado']),
            'marcas' => DB::table('marcas')->where('estado', 'Activo')->orderBy('nombre_marca')->get(['id_marca', 'nombre_marca']),
            'unidades' => DB::table('unidades_medida')->orderBy('nombre_unidad')->get(['id_unidad_medida', 'nombre_unidad', 'abreviatura']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas());
        $datos['fotografia'] = $this->guardarFoto($request);

        $producto = Producto::create($datos);

        Auditoria::registrar('crear', 'Productos', "Producto creado: {$producto->codigo_producto} · {$producto->nombre_producto}");

        return back()->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validate($this->reglas($producto));

        // Sin foto nueva se conserva la actual; con foto nueva se reemplaza y se borra la anterior.
        if ($request->hasFile('fotografia')) {
            $anterior = $producto->fotografia;
            $datos['fotografia'] = $this->guardarFoto($request);

            if ($anterior) {
                Storage::disk('public')->delete($anterior);
            }
        } else {
            unset($datos['fotografia']);
        }

        $precioAnterior = $producto->precio_producto;
        $producto->update($datos);

        $detalle = "Producto actualizado: {$producto->codigo_producto} · {$producto->nombre_producto} ({$producto->estado})";
        if ((float) $precioAnterior !== (float) $producto->precio_producto) {
            $detalle .= " · precio {$precioAnterior} → {$producto->precio_producto}";
        }
        Auditoria::registrar('actualizar', 'Productos', $detalle);

        return back()->with('success', 'Producto actualizado correctamente.');
    }

    private function reglas(?Producto $producto = null): array
    {
        return [
            'codigo_producto' => [
                'required', 'string', 'max:40',
                Rule::unique('productos', 'codigo_producto')->ignore($producto?->id_producto, 'id_producto'),
            ],
            'nombre_producto' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'caracteristicas' => ['nullable', 'string', 'max:2000'],
            'precio_producto' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'id_marca' => ['nullable', 'integer', 'exists:marcas,id_marca'],
            'id_unidad_medida' => ['required', 'integer', 'exists:unidades_medida,id_unidad_medida'],
            'peso' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            // Solo imágenes reales y de hasta 2 MB.
            'fotografia' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'destacado' => ['required', 'boolean'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    /** Guarda la foto en storage/app/public/productos con un nombre generado por Laravel. */
    private function guardarFoto(Request $request): ?string
    {
        return $request->hasFile('fotografia')
            ? $request->file('fotografia')->store('productos', 'public')
            : null;
    }
}