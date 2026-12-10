<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrito extends Model
{
    protected $table = 'carritos';
    protected $primaryKey = 'id_carrito';

    protected $fillable = ['id_usuario', 'estado'];

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCarrito::class, 'id_carrito', 'id_carrito');
    }

    /** El carrito abierto de la persona; si no tiene, se crea uno vacío. */
    public static function activoDe(Usuario $usuario): self
    {
        return self::firstOrCreate(['id_usuario' => $usuario->id_usuario, 'estado' => 'activo']);
    }
}