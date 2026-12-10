<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TiendaSucursalesSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        // IMPORTANTE: reemplaza el NIT y los datos de contacto por los reales
        DB::table('tiendas')->updateOrInsert(
            ['nit' => '900000000-0'],
            [
                'nombre_tienda' => 'Ferretería Jokai',
                'correo_tienda' => 'contacto@ferreteriajokai.test',
                'telefono_tienda' => '3000000000',
                'descripcion_tienda' => 'Todo para su obra, hogar e industria en el Casanare.',
                'estado' => 'Activo',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );

        $idTienda = DB::table('tiendas')->where('nit', '900000000-0')->value('id_tienda');
        $idYopal = DB::table('municipios')->where('codigo_divipola', '85001')->value('id_municipio');

        // Sucursal de ejemplo en Yopal. Agrega aquí las demás sucursales de Jokai.
        DB::table('sucursales')->updateOrInsert(
            ['id_tienda' => $idTienda, 'nombre_sucursal' => 'Sucursal Principal Yopal'],
            [
                'id_municipio' => $idYopal,
                'direccion_sucursal' => 'Calle 00 # 00-00',
                'telefono_sucursal' => '3000000000',
                'whatsapp_sucursal' => '573000000000',
                'horario_atencion' => 'Lunes a sábado, 7:30 a.m. a 6:00 p.m.',
                'estado' => 'Activo',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );
    }
}