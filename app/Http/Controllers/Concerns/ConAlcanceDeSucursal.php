<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Rol;
use Illuminate\Http\Request;

/**
 * Define qué sucursal puede ver cada persona del personal.
 *  - Administrador: todas (devuelve null).
 *  - Los demás: solo la suya. Si no tienen sucursal asignada se les niega el acceso,
 *    para que un error de configuración nunca muestre datos de todas las sedes.
 */
trait ConAlcanceDeSucursal
{
    protected function idSucursalPermitida(Request $request): ?int
    {
        $usuario = $request->user();

        if ($usuario->tieneRol(Rol::ADMINISTRADOR)) {
            return null;
        }

        abort_if(! $usuario->id_sucursal, 403, 'Tu cuenta no tiene una sucursal asignada.');

        return (int) $usuario->id_sucursal;
    }
}