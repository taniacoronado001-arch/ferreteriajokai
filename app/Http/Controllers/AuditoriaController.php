<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Consulta del registro de auditoría. Solo el rol Administrador. */
class AuditoriaController extends Controller
{
    public function index(Request $request): Response
    {
        $consulta = Auditoria::query()->with('usuario:id_usuario,nombre_usuario');

        if ($modulo = $request->query('modulo')) {
            $consulta->where('modulo', $modulo);
        }

        if ($buscar = trim((string) $request->query('buscar'))) {
            $consulta->where(function ($q) use ($buscar) {
                $q->where('accion', 'like', "%{$buscar}%")
                    ->orWhere('descripcion', 'like', "%{$buscar}%")
                    ->orWhereHas('usuario', fn ($u) => $u->where('nombre_usuario', 'like', "%{$buscar}%"));
            });
        }

        $registros = $consulta
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_auditoria')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Auditoria $a) => [
                'id' => $a->id_auditoria,
                'fecha' => $a->fecha_hora?->format('d/m/Y H:i:s'),
                'usuario' => $a->usuario?->nombre_usuario ?? '—',
                'accion' => $a->accion,
                'modulo' => $a->modulo,
                'descripcion' => $a->descripcion,
                'ip' => $a->ip_usuario,
            ]);

        return Inertia::render('Admin/Auditoria', [
            'registros' => $registros,
            'filtros' => [
                'buscar' => (string) $request->query('buscar', ''),
                'modulo' => (string) $request->query('modulo', ''),
            ],
            'modulos' => Auditoria::query()->distinct()->orderBy('modulo')->pluck('modulo'),
        ]);
    }
}