<?php

namespace App\Http\Middleware;

use App\Models\Rol;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** Vista Blade raíz: resources/views/app.blade.php */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Datos que reciben TODAS las páginas Vue en usePage().props
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),

            // Usuario con sesión iniciada. Solo se comparte lo que la interfaz
            // necesita: todo lo que llega aquí se puede ver con F12.
            'auth' => [
                'usuario' => fn () => $this->datosUsuario($request),
            ],

            // Mensajes de una sola vez: ->with('success' | 'error' | 'info', '...')
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],

            // Cantidad de productos en el carrito del cliente (para el número del menú).
            'carrito' => fn () => $this->productosEnCarrito($request),

            // WhatsApp de la sucursal principal para el botón flotante del sitio.
            // Se guarda 10 minutos en caché; SucursalController la borra al editar.
            'contacto' => fn () => Cache::remember('contacto_principal', 600, function () {
                return Sucursal::query()
                    ->where('estado', 'Activo')
                    ->whereNotNull('whatsapp_sucursal')
                    ->orderBy('id_sucursal')
                    ->first(['nombre_sucursal', 'whatsapp_sucursal', 'telefono_sucursal'])
                    ?->only(['nombre_sucursal', 'whatsapp_sucursal', 'telefono_sucursal']);
            }),
        ];
    }

    private function datosUsuario(Request $request): ?array
    {
        $usuario = $request->user();

        if (! $usuario) {
            return null;
        }

        $usuario->loadMissing('rol');

        return [
            'id_usuario' => $usuario->id_usuario,
            'nombre_usuario' => $usuario->nombre_usuario,
            'email' => $usuario->email,
            'rol' => $usuario->rol?->nombre_rol,
            'es_personal' => $usuario->esPersonal(),
            'es_administrador' => $usuario->tieneRol(Rol::ADMINISTRADOR),
            'puede_gestionar_usuarios' => $usuario->tieneRol(Rol::ADMINISTRADOR, Rol::ADMIN_SUCURSAL),
            // Parte 3: qué módulos del panel ve cada rol.
            'es_cliente' => $usuario->esCliente(),
            'puede_inventario' => $usuario->tieneRol(Rol::ADMINISTRADOR, Rol::ADMIN_SUCURSAL, Rol::EMPLEADO),
            'puede_pedidos' => $usuario->tieneRol(Rol::ADMINISTRADOR, Rol::ADMIN_SUCURSAL, Rol::VENDEDOR, Rol::EMPLEADO),
            'puede_cotizaciones' => $usuario->tieneRol(Rol::ADMINISTRADOR, Rol::ADMIN_SUCURSAL, Rol::VENDEDOR),
        ];
    }

    private function productosEnCarrito(Request $request): int
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->esCliente()) {
            return 0;
        }

        return DB::table('carritos as c')
            ->join('detalle_carrito as d', 'd.id_carrito', '=', 'c.id_carrito')
            ->where('c.id_usuario', $usuario->id_usuario)
            ->where('c.estado', 'activo')
            ->count('d.id_detalle_carrito');
    }
}
