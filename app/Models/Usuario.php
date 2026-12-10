<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    public const ACTIVO = 'Activo';
    public const INACTIVO = 'Inactivo';

    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';

    // IMPORTANTE: nunca uses Usuario::create($request->all()).
    // Siempre se pasa un arreglo con los campos que decide el controlador.
    protected $fillable = [
        'nombre_usuario', 'email', 'password', 'telefono', 'documento',
        'razon_social', 'direccion', 'id_municipio', 'id_rol', 'id_tipo_usuario',
        'id_sucursal', 'estado', 'ultimo_acceso', 'fecha_aceptacion_datos',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acceso' => 'datetime',
            'fecha_aceptacion_datos' => 'datetime',
            // 'hashed' cifra la contraseña automáticamente al asignarla.
            'password' => 'hashed',
        ];
    }

    // ----------------------------------------------------------------- relaciones

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function tipoUsuario(): BelongsTo
    {
        return $this->belongsTo(TipoUsuario::class, 'id_tipo_usuario', 'id_tipo_usuario');
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'id_municipio', 'id_municipio');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    // ------------------------------------------------------------------- ayudas

    public function estaActivo(): bool
    {
        return $this->estado === self::ACTIVO;
    }

    /** ¿Tiene alguno de estos roles? Ejemplo: $u->tieneRol(Rol::VENDEDOR, Rol::EMPLEADO) */
    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol?->nombre_rol, $roles, true);
    }

    public function esPersonal(): bool
    {
        return $this->tieneRol(...Rol::PERSONAL);
    }

    public function esCliente(): bool
    {
        return $this->tieneRol(Rol::CLIENTE);
    }
}