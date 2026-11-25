<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Models\NotaFiscal;
use App\Services\Nfse\Dps\DadosDps;
use App\Services\Nfse\Dps\EnderecoDps;
use App\Services\Nfse\Dps\ObraDps;
use App\Services\Nfse\Dps\SubstituicaoDps;
use App\Services\Nfse\Dps\TomadorDps;
use Carbon\CarbonImmutable;

/**
 * Dados da DPS a partir das cópias guardadas na nota (RN9): editar a empresa
 * ou a atividade depois do pedido não muda o que vai para a Sefin.
 */
final class MontagemDpsDaNota
{
    public function dados(NotaFiscal $nota): DadosDps
    {
        $fiscal = $nota->dados_fiscais;
        // dhEmi não pode passar da hora de processamento da Sefin (E0008).
        $emitidaEm = CarbonImmutable::now((string) config('app.timezone'))->subSeconds((int) config('nfse.folga_dh_emissao_segundos', 60));

        return new DadosDps(
            ambiente: $nota->ambiente,
            emitidaEm: $emitidaEm,
            competencia: $nota->competencia->toDateString(),
            serie: $nota->serie_dps,
            numero: $nota->numero_dps,
            municipioEmissor: (string) $fiscal['municipio_emissor'],
            cnpjPrestador: (string) $fiscal['cnpj_prestador'],
            inscricaoMunicipal: match ($nota->correcao_im_dps) {
                'E0120' => null,
                'E0116' => $fiscal['inscricao_municipal_cadastrada'] ?? null,
                default => $fiscal['inscricao_municipal'] ?? null,
            },
            municipioPrestacao: (string) $fiscal['municipio_prestacao'],
            codigoTributacaoNacional: (string) $fiscal['codigo_tributacao_nacional'],
            codigoNbs: $fiscal['codigo_nbs'] ?? null,
            descricao: $nota->descricao,
            valorServico: (string) $nota->valor_servico,
            issRetido: $nota->iss_retido,
            percentualTributosSimples: (string) $fiscal['percentual_tributos_dps'],
            tomador: $this->tomador($nota->tomador_snapshot),
            obra: $this->obra($fiscal['obra'] ?? null),
            substituicao: isset($fiscal['substituicao']['chave'])
                ? new SubstituicaoDps((string) $fiscal['substituicao']['chave'], (string) $fiscal['substituicao']['codigo'], (string) $fiscal['substituicao']['motivo'])
                : null,
        );
    }

    /** @param  ?array<string, mixed>  $t */
    private function tomador(?array $t): ?TomadorDps
    {
        if ($t === null) {
            return null;
        }

        return new TomadorDps((string) $t['documento'], (string) $t['nome'], $t['email'] ?? null, $this->endereco($t['endereco'] ?? null));
    }

    /** @param  ?array<string, mixed>  $o */
    private function obra(?array $o): ?ObraDps
    {
        return $o === null ? null : new ObraDps($o['cno'] ?? null, $this->endereco($o['endereco'] ?? null));
    }

    /** @param  ?array<string, mixed>  $e */
    private function endereco(?array $e): ?EnderecoDps
    {
        if ($e === null || blank($e['cep'] ?? null)) {
            return null;
        }

        return new EnderecoDps(
            (string) $e['municipio_ibge'],
            (string) $e['cep'],
            (string) $e['logradouro'],
            (string) (($e['numero'] ?? '') ?: 'S/N'),
            (string) $e['bairro'],
            $e['complemento'] ?? null,
        );
    }
}
