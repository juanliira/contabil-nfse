<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConviteUsuarioMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nomeUsuario,
        public string $nomeConta,
        public string $nomeQuemConvidou,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Você foi convidado para {$this->nomeConta}");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.convite-usuario',
            with: [
                'nomeUsuario' => $this->nomeUsuario,
                'nomeConta' => $this->nomeConta,
                'nomeQuemConvidou' => $this->nomeQuemConvidou,
                'link' => config('app.frontend_url').'/aceitar-convite#token='.rawurlencode($this->token),
                'validadeHoras' => (int) config('auth.convite_expiracao_horas', 72),
            ],
        );
    }
}
