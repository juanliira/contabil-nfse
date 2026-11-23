<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RedefinirSenhaMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nomeUsuario,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Redefinição de senha');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.redefinir-senha',
            with: [
                'nomeUsuario' => $this->nomeUsuario,
                'link' => config('app.frontend_url').'/redefinir-senha?token='.$this->token,
            ],
        );
    }
}
