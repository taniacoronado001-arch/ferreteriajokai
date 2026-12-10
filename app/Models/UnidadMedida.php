<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadMedida extends Model
{
    protected $table = 'unidades_medida';
    protected $primaryKey = 'id_unidad_medida';

    protected $fillable = ['nombre_unidad', 'abreviatura', 'permite_decimales'];

    protected function casts(): array
    {
        return ['permite_decimales' => 'boolean'];
    }
}