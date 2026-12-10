<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Municipio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Tienda;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Administración de sucursales. Solo el rol Administrador. */
class SucursalController extends Controller
{
    public function index(): Response
    {
        $sucursales = Sucursal::query()
            ->with(['municipio:id_municipio,nombre_municipio', 'administrador:id_usuario,nombre_usuario'])
            ->withCount('personal')
            ->orderBy('nombre_sucursal')
            ->get()
            ->map(fn (Sucursal $s) => [
                'id_sucursal' => $s->id_sucursal,
                'nombre_sucursal' => $s->nombre_sucursal,
                'id_municipio' => $s->id_municipio,
                'municipio' => $s->municipio?->nombre_municipio,
                'direccion_sucursal' => $s->direccion_sucursal,
                'telefono_sucursal' => $s->telefono_sucursal,
                'whatsapp_sucursal' => $s->whatsapp_sucursal,
                'horario_atencion' => $s->horario_atencion,
                'id_usuario_administrador' => $s->id_usuario_administrador,
                'administrador' => $s->administrador?->nombre_usuario,
                'personal' => $s->personal_count,
                'estado' => $s->estado,
            ]);

        return Inertia::render('Admin/Sucursales', [
            'sucursales' => $sucursales,
            'municipios' => Municipio::orderBy('nombre_municipio')->get(['id_municipio', 'nombre_municipio']),
            // Solo pueden administrar una sucursal las cuentas activas con ese rol.
            'administradores' => Usuario::query()
                ->whereHas('rol', fn ($q) => $q->where('nombre_rol', Rol::ADMIN_SUCURSAL))
                ->where('estado', Usuario::ACTIVO)
                ->orderBy('nombre_usuario')
                ->get(['id_usuario', 'nombre_usuario']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas());

        $sucursal = DB::transaction(function () use ($datos) {
            $sucursal = Sucursal::create($datos + ['id_tienda' => $this->idTienda()]);
            $this->vincularAdministrador($sucursal);

            return $sucursal;
        });

        $this->despuesDeGuardar('crear', "Sucursal creada: {$sucursal->nombre_sucursal}");

        return back()->with('success', 'Sucursal creada correctamente.');
    }

    public function update(Request $request, Sucursal $sucursal): RedirectResponse
    {
        $datos = $request->validate($this->reglas($sucursal));

        DB::transaction(function () use ($sucursal, $datos) {
            $sucursal->update($datos);
            $this->vincularAdministrador($sucursal);
        });

        $this->despuesDeGuardar('actualizar', "Sucursal actualizada: {$sucursal->nombre_sucursal} ({$sucursal->estado})");

        return back()->with('success', 'Sucursal actualizada correctamente.');
    }

    // ----------------------------------------------------------------- privados

    private function reglas(?Sucursal $sucursal = null): array
    {
        $idRolAdminSucursal = Rol::where('nombre_rol', Rol::ADMIN_SUCURSAL)->value('id_rol');

        return [
            'nombre_sucursal' => [
                'required', 'string', 'max:150',
                Rule::unique('sucursales', 'nombre_sucursal')
                    ->where('id_tienda', $this->idTienda())
                    ->ignore($sucursal?->id_sucursal, 'id_sucursal'),
            ],
            'id_municipio' => ['required', 'integer', 'exists:municipios,id_municipio'],
            'direccion_sucursal' => ['required', 'string', 'max:150'],
            'telefono_sucursal' => ['required', 'regex:/^[0-9]{7,15}$/'],
            // Formato de wa.me: indicativo del país + número, sin «+» ni espacios (573001234567).
            'whatsapp_sucursal' => ['nullable', 'regex:/^57[0-9]{10}$/'],
            'horario_atencion' => ['nullable', 'string', 'max:255'],
            'id_usuario_administrador' => [
                'nullable', 'integer',
                Rule::exists('usuarios', 'id_usuario')
                    ->where('id_rol', $idRolAdminSucursal)
                    ->where('estado', Usuario::ACTIVO),
            ],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    /** Una sola tienda (Jokai): todas las sucursales cuelgan de ella. */
    private function idTienda(): int
    {
        return (int) Tienda::query()->orderBy('id_tienda')->value('id_tienda');
    }

    /** El administrador elegido queda asignado a esa sucursal (su panel se limita a ella). */
    private function vincularAdministrador(Sucursal $sucursal): void
    {
        if ($sucursal->id_usuario_administrador) {
            Usuario::whereKey($sucursal->id_usuario_administrador)
                ->update(['id_sucursal' => $sucursal->id_sucursal]);
        }
    }

    private function despuesDeGuardar(string $accion, string $descripcion): void
    {
        Cache::forget('contacto_principal'); // el botón de WhatsApp debe ver el cambio
        Auditoria::registrar($accion, 'Sucursales', $descripcion);
    }
}