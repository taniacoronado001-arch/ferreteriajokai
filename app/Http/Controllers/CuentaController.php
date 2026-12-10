<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Municipio;
use App\Models\TipoUsuario;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** «Mi cuenta»: cada persona edita sus propios datos y su contraseña. */
class CuentaController extends Controller
{
    public function edit(Request $request): Response
    {
        $u = $request->user();

        return Inertia::render('Cuenta/MiCuenta', [
            'perfil' => [
                'nombre_usuario' => $u->nombre_usuario,
                'email' => $u->email,
                'telefono' => $u->telefono,
                'documento' => $u->documento,
                'razon_social' => $u->razon_social,
                'direccion' => $u->direccion,
                'id_municipio' => $u->id_municipio,
                'id_tipo_usuario' => $u->id_tipo_usuario,
            ],
            'tipos' => TipoUsuario::orderBy('id_tipo_usuario')->get(['id_tipo_usuario', 'nombre_tipo_usuario']),
            'municipios' => Municipio::orderBy('nombre_municipio')->get(['id_municipio', 'nombre_municipio']),
        ]);
    }

    public function updatePerfil(Request $request): RedirectResponse
    {
        $u = $request->user();

        $request->merge([
            'documento' => preg_replace('/[\s.]/', '', (string) $request->input('documento')),
            'telefono' => preg_replace('/\D/', '', (string) $request->input('telefono')),
        ]);

        $idNatural = TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario');

        $datos = $request->validate([
            'id_tipo_usuario' => ['required', 'integer', 'exists:tipos_usuario,id_tipo_usuario'],
            'nombre_usuario' => ['required', 'string', 'min:3', 'max:150'],
            'razon_social' => [
                'nullable', 'string', 'max:200',
                Rule::requiredIf(fn () => (int) $request->input('id_tipo_usuario') !== (int) $idNatural),
            ],
            // El documento es obligatorio para clientes; el personal puede dejarlo vacío.
            'documento' => [
                Rule::requiredIf(fn () => $u->esCliente()),
                'nullable',
                'regex:/^[0-9]{5,12}(-[0-9])?$/',
                Rule::unique('usuarios', 'documento')->ignore($u->id_usuario, 'id_usuario'),
            ],
            'telefono' => ['required', 'regex:/^[0-9]{7,15}$/'],
            'id_municipio' => ['required', 'integer', 'exists:municipios,id_municipio'],
            'direccion' => ['nullable', 'string', 'max:150'],
        ], [
            'documento.regex' => 'Escribe solo números. Para un NIT puedes incluir el dígito de verificación (900123456-7).',
            'telefono.regex' => 'Escribe un número de teléfono válido (solo números).',
        ]);

        $esNatural = (int) $datos['id_tipo_usuario'] === (int) $idNatural;

        $u->update([
            'id_tipo_usuario' => $datos['id_tipo_usuario'],
            'nombre_usuario' => $datos['nombre_usuario'],
            'razon_social' => $esNatural ? null : $datos['razon_social'],
            'documento' => $datos['documento'] ?: null,
            'telefono' => $datos['telefono'],
            'id_municipio' => $datos['id_municipio'],
            'direccion' => $datos['direccion'] ?? null,
        ]);

        Auditoria::registrar('actualizar_perfil', 'Mi cuenta', 'Actualizó sus datos personales');

        return back()->with('success', 'Tus datos se guardaron correctamente.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            // Exige la contraseña actual: protege la cuenta si alguien deja la sesión abierta.
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_actual', Password::min(8)->letters()->numbers()],
        ], [
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ]);

        // Asignar con update() cifra la contraseña gracias al cast 'hashed'.
        Usuario::findOrFail($request->user()->id_usuario)->update(['password' => $request->input('password')]);

        Auditoria::registrar('cambio_contrasena', 'Mi cuenta', 'Cambió su contraseña');

        return back()->with('success', 'Tu contraseña se actualizó correctamente.');
    }
}