<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Throwable;

class Auditoria extends Model
{
    protected $table = 'auditorias';
    protected $primaryKey = 'id_auditoria';

    // La tabla solo tiene fecha_hora (la llena MySQL); no usa created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'id_usuario', 'accion', 'modulo', 'descripcion', 'ip_usuario', 'fecha_hora',
    ];

    protected function casts(): array
    {
        return ['fecha_hora' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Deja constancia de una acción importante.
     * Si falla el registro NO se interrumpe la acción del usuario: solo se reporta.
     */
    public static function registrar(
        string $accion,
        string $modulo,
        ?string $descripcion = null,
        ?int $idUsuario = null,
    ): void {
        try {
            static::create([
                'id_usuario' => $idUsuario ?? Auth::id(),
                'accion' => $accion,
                'modulo' => $modulo,
                'descripcion' => $descripcion,
                'ip_usuario' => request()?->ip(),
                'fecha_hora' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}