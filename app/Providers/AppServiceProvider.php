<?php

namespace App\Providers;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production') || env('FORCE_HTTPS', false)) {
            URL::forceScheme('https');
        }
        // Cuando Laravel necesita enviar el enlace para restablecer la contraseña,
        // usamos nuestro correo en español en lugar del predeterminado en inglés.
        ResetPassword::toMailUsing(
            fn (object $usuario, string $token) => new RestablecerContrasena($usuario, $token)
        );
    }
}