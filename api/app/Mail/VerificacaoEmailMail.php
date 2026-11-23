<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\Auth\TipoEmailVerificacaoEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificacaoEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nomeUsuario,
        public string $token,
        public TipoEmailVerificacaoEnum $tipo,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->tipo === TipoEmailVerificacaoEnum::BOAS_VINDAS
                ? 'Bem-vindo! Confirme seu e-mail'
                : 'Confirme seu e-mail',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.verificacao-email',
            with: [
                'nomeUsuario' => $this->nomeUsuario,
                'boasVindas' => $this->tipo === TipoEmailVerificacaoEnum::BOAS_VINDAS,
                'link' => config('app.frontend_url').'/verificar-email?token='.$this->token,
            ],
        );
    }
}
