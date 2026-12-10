<?php

namespace App\Http\Middleware;

use App\Models\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a los usuarios con alguno de los roles indicados.
 *
 * Uso en rutas:
 *   ->middleware('rol:Administrador')
 *   ->middleware('rol:Administrador,Administrador de Sucursal')
 *   ->middleware('rol:personal')     // atajo: Administrador, Administrador de Sucursal, Vendedor y Empleado
 */
class RolRequerido
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return redirect()->guest(route('login'));
        }

        // Expande el atajo «personal» a los cuatro roles de la ferretería.
        $permitidos = collect($roles)
            ->flatMap(fn (string $rol) => $rol === 'personal' ? Rol::PERSONAL : [$rol])
            ->all();

        if (! $usuario->tieneRol(...$permitidos)) {
            abort(403, 'No tienes autorización para entrar a esta sección.');
        }

        return $next($request);
    }
}