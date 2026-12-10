<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga los datos iniciales en el orden correcto:
     * primero las tablas de las que dependen las demás.
     */
    public function run(): void
    {
        $this->call([
            DepartamentosSeeder::class,
            MunicipiosCasanareSeeder::class,
            CatalogosInicialesSeeder::class,
            TiendaSucursalesSeeder::class,
            UsuariosInicialesSeeder::class,
            ProductosDemoSeeder::class,
            SeguridadInicialSeeder::class,
        ]);
    }
}