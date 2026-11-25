<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;

/**
 * Emissor de mentira para testes e para o ambiente local sem certificado.
 * O cenário escolhe a resposta; as DPS recebidas ficam em `$enviadas`.
 */
final class EmissorNfseFalso implements EmissorNfseInterface
{
    /** @var list<string> */
    public array $enviadas = [];

    /** @var array<string, string> Id da DPS => chave das que "geraram" nota */
    private array $geradas = [];

    /** No cenário incerta: a Sefin gerou a nota antes de a resposta se perder? */
    public bool $incertaGeraNota = true;

    /** Resposta do convênio: 1 adere ao Emissor Nacional, 0 não adere. */
    public int $aderenteEmissorNacional = 1;

    public function __construct(public SituacaoEmissaoEnum $cenario = SituacaoEmissaoEnum::AUTORIZADA) {}

    public function emitir(string $dpsAssinada, string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao
    {
        $this->enviadas[] = $dpsAssinada;

        return match ($this->cenario) {
            SituacaoEmissaoEnum::AUTORIZADA => $this->gerar($idDps),
            SituacaoEmissaoEnum::REJEITADA => new ResultadoEmissao(SituacaoEmissaoEnum::REJEITADA, $idDps, erros: [
                new ErroSefin('E0166', 'Regime de apuração do Simples Nacional não informado.'),
            ]),
            SituacaoEmissaoEnum::DUPLICADA => new ResultadoEmissao(SituacaoEmissaoEnum::DUPLICADA, $idDps, erros: [
                new ErroSefin('E0014', 'Já existe NFS-e gerada para esta série e número de DPS.'),
            ]),
            // Simula o pior caso: a Sefin gerou a nota, mas a resposta se perdeu.
            SituacaoEmissaoEnum::INCERTA => $this->perderResposta($idDps),
        };
    }

    public function consultarDps(string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ConsultaDps
    {
        return isset($this->geradas[$idDps])
            ? new ConsultaDps(SituacaoConsultaDpsEnum::GEROU_NFSE, $this->geradas[$idDps])
            : new ConsultaDps(SituacaoConsultaDpsEnum::NAO_ENCONTRADA);
    }

    public function consultarNfse(string $chaveAcesso, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao
    {
        $idDps = array_search($chaveAcesso, $this->geradas, true);

        return $idDps === false
            ? ResultadoEmissao::incerta('', 'Nota não encontrada no emissor falso.')
            : new ResultadoEmissao(SituacaoEmissaoEnum::AUTORIZADA, $idDps, $chaveAcesso, $this->xmlNfse($chaveAcesso));
    }

    public function consultarConvenio(string $municipioIbge, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ?array
    {
        return ['parametrosConvenio' => ['aderenteAmbienteNacional' => 1, 'aderenteEmissorNacional' => $this->aderenteEmissorNacional]];
    }

    private function gerar(string $idDps): ResultadoEmissao
    {
        $chave = $this->geradas[$idDps] ??= str_pad((string) (count($this->geradas) + 1), 50, '0', STR_PAD_LEFT);

        return new ResultadoEmissao(SituacaoEmissaoEnum::AUTORIZADA, $idDps, $chave, $this->xmlNfse($chave));
    }

    private function perderResposta(string $idDps): ResultadoEmissao
    {
        if ($this->incertaGeraNota) {
            $this->gerar($idDps);
        }

        return ResultadoEmissao::incerta($idDps, 'Tempo esgotado (emissor falso).');
    }

    private function xmlNfse(string $chave): string
    {
        $numero = (string) (int) substr($chave, -6);

        return '<?xml version="1.0" encoding="UTF-8"?><NFSe xmlns="http://www.sped.fazenda.gov.br/nfse" versao="1.01"><infNFSe Id="NFS'.$chave.'">'
            .'<nNFSe>'.$numero.'</nNFSe></infNFSe></NFSe>';
    }
}
