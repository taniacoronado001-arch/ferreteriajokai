<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuariosInicialesSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        $idYopal = DB::table('municipios')->where('codigo_divipola', '85001')->value('id_municipio');
        $idNatural = DB::table('tipos_usuario')->where('nombre_tipo_usuario', 'Persona Natural')->value('id_tipo_usuario');
        $idSucursal = DB::table('sucursales')->where('nombre_sucursal', 'Sucursal Principal Yopal')->value('id_sucursal');

        $rol = fn (string $nombre) => DB::table('roles')->where('nombre_rol', $nombre)->value('id_rol');

        $usuarios = [
            ['nombre_usuario' => 'Administrador Jokai', 'email' => 'admin@jokai.test', 'rol' => 'Administrador', 'sucursal' => null],
            ['nombre_usuario' => 'Vendedor de Prueba', 'email' => 'vendedor@jokai.test', 'rol' => 'Vendedor', 'sucursal' => $idSucursal],
            ['nombre_usuario' => 'Cliente de Prueba', 'email' => 'cliente@jokai.test', 'rol' => 'Cliente', 'sucursal' => null],
        ];

        foreach ($usuarios as $u) {
            DB::table('usuarios')->updateOrInsert(
                ['email' => $u['email']],
                [
                    'nombre_usuario' => $u['nombre_usuario'],
                    'telefono' => '3000000000',
                    'id_municipio' => $idYopal,
                    'password' => Hash::make('Cambiar123*'),
                    'id_rol' => $rol($u['rol']),
                    'id_tipo_usuario' => $idNatural,
                    'id_sucursal' => $u['sucursal'],
                    'estado' => 'Activo',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]
            );
        }

        // El administrador de la sucursal es el vendedor de prueba (solo para practicar)
        DB::table('sucursales')
            ->where('id_sucursal', $idSucursal)
            ->update(['id_usuario_administrador' => DB::table('usuarios')->where('email', 'vendedor@jokai.test')->value('id_usuario')]);
    }
}