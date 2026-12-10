<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RestablecerContrasena extends Mailable
{
    // $usuario es el objeto que Laravel nos entrega al pedir el enlace (un Usuario).
    public function __construct(public object $usuario, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [new Address($this->usuario->getEmailForPasswordReset(), $this->usuario->nombre_usuario)],
            subject: 'Restablece tu contraseña de Ferretería Jokai',
        );
    }

    public function content(): Content
    {
        $minutos = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return new Content(
            view: 'emails.restablecer',
            with: [
                'url' => route('password.reset', [
                    'token' => $this->token,
                    'email' => $this->usuario->getEmailForPasswordReset(),
                ]),
                'minutos' => $minutos,
            ],
        );
    }
}