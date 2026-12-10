<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BienvenidaCliente extends Mailable
{
    // Las propiedades públicas quedan disponibles en la plantilla.
    public function __construct(public Usuario $usuario)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [new Address($this->usuario->email, $this->usuario->nombre_usuario)],
            subject: 'Bienvenido a Ferretería Jokai',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bienvenida',
            with: ['urlInicio' => url('/')],
        );
    }
}