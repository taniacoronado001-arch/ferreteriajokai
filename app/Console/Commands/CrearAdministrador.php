<?php

namespace App\Console\Commands;

use App\Models\Municipio;
use App\Models\Rol;
use App\Models\TipoUsuario;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CrearAdministrador extends Command
{
    protected $signature = 'jokai:crear-administrador';

    protected $description = 'Crea el primer Administrador real del sitio (úsalo en el servidor de producción)';

    public function handle(): int
    {
        $nombre = $this->ask('Nombre completo');
        $correo = strtolower(trim((string) $this->ask('Correo electrónico')));
        $telefono = preg_replace('/\D/', '', (string) $this->ask('Teléfono celular'));
        $clave = (string) $this->secret('Contraseña (mínimo 8 caracteres, con letras y números)');
        $confirmacion = (string) $this->secret('Repite la contraseña');

        $validador = Validator::make(
            [
                'nombre' => $nombre,
                'correo' => $correo,
                'telefono' => $telefono,
                'password' => $clave,
                'password_confirmation' => $confirmacion,
            ],
            [
                'nombre' => ['required', 'string', 'min:3', 'max:150'],
                'correo' => ['required', 'email', 'max:150', 'unique:usuarios,email'],
                'telefono' => ['required', 'regex:/^[0-9]{7,15}$/'],
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ]
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $municipio = Municipio::where('codigo_divipola', '85001')->first(); // Yopal

        Usuario::create([
            'nombre_usuario' => $nombre,
            'email' => $correo,
            'telefono' => $telefono,
            'password' => $clave,
            'id_municipio' => $municipio?->id_municipio ?? Municipio::query()->value('id_municipio'),
            'id_rol' => Rol::where('nombre_rol', Rol::ADMINISTRADOR)->value('id_rol'),
            'id_tipo_usuario' => TipoUsuario::where('nombre_tipo_usuario', TipoUsuario::PERSONA_NATURAL)->value('id_tipo_usuario'),
            'estado' => Usuario::ACTIVO,
        ]);

        $this->info("Administrador creado. Ya puede iniciar sesión con {$correo}.");

        return self::SUCCESS;
    }
}