<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartamentosSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        // Solo trabajamos en Casanare (código DIVIPOLA 85)
        DB::table('departamentos')->updateOrInsert(
            ['codigo_divipola' => '85'],
            [
                'nombre_departamento' => 'Casanare',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );
    }
}