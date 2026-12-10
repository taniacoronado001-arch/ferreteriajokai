<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoUsuario extends Model
{
    public const PERSONA_NATURAL = 'Persona Natural';

    protected $table = 'tipos_usuario';
    protected $primaryKey = 'id_tipo_usuario';

    protected $fillable = ['nombre_tipo_usuario'];
}