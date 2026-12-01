<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NotificacionEmail extends Mailable
{
    public function __construct(
        private array $parametros
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->parametros['asunto']
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notificacion',
            with: [
                'modulo'      => $this->parametros['modulo'],
                'titulo'      => $this->parametros['titulo'],
                'mensaje'     => $this->parametros['mensaje'],
                'datos'       => $this->parametros['datos'] ?? [],
                'url'         => $this->parametros['url'] ?? null,
                'textoBoton'  => $this->parametros['texto_boton']
                    ?? 'Acceder al sistema',
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
