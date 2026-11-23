<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso de vencimento do certificado A1. Leva só nome da empresa e data, nada do certificado. */
class CertificadoVencendoMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $empresa,
        public string $venceEm,
        public int $dias,
    ) {}

    public function envelope(): Envelope
    {
        $quando = $this->dias === 0 ? 'vence hoje' : "vence em {$this->dias} dias";

        return new Envelope(subject: "Certificado digital de {$this->empresa} {$quando}");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.certificado-vencendo',
            with: [
                'empresa' => $this->empresa,
                'venceEm' => $this->venceEm,
                'dias' => $this->dias,
                'link' => config('app.frontend_url').'/empresas',
            ],
        );
    }
}
