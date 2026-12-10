<?php

namespace App\Providers;

use App\Mail\RestablecerContrasena;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cuando Laravel necesita enviar el enlace para restablecer la contraseña,
        // usamos nuestro correo en español en lugar del predeterminado en inglés.
        ResetPassword::toMailUsing(
            fn (object $usuario, string $token) => new RestablecerContrasena($usuario, $token)
        );
    }
}