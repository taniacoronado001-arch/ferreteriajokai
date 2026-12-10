<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ProbarCorreo extends Command
{
    // Uso: php artisan correo:probar   o   php artisan correo:probar alguien@correo.com
    protected $signature = 'correo:probar {destino? : Correo que recibirá la prueba}';

    protected $description = 'Envía un correo de prueba de Ferretería Jokai';

    public function handle(): int
    {
        // Si no se indica destino, se envía a la cuenta remitente (MAIL_FROM_ADDRESS).
        $destino = $this->argument('destino') ?: config('mail.from.address');

        try {
            Mail::raw(
                'Esta es una prueba del sitio web de Ferretería Jokai.',
                function ($mensaje) use ($destino) {
                    $mensaje->to($destino)->subject('Prueba de correo - Ferretería Jokai');
                }
            );

            $this->info("Correo enviado correctamente a {$destino}.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('No se pudo enviar el correo.');
            $this->line($e->getMessage());

            return self::FAILURE;
        }
    }
}