<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    protected $table = 'municipios';
    protected $primaryKey = 'id_municipio';

    protected $fillable = ['codigo_divipola', 'nombre_municipio', 'id_departamento'];
}