<?php

namespace App\Http\Controllers;

use App\Mail\BienvenidaCliente;
use App\Models\Auditoria;
use App\Models\Municipio;
use App\Models\Rol;
use App\Models\TipoUsuario;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RegistroController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Registro', [
            'tipos' => TipoUsuario::orderBy('id_tipo_usuario')->get(['id_tipo_usuario', 'nombre_tipo_usuario']),
            'municipios' => Municipio::orderBy('nombre_municipio')->get(['id_municipio', 'nombre_municipio']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Limpiar lo que escribió la persona antes de validar.
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'documento' => preg_replace('/[\s.]/', '', (string) $request->input('documento')),
            'telefono' => preg_replace('/\D/', '', (string) $request->input('telefono')),
        ]);

        $idNatural = TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario');

        $datos = $request->validate([
            'id_tipo_usuario' => ['required', 'integer', 'exists:tipos_usuario,id_tipo_usuario'],
            'nombre_usuario' => ['required', 'string', 'min:3', 'max:150'],
            // La razón social solo es obligatoria para empresas.
            'razon_social' => [
                'nullable', 'string', 'max:200',
                Rule::requiredIf(fn () => (int) $request->input('id_tipo_usuario') !== (int) $idNatural),
            ],
            // Cédula (5 a 12 dígitos) o NIT con dígito de verificación (900123456-7).
            'documento' => ['required', 'regex:/^[0-9]{5,12}(-[0-9])?$/', 'unique:usuarios,documento'],
            'telefono' => ['required', 'regex:/^[0-9]{7,15}$/'],
            'email' => ['required', 'email', 'max:150', 'unique:usuarios,email'],
            'id_municipio' => ['required', 'integer', 'exists:municipios,id_municipio'],
            'direccion' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'acepta_datos' => ['accepted'],
        ], [
            'documento.regex' => 'Escribe solo números. Para un NIT puedes incluir el dígito de verificación (900123456-7).',
            'telefono.regex' => 'Escribe un número de teléfono válido (solo números).',
            'acepta_datos.accepted' => 'Debes autorizar el tratamiento de tus datos personales para crear la cuenta.',
        ]);

        $esNatural = (int) $datos['id_tipo_usuario'] === (int) $idNatural;

        // Los datos los decide el servidor: la persona NO puede elegir su rol ni su estado.
        $usuario = Usuario::create([
            'id_tipo_usuario' => $datos['id_tipo_usuario'],
            'nombre_usuario' => $datos['nombre_usuario'],
            'razon_social' => $esNatural ? null : $datos['razon_social'],
            'documento' => $datos['documento'],
            'telefono' => $datos['telefono'],
            'email' => $datos['email'],
            'id_municipio' => $datos['id_municipio'],
            'direccion' => $datos['direccion'] ?? null,
            'password' => $datos['password'],
            'id_rol' => Rol::where('nombre_rol', Rol::CLIENTE)->value('id_rol'),
            'estado' => Usuario::ACTIVO,
            'fecha_aceptacion_datos' => now(),
        ]);

        Auditoria::registrar('registro', 'Seguridad', "Nuevo cliente registrado: {$usuario->email}", $usuario->id_usuario);

        // Un fallo del correo no debe impedir que la persona quede registrada.
        try {
            Mail::send(new BienvenidaCliente($usuario));
        } catch (Throwable $e) {
            report($e);
        }

        // La cuenta queda lista: se inicia la sesión de una vez.
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()
            ->route('inicio')
            ->with('success', '¡Bienvenido a Ferretería Jokai! Tu cuenta quedó creada.');
    }
}