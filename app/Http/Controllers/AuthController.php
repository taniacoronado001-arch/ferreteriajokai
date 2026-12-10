<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /** Muestra el formulario de inicio de sesión. */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /** Valida las credenciales e inicia la sesión. */
    public function store(Request $request): RedirectResponse
    {
        // 1. Normalizar el correo: «Ana@Correo.com » y «ana@correo.com» son la misma cuenta.
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        // 2. Validar el formato de los datos.
        $datos = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'password.required' => 'Escribe tu contraseña.',
        ]);

        // 3. Límite de intentos: máximo 5 fallos por correo e IP cada 60 segundos.
        $clave = $datos['email'] . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $segundos = RateLimiter::availableIn($clave);

            throw ValidationException::withMessages([
                'login' => "Demasiados intentos. Inténtalo de nuevo en {$segundos} segundos.",
            ]);
        }

        // 4. Comprobar correo y contraseña SIN abrir la sesión todavía.
        //    El mensaje es genérico: no revela si el correo existe.
        if (! Auth::validate(['email' => $datos['email'], 'password' => $datos['password']])) {
            RateLimiter::hit($clave, 60);

            Auditoria::registrar('login_fallido', 'Seguridad', "Intento fallido con el correo {$datos['email']}");

            throw ValidationException::withMessages([
                'login' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        // 5. Credenciales correctas: ahora sí se revisa el estado de la cuenta.
        $usuario = Usuario::where('email', $datos['email'])->firstOrFail();

        if (! $usuario->estaActivo()) {
            throw ValidationException::withMessages([
                'login' => 'Tu cuenta está inactiva. Comunícate con la ferretería.',
            ]);
        }

        // 6. Abrir la sesión.
        Auth::login($usuario, $request->boolean('remember'));
        RateLimiter::clear($clave);

        // Protege contra «fijación de sesión»: el identificador de sesión cambia al entrar.
        $request->session()->regenerate();

        Usuario::whereKey($usuario->id_usuario)->update(['ultimo_acceso' => now()]);
        Auditoria::registrar('login', 'Seguridad', 'Inicio de sesión', $usuario->id_usuario);

        // 7. El personal va al panel; los clientes al sitio. Si venía de una
        //    página protegida, intended() lo devuelve a ella.
        return redirect()->intended(
            $usuario->esPersonal() ? route('panel.index') : route('inicio')
        );
    }

    /** Cierra la sesión. */
    public function destroy(Request $request): RedirectResponse
    {
        Auditoria::registrar('logout', 'Seguridad', 'Cierre de sesión');

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio')->with('info', 'Cerraste tu sesión.');
    }
}