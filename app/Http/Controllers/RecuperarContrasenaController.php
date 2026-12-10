<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Usuario;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RecuperarContrasenaController extends Controller
{
    /** Formulario «¿Olvidaste tu contraseña?» */
    public function create(): Response
    {
        return Inertia::render('Auth/OlvideContrasena');
    }

    /** Envía el enlace al correo. */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
        ]);

        try {
            // Solo se envía a cuentas activas. Laravel crea el token y avisa a
            // Usuario::sendPasswordResetNotification(), que usa nuestro correo.
            Password::sendResetLink([
                'email' => Str::lower(trim($datos['email'])),
                'estado' => Usuario::ACTIVO,
            ]);
        } catch (Throwable $e) {
            report($e); // queda en storage/logs/laravel.log
        }

        // Siempre el mismo mensaje: no se revela si el correo está registrado.
        return back()->with(
            'info',
            'Si el correo está registrado, te enviamos un enlace para crear una nueva contraseña. Revisa también la carpeta de spam.'
        );
    }

    /** Formulario para escribir la nueva contraseña (llega desde el correo). */
    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Auth/RestablecerContrasena', [
            'token' => $token,
            'email' => (string) $request->query('email'),
        ]);
    }

    /** Guarda la nueva contraseña. */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaPassword::min(8)->letters()->numbers()],
        ]);

        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Usuario $usuario, string $password) {
                $usuario->forceFill([
                    'password' => $password, // el cast 'hashed' la cifra
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($usuario));

                Auditoria::registrar('contrasena_restablecida', 'Seguridad', 'Contraseña creada con enlace del correo', $usuario->id_usuario);
            }
        );

        if ($estado !== Password::PASSWORD_RESET) {
            // Enlace vencido, correo que no corresponde, etc. El texto sale de lang/es/passwords.php
            throw ValidationException::withMessages(['email' => __($estado)]);
        }

        return redirect()
            ->route('login')
            ->with('success', 'Tu contraseña quedó guardada. Ya puedes iniciar sesión.');
    }
}