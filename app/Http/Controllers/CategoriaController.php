<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Categorías del catálogo. Solo el Administrador. Las categorías no se borran: se inactivan. */
class CategoriaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categorias', [
            'categorias' => Categoria::query()
                ->withCount('productos')
                ->orderBy('nombre_categoria')
                ->get()
                ->map(fn (Categoria $c) => [
                    'id_categoria' => $c->id_categoria,
                    'nombre_categoria' => $c->nombre_categoria,
                    'descripcion_categoria' => $c->descripcion_categoria,
                    'estado' => $c->estado,
                    'productos' => $c->productos_count,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $categoria = Categoria::create($request->validate($this->reglas()));

        Auditoria::registrar('crear', 'Categorías', "Categoría creada: {$categoria->nombre_categoria}");

        return back()->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $categoria->update($request->validate($this->reglas($categoria)));

        Auditoria::registrar('actualizar', 'Categorías', "Categoría actualizada: {$categoria->nombre_categoria} ({$categoria->estado})");

        return back()->with('success', 'Categoría actualizada correctamente.');
    }

    private function reglas(?Categoria $categoria = null): array
    {
        return [
            'nombre_categoria' => [
                'required', 'string', 'max:100',
                Rule::unique('categorias', 'nombre_categoria')->ignore($categoria?->id_categoria, 'id_categoria'),
            ],
            'descripcion_categoria' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }
}