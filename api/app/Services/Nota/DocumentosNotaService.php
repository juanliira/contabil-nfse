<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Exceptions\Nota\DanfseIndisponivelException;
use App\Integrations\Danfse\GeradorDanfseInterface;
use App\Integrations\Danfse\SituacaoDanfseEnum;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Midia\MidiaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** XML e PDF da nota no bucket privado (RN10). O PDF sai do XML pelo gerador oficial (D17). */
final readonly class DocumentosNotaService
{
    public function __construct(
        private GeradorDanfseInterface $gerador,
        private NotaFiscalRepositoryInterface $notas,
    ) {}

    public function xml(NotaFiscal $nota): ?string
    {
        if ($nota->xml_caminho === null) {
            return null;
        }

        $xml = Storage::disk(MidiaService::disco())->get($nota->xml_caminho);
        if ($xml === null && $nota->chave_acesso !== null) {
            DB::transaction(function () use ($nota): void {
                $travada = $this->notas->travar($nota->id);
                if ($travada?->xml_caminho === $nota->xml_caminho) {
                    $this->notas->atualizar($travada, ['xml_caminho' => null, 'recuperar_xml_em' => now()]);
                }
            });
        }

        return $xml;
    }

    /** PDF guardado; se ainda não existe (gerador fora do ar na autorização), gera agora. */
    public function pdf(NotaFiscal $nota): ?string
    {
        if ($nota->pdf_caminho !== null && ($pdf = Storage::disk(MidiaService::disco())->get($nota->pdf_caminho)) !== null) {
            return $pdf;
        }

        return $this->gerarPdf($nota);
    }

    /**
     * Gera (ou gera de novo, com a tarja de cancelada ou substituída) e guarda o PDF.
     *
     * @throws DanfseIndisponivelException
     */
    public function gerarPdf(NotaFiscal $nota): ?string
    {
        $xml = $this->xml($nota);
        if ($xml === null) {
            return null;
        }

        $pdf = $this->gerador->gerar($xml, match ($nota->status) {
            StatusNotaEnum::CANCELADA => SituacaoDanfseEnum::CANCELADA,
            StatusNotaEnum::SUBSTITUIDA => SituacaoDanfseEnum::SUBSTITUIDA,
            default => SituacaoDanfseEnum::VALIDA,
        });

        $caminho = "contas/{$nota->conta_id}/empresas/{$nota->empresa_id}/notas/{$nota->id}/danfse-{$nota->chave_acesso}-{$nota->status->value}.pdf";
        if (!Storage::disk(MidiaService::disco())->put($caminho, $pdf)) {
            throw new DanfseIndisponivelException;
        }

        return DB::transaction(function () use ($nota, $caminho, $pdf): ?string {
            $travada = $this->notas->travar($nota->id);
            if ($travada === null || $travada->status !== $nota->status) {
                return null;
            }

            $this->notas->atualizar($travada, ['pdf_caminho' => $caminho]);

            return $pdf;
        });
    }

    public function nomeArquivo(NotaFiscal $nota, string $extensao): string
    {
        return 'nfse-'.($nota->numero_nfse ?? $nota->chave_acesso ?? $nota->id).'.'.$extensao;
    }
}
