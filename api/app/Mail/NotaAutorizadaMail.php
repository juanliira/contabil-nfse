<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\NotaFiscal;
use App\Services\Midia\MidiaService;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * PDF e XML da nota ao tomador (M4). Enviado de dentro do EnviarNotaPorEmailJob,
 * nunca enfileirado: assim o conteúdo fiscal não vai para a tabela da fila.
 */
class NotaAutorizadaMail extends Mailable
{
    public function __construct(
        public readonly NotaFiscal $nota,
        public readonly string $prestador,
        public readonly string $nomeBase,
    ) {}

    public function envelope(): Envelope
    {
        $numero = $this->nota->numero_nfse ? "nº {$this->nota->numero_nfse} " : '';

        return new Envelope(subject: "NFS-e {$numero}de {$this->prestador}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.nota-autorizada', with: [
            'prestador' => $this->prestador,
            'numero' => $this->nota->numero_nfse,
            'competencia' => $this->nota->competencia->format('m/Y'),
            'valor' => 'R$ '.number_format((float) $this->nota->valor_servico, 2, ',', '.'),
            'chave' => $this->nota->chave_acesso,
            'homologacao' => $this->nota->ambiente->value === 'producao_restrita',
        ]);
    }

    public function attachments(): array
    {
        $anexos = [];
        if ($this->nota->pdf_caminho !== null) {
            $anexos[] = Attachment::fromStorageDisk(MidiaService::disco(), $this->nota->pdf_caminho)->as("{$this->nomeBase}.pdf")->withMime('application/pdf');
        }
        if ($this->nota->xml_caminho !== null) {
            $anexos[] = Attachment::fromStorageDisk(MidiaService::disco(), $this->nota->xml_caminho)->as("{$this->nomeBase}.xml")->withMime('application/xml');
        }

        return $anexos;
    }
}
