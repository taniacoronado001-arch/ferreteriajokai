<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    // Nombres exactos de los roles sembrados en la Parte 1.
    public const ADMINISTRADOR = 'Administrador';
    public const ADMIN_SUCURSAL = 'Administrador de Sucursal';
    public const VENDEDOR = 'Vendedor';
    public const EMPLEADO = 'Empleado';
    public const CLIENTE = 'Cliente';

    /** Roles que trabajan en la ferretería y pueden entrar al panel. */
    public const PERSONAL = [
        self::ADMINISTRADOR,
        self::ADMIN_SUCURSAL,
        self::VENDEDOR,
        self::EMPLEADO,
    ];

    /** Roles que siempre pertenecen a una sucursal. */
    public const CON_SUCURSAL = [
        self::ADMIN_SUCURSAL,
        self::VENDEDOR,
        self::EMPLEADO,
    ];

    protected $table = 'roles';
    protected $primaryKey = 'id_rol';

    protected $fillable = ['nombre_rol', 'descripcion_rol', 'estado'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'id_rol', 'id_rol');
    }
}