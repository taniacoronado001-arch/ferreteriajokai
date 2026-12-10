<?php

namespace Database\Seeders;

use App\Models\Municipio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\TipoUsuario;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class SeguridadInicialSeeder extends Seeder
{
    /**
     * Crea una cuenta de práctica por cada rol, SOLO en el entorno local.
     * En el servidor real no se ejecuta: allí se usa php artisan jokai:crear-administrador
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Entorno no local: no se crean usuarios de prueba.');

            return;
        }

        $idYopal = Municipio::where('codigo_divipola', '85001')->value('id_municipio');
        $idNatural = TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario');
        $sucursal = Sucursal::where('nombre_sucursal', 'Sucursal Principal Yopal')->first();
        $idRol = fn (string $nombre) => Rol::where('nombre_rol', $nombre)->value('id_rol');

        $cuentas = [
            ['admin@jokai.test', 'Administrador Jokai', Rol::ADMINISTRADOR, null],
            ['adminsucursal@jokai.test', 'Administrador Sucursal Yopal', Rol::ADMIN_SUCURSAL, $sucursal?->id_sucursal],
            ['vendedor@jokai.test', 'Vendedor de Prueba', Rol::VENDEDOR, $sucursal?->id_sucursal],
            ['empleado@jokai.test', 'Empleado de Prueba', Rol::EMPLEADO, $sucursal?->id_sucursal],
            ['cliente@jokai.test', 'Cliente de Prueba', Rol::CLIENTE, null],
        ];

        foreach ($cuentas as [$correo, $nombre, $rol, $idSucursal]) {
            Usuario::updateOrCreate(
                ['email' => $correo],
                [
                    'nombre_usuario' => $nombre,
                    'telefono' => '3000000000',
                    'password' => 'Cambiar123*',   // el modelo la cifra solo (cast 'hashed')
                    'id_municipio' => $idYopal,
                    'id_rol' => $idRol($rol),
                    'id_tipo_usuario' => $idNatural,
                    'id_sucursal' => $idSucursal,
                    'estado' => Usuario::ACTIVO,
                ]
            );
        }

        // El administrador de la sucursal pasa a ser el usuario con ese rol.
        if ($sucursal) {
            $sucursal->update([
                'id_usuario_administrador' => Usuario::where('email', 'adminsucursal@jokai.test')->value('id_usuario'),
            ]);
        }
    }
}