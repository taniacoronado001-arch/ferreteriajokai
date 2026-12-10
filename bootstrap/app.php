<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RolRequerido;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        // Se ejecutan en TODAS las rutas web, en este orden.
        $middleware->web(append: [
            UsuarioActivo::class,
            HandleInertiaRequests::class,
        ]);

        // Alias para proteger rutas por rol: ->middleware('rol:Administrador')
        $middleware->alias([
            'rol' => RolRequerido::class,
        ]);

        // A dónde enviar a quien NO ha iniciado sesión...
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        // ...y a quien YA la tiene e intenta abrir /ingresar o /registro.
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->esPersonal()
                ? route('panel.index')
                : route('inicio')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Lo que ya traía tu proyecto: responder en JSON a /api y a peticiones JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Páginas de error con la identidad de Jokai (solo fuera del entorno local,
        // para no esconder los errores detallados mientras desarrollas).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $estado = $response->getStatusCode();

            if (! app()->environment(['local', 'testing']) && in_array($estado, [403, 404, 500, 503], true)) {
                return Inertia::render('Error', ['status' => $estado])
                    ->toResponse($request)
                    ->setStatusCode($estado);
            }

            // 419 = la página estuvo abierta demasiado tiempo y expiró el token de seguridad.
            if ($estado === 419) {
                return back()->with('info', 'La página expiró. Inténtalo de nuevo.');
            }

            return $response;
        });
    })->create();