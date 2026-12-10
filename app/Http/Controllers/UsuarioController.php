<?php

namespace App\Http\Controllers;

use App\Mail\InvitacionPersonal;
use App\Models\Auditoria;
use App\Models\Municipio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\TipoUsuario;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Gestión de usuarios.
 *
 *  - Administrador: ve y gestiona a todos.
 *  - Administrador de Sucursal: solo a los Vendedores y Empleados de SU sucursal.
 *
 * Los usuarios NO se eliminan (tienen cotizaciones y pedidos asociados): se inactivan.
 */
class UsuarioController extends Controller
{
    /** Roles que puede crear y editar un Administrador de Sucursal. */
    private const ROLES_ADMIN_SUCURSAL = [Rol::VENDEDOR, Rol::EMPLEADO];

    // ------------------------------------------------------------------ listado

    public function index(Request $request): Response
    {
        $actor = $request->user();

        $consulta = $this->consultaVisible($actor)
            ->with(['rol:id_rol,nombre_rol', 'sucursal:id_sucursal,nombre_sucursal', 'municipio:id_municipio,nombre_municipio', 'tipoUsuario:id_tipo_usuario,nombre_tipo_usuario']);

        if ($buscar = trim((string) $request->query('buscar'))) {
            $consulta->where(function (Builder $q) use ($buscar) {
                $q->where('nombre_usuario', 'like', "%{$buscar}%")
                    ->orWhere('email', 'like', "%{$buscar}%")
                    ->orWhere('documento', 'like', "%{$buscar}%")
                    ->orWhere('telefono', 'like', "%{$buscar}%");
            });
        }

        if ($rol = $request->query('rol')) {
            $consulta->where('id_rol', (int) $rol);
        }

        if (in_array($request->query('estado'), [Usuario::ACTIVO, Usuario::INACTIVO], true)) {
            $consulta->where('estado', $request->query('estado'));
        }

        $usuarios = $consulta
            ->orderBy('nombre_usuario')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Usuario $u) => $this->presentar($u, $actor));

        return Inertia::render('Admin/Usuarios', [
            'usuarios' => $usuarios,
            'filtros' => [
                'buscar' => (string) $request->query('buscar', ''),
                'rol' => (string) $request->query('rol', ''),
                'estado' => (string) $request->query('estado', ''),
            ],
            'roles' => $this->rolesAsignables($actor)->get(['id_rol', 'nombre_rol']),
            'sucursales' => $this->sucursalesAsignables($actor),
            'tipos' => TipoUsuario::orderBy('id_tipo_usuario')->get(['id_tipo_usuario', 'nombre_tipo_usuario']),
            'municipios' => Municipio::orderBy('nombre_municipio')->get(['id_municipio', 'nombre_municipio']),
        ]);
    }

    // ------------------------------------------------------------------ crear

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $datos = $this->validar($request, $actor);

        // La persona crea su propia contraseña con el enlace del correo.
        // Mientras tanto la cuenta tiene una clave aleatoria que nadie conoce.
        $usuario = Usuario::create($datos + [
            'password' => Str::password(32),
            'estado' => Usuario::ACTIVO,
        ]);

        Auditoria::registrar('crear', 'Usuarios', "Usuario creado: {$usuario->email} ({$usuario->rol->nombre_rol})");

        if ($this->enviarInvitacion($usuario)) {
            return back()->with('success', "Usuario creado. Se envió un correo a {$usuario->email} para que cree su contraseña.");
        }

        return back()->with('info', 'Usuario creado, pero no se pudo enviar el correo. Usa «Enviar enlace» desde la lista cuando el correo esté configurado.');
    }

    // ------------------------------------------------------------------ editar

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $actor = $request->user();
        $this->autorizar($actor, $usuario);

        $datos = $this->validar($request, $actor, $usuario);

        // No puedes cambiarte tu propio rol, ni dejar al sitio sin Administrador activo.
        if ((int) $datos['id_rol'] !== (int) $usuario->id_rol) {
            if ($usuario->is($actor)) {
                throw ValidationException::withMessages(['id_rol' => 'No puedes cambiar tu propio rol.']);
            }

            if ($this->esUltimoAdministradorActivo($usuario)) {
                throw ValidationException::withMessages(['id_rol' => 'Es el único Administrador activo: no se le puede cambiar el rol.']);
            }
        }

        $usuario->update($datos);

        Auditoria::registrar('actualizar', 'Usuarios', "Usuario actualizado: {$usuario->email}");

        return back()->with('success', 'Usuario actualizado correctamente.');
    }

    // ------------------------------------------------------------ activar / inactivar

    public function cambiarEstado(Request $request, Usuario $usuario): RedirectResponse
    {
        $actor = $request->user();
        $this->autorizar($actor, $usuario);

        if ($usuario->is($actor)) {
            return back()->with('error', 'No puedes inactivar tu propia cuenta.');
        }

        if ($usuario->estaActivo() && $this->esUltimoAdministradorActivo($usuario)) {
            return back()->with('error', 'Es el único Administrador activo: no se puede inactivar.');
        }

        $nuevo = $usuario->estaActivo() ? Usuario::INACTIVO : Usuario::ACTIVO;
        $usuario->update(['estado' => $nuevo]);

        Auditoria::registrar('cambiar_estado', 'Usuarios', "{$usuario->email} pasó a {$nuevo}");

        return back()->with('success', $nuevo === Usuario::ACTIVO ? 'Cuenta activada.' : 'Cuenta inactivada.');
    }

    // ------------------------------------------------------------- enviar enlace

    public function enviarEnlace(Request $request, Usuario $usuario): RedirectResponse
    {
        $this->autorizar($request->user(), $usuario);

        if (! $usuario->estaActivo()) {
            return back()->with('error', 'Activa la cuenta antes de enviar el enlace.');
        }

        if ($this->enviarInvitacion($usuario)) {
            Auditoria::registrar('enviar_enlace', 'Usuarios', "Enlace de contraseña enviado a {$usuario->email}");

            return back()->with('success', "Enlace enviado a {$usuario->email}.");
        }

        return back()->with('error', 'No se pudo enviar el correo. Revisa la configuración (php artisan correo:probar).');
    }

    // =================================================================== privados

    /** Usuarios que el actor puede ver. */
    private function consultaVisible(Usuario $actor): Builder
    {
        if ($actor->tieneRol(Rol::ADMINISTRADOR)) {
            return Usuario::query();
        }

        // Administrador de Sucursal: sin sucursal asignada no hay nada que mostrar.
        abort_if($actor->id_sucursal === null, 403, 'Tu cuenta no tiene una sucursal asignada.');

        return Usuario::query()
            ->where('id_sucursal', $actor->id_sucursal)
            ->whereHas('rol', fn ($q) => $q->whereIn('nombre_rol', self::ROLES_ADMIN_SUCURSAL));
    }

    private function puedeGestionar(Usuario $actor, Usuario $objetivo): bool
    {
        if ($actor->tieneRol(Rol::ADMINISTRADOR)) {
            return true;
        }

        return $actor->tieneRol(Rol::ADMIN_SUCURSAL)
            && $actor->id_sucursal !== null
            && $objetivo->id_sucursal === $actor->id_sucursal
            && $objetivo->tieneRol(...self::ROLES_ADMIN_SUCURSAL);
    }

    private function autorizar(Usuario $actor, Usuario $objetivo): void
    {
        abort_unless($this->puedeGestionar($actor, $objetivo), 403, 'No puedes gestionar a este usuario.');
    }

    /** Roles que el actor puede asignar al crear o editar. */
    private function rolesAsignables(Usuario $actor)
    {
        $consulta = Rol::query()->orderBy('id_rol');

        if (! $actor->tieneRol(Rol::ADMINISTRADOR)) {
            $consulta->whereIn('nombre_rol', self::ROLES_ADMIN_SUCURSAL);
        }

        return $consulta;
    }

    private function sucursalesAsignables(Usuario $actor)
    {
        $consulta = Sucursal::query()->where('estado', 'Activo')->orderBy('nombre_sucursal');

        if (! $actor->tieneRol(Rol::ADMINISTRADOR)) {
            $consulta->where('id_sucursal', $actor->id_sucursal);
        }

        return $consulta->get(['id_sucursal', 'nombre_sucursal']);
    }

    private function validar(Request $request, Usuario $actor, ?Usuario $objetivo = null): array
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'documento' => preg_replace('/[\s.]/', '', (string) $request->input('documento')),
            'telefono' => preg_replace('/\D/', '', (string) $request->input('telefono')),
        ]);

        $nombreRol = Rol::whereKey((int) $request->input('id_rol'))->value('nombre_rol');
        $idNatural = TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario');
        $ignorar = $objetivo?->id_usuario;

        $datos = $request->validate([
            'nombre_usuario' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($ignorar, 'id_usuario')],
            'telefono' => ['required', 'regex:/^[0-9]{7,15}$/'],
            'documento' => ['nullable', 'regex:/^[0-9]{5,12}(-[0-9])?$/', Rule::unique('usuarios', 'documento')->ignore($ignorar, 'id_usuario')],
            'id_tipo_usuario' => ['required', 'integer', 'exists:tipos_usuario,id_tipo_usuario'],
            'razon_social' => [
                'nullable', 'string', 'max:200',
                Rule::requiredIf(fn () => (int) $request->input('id_tipo_usuario') !== (int) $idNatural),
            ],
            'id_municipio' => ['required', 'integer', 'exists:municipios,id_municipio'],
            'direccion' => ['nullable', 'string', 'max:150'],
            // Solo los roles que este actor tiene permitido asignar.
            'id_rol' => ['required', 'integer', Rule::in($this->rolesAsignables($actor)->pluck('id_rol')->all())],
            // La sucursal es obligatoria para los roles que trabajan en una.
            'id_sucursal' => [
                Rule::requiredIf(fn () => in_array($nombreRol, Rol::CON_SUCURSAL, true)),
                'nullable', 'integer', 'exists:sucursales,id_sucursal',
            ],
        ], [
            'documento.regex' => 'Escribe solo números. Para un NIT puedes incluir el dígito de verificación (900123456-7).',
            'telefono.regex' => 'Escribe un número de teléfono válido (solo números).',
            'id_rol.in' => 'No tienes permiso para asignar ese rol.',
            'id_sucursal.required' => 'Elige la sucursal donde trabajará esta persona.',
        ]);

        $esNatural = (int) $datos['id_tipo_usuario'] === (int) $idNatural;

        $datos['razon_social'] = $esNatural ? null : $datos['razon_social'];
        $datos['documento'] = $datos['documento'] ?: null;

        // Clientes y Administradores generales no pertenecen a una sucursal.
        if (! in_array($nombreRol, Rol::CON_SUCURSAL, true)) {
            $datos['id_sucursal'] = null;
        }

        // El Administrador de Sucursal solo puede crear personal en su propia sucursal.
        if (! $actor->tieneRol(Rol::ADMINISTRADOR)) {
            $datos['id_sucursal'] = $actor->id_sucursal;
        }

        return $datos;
    }

    private function esUltimoAdministradorActivo(Usuario $usuario): bool
    {
        if (! $usuario->tieneRol(Rol::ADMINISTRADOR) || ! $usuario->estaActivo()) {
            return false;
        }

        return Usuario::query()
            ->where('id_rol', $usuario->id_rol)
            ->where('estado', Usuario::ACTIVO)
            ->count() <= 1;
    }

    /** Crea un enlace para que la persona escriba su contraseña y se lo envía por correo. */
    private function enviarInvitacion(Usuario $usuario): bool
    {
        try {
            $usuario->load('rol', 'sucursal');

            $token = Password::broker()->createToken($usuario);

            Mail::send(new InvitacionPersonal($usuario, $token));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Convierte un usuario en el arreglo que recibe la página Vue. */
    private function presentar(Usuario $u, Usuario $actor): array
    {
        return [
            'id_usuario' => $u->id_usuario,
            'nombre_usuario' => $u->nombre_usuario,
            'email' => $u->email,
            'telefono' => $u->telefono,
            'documento' => $u->documento,
            'razon_social' => $u->razon_social,
            'direccion' => $u->direccion,
            'id_tipo_usuario' => $u->id_tipo_usuario,
            'tipo_usuario' => $u->tipoUsuario?->nombre_tipo_usuario,
            'id_municipio' => $u->id_municipio,
            'municipio' => $u->municipio?->nombre_municipio,
            'id_rol' => $u->id_rol,
            'rol' => $u->rol?->nombre_rol,
            'id_sucursal' => $u->id_sucursal,
            'sucursal' => $u->sucursal?->nombre_sucursal,
            'estado' => $u->estado,
            'ultimo_acceso' => $u->ultimo_acceso?->format('d/m/Y H:i'),
            'es_propio' => $u->is($actor),
            'puede_editar' => $this->puedeGestionar($actor, $u),
        ];
    }
}