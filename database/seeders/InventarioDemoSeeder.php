<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stock de ejemplo SOLO para probar en tu computador.
 * Crea inventario (si no existe) para cada producto activo en cada sucursal activa.
 * No toca el inventario que ya exista. Nunca lo ejecutes en producción.
 */
class InventarioDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('InventarioDemoSeeder solo se ejecuta en el entorno local.');

            return;
        }

        $productos = DB::table('productos')->where('estado', 'Activo')->pluck('id_producto');
        $sucursales = DB::table('sucursales')->where('estado', 'Activo')->pluck('id_sucursal');
        $creados = 0;

        foreach ($sucursales as $idSucursal) {
            foreach ($productos as $idProducto) {
                $existe = DB::table('inventarios')
                    ->where('id_producto', $idProducto)
                    ->where('id_sucursal', $idSucursal)
                    ->exists();

                if ($existe) {
                    continue;
                }

                DB::table('inventarios')->insert([
                    'id_producto' => $idProducto,
                    'id_sucursal' => $idSucursal,
                    'stock' => random_int(8, 80),
                    'stock_minimo' => 10,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $creados++;
            }
        }

        $this->command?->info("Registros de inventario creados: {$creados}");
    }
}