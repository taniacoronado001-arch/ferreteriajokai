<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MunicipiosCasanareSeeder extends Seeder
{
    public function run(): void
    {
        $idDepartamento = DB::table('departamentos')
            ->where('codigo_divipola', '85')
            ->value('id_departamento');

        $municipios = [
            ['codigo_divipola' => '85001', 'nombre_municipio' => 'Yopal'],
            ['codigo_divipola' => '85010', 'nombre_municipio' => 'Aguazul'],
            ['codigo_divipola' => '85015', 'nombre_municipio' => 'Chámeza'],
            ['codigo_divipola' => '85125', 'nombre_municipio' => 'Hato Corozal'],
            ['codigo_divipola' => '85136', 'nombre_municipio' => 'La Salina'],
            ['codigo_divipola' => '85139', 'nombre_municipio' => 'Maní'],
            ['codigo_divipola' => '85162', 'nombre_municipio' => 'Monterrey'],
            ['codigo_divipola' => '85225', 'nombre_municipio' => 'Nunchía'],
            ['codigo_divipola' => '85230', 'nombre_municipio' => 'Orocué'],
            ['codigo_divipola' => '85250', 'nombre_municipio' => 'Paz de Ariporo'],
            ['codigo_divipola' => '85263', 'nombre_municipio' => 'Pore'],
            ['codigo_divipola' => '85279', 'nombre_municipio' => 'Recetor'],
            ['codigo_divipola' => '85300', 'nombre_municipio' => 'Sabanalarga'],
            ['codigo_divipola' => '85315', 'nombre_municipio' => 'Sácama'],
            ['codigo_divipola' => '85325', 'nombre_municipio' => 'San Luis de Palenque'],
            ['codigo_divipola' => '85400', 'nombre_municipio' => 'Támara'],
            ['codigo_divipola' => '85410', 'nombre_municipio' => 'Tauramena'],
            ['codigo_divipola' => '85430', 'nombre_municipio' => 'Trinidad'],
            ['codigo_divipola' => '85440', 'nombre_municipio' => 'Villanueva'],
        ];

        $ahora = now();

        foreach ($municipios as $municipio) {
            DB::table('municipios')->updateOrInsert(
                ['codigo_divipola' => $municipio['codigo_divipola']],
                [
                    'nombre_municipio' => $municipio['nombre_municipio'],
                    'id_departamento' => $idDepartamento,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]
            );
        }
    }
}