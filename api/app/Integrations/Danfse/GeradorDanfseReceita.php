<?php

declare(strict_types=1);

namespace App\Integrations\Danfse;

use App\Exceptions\Nota\DanfseIndisponivelException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DANFSe Service oficial da Receita (D17), rodando na rede interna do Docker.
 * O XML vai só para ele; o log guarda só o HTTP.
 */
final readonly class GeradorDanfseReceita implements GeradorDanfseInterface
{
    public function __construct(private string $url, private int $tempoLimite = 20) {}

    public function gerar(string $xmlNfse, SituacaoDanfseEnum $situacao = SituacaoDanfseEnum::VALIDA): string
    {
        try {
            $resposta = Http::withBody($xmlNfse, 'application/xml')
                ->accept('application/pdf')
                ->timeout($this->tempoLimite)
                ->post(rtrim($this->url, '/').'/api/danfse?'.http_build_query(['stc' => $situacao->value, 'canhoto' => 'false']));
        } catch (ConnectionException) {
            throw new DanfseIndisponivelException;
        }

        $pdf = $resposta->body();
        if (!$resposta->successful() || !str_starts_with($pdf, '%PDF')) {
            Log::warning('[DANFSe] gerador recusou o XML', ['http' => $resposta->status()]);

            throw new DanfseIndisponivelException;
        }

        return $pdf;
    }
}
