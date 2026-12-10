<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitacionPersonal extends Mailable
{
    public function __construct(public Usuario $usuario, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [new Address($this->usuario->email, $this->usuario->nombre_usuario)],
            subject: 'Tu cuenta de Ferretería Jokai está lista',
        );
    }

    public function content(): Content
    {
        $minutos = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return new Content(
            view: 'emails.invitacion',
            with: [
                'url' => route('password.reset', [
                    'token' => $this->token,
                    'email' => $this->usuario->email,
                ]),
                'rol' => $this->usuario->rol?->nombre_rol,
                'sucursal' => $this->usuario->sucursal?->nombre_sucursal,
                'minutos' => $minutos,
            ],
        );
    }
}