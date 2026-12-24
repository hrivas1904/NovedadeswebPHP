<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CumpleaniosMail extends Mailable
{
    public function __construct(public string $nombre) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "¡Feliz cumpleaños, {$this->nombre}!");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cumpleanios');
    }
}
