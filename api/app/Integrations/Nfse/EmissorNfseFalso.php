<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;
use App\Services\Nfse\ChaveAcessoNfse;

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

    /** @var array<string, string> Id da DPS => DPS recebida (para montar a NFS-e simulada) */
    private array $dpsRecebidas = [];

    /** No cenário incerta: a Sefin gerou a nota antes de a resposta se perder? */
    public bool $incertaGeraNota = true;

    /** Resposta do convênio: 1 adere ao Emissor Nacional, 0 não adere. */
    public int $aderenteEmissorNacional = 1;

    /** Cenário do pedido de evento: registrado, rejeitado ou incerto. */
    public string $cenarioEvento = ResultadoEvento::REGISTRADO;

    /** No cenário incerto: o evento chegou a ser registrado? */
    public bool $eventoIncertoRegistra = true;

    /** @var list<string> pedidos de evento recebidos */
    public array $eventos = [];

    /** @var array<string, string> XML por chave e tipo do evento */
    private array $registrados = [];

    public function __construct(public SituacaoEmissaoEnum $cenario = SituacaoEmissaoEnum::AUTORIZADA) {}

    public function registrarEvento(string $chaveAcesso, string $pedidoAssinado, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEvento
    {
        if ($ambiente === AmbienteEmissaoEnum::PRODUCAO && !app()->runningUnitTests()) {
            return new ResultadoEvento(ResultadoEvento::REJEITADO, erros: [$this->erroDeAmbiente()]);
        }

        $this->eventos[] = $pedidoAssinado;
        $tipo = preg_match('/Id="PRE'.ChaveAcessoNfse::FORMATO.'(\d{6})"/', $pedidoAssinado, $m) === 1 ? $m[1] : '000000';

        if ($this->cenarioEvento === ResultadoEvento::REJEITADO) {
            return new ResultadoEvento(ResultadoEvento::REJEITADO, erros: [new ErroSefin('E1801', 'Prazo para cancelamento da NFS-e expirado.')]);
        }
        if ($this->cenarioEvento === ResultadoEvento::REGISTRADO || $this->eventoIncertoRegistra) {
            $pedido = preg_replace('/^<\?xml[^?]+\?>\s*/', '', $pedidoAssinado);
            $data = now()->toIso8601String();
            $this->registrados["{$chaveAcesso}:{$tipo}"] = '<evento xmlns="http://www.sped.fazenda.gov.br/nfse">'
                .'<infEvento Id="EVT'.$chaveAcesso.$tipo.'001"><dhProc>'.$data.'</dhProc>'.$pedido.'</infEvento></evento>';
        }

        return $this->cenarioEvento === ResultadoEvento::REGISTRADO
            ? new ResultadoEvento(ResultadoEvento::REGISTRADO, $this->registrados["{$chaveAcesso}:{$tipo}"])
            : new ResultadoEvento(ResultadoEvento::INCERTO);
    }

    public function consultarEvento(string $chaveAcesso, string $tipoEvento, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEvento
    {
        $xml = $this->registrados["{$chaveAcesso}:{$tipoEvento}"] ?? null;

        return $xml === null ? new ResultadoEvento(ResultadoEvento::NAO_ENCONTRADO) : new ResultadoEvento(ResultadoEvento::REGISTRADO, $xml);
    }

    public function emitir(string $dpsAssinada, string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao
    {
        if ($ambiente === AmbienteEmissaoEnum::PRODUCAO && !app()->runningUnitTests()) {
            return new ResultadoEmissao(SituacaoEmissaoEnum::REJEITADA, $idDps, erros: [$this->erroDeAmbiente()]);
        }

        $this->enviadas[] = $dpsAssinada;
        $this->dpsRecebidas[$idDps] = isset($this->geradas[$idDps]) ? $this->dpsRecebidas[$idDps] : $dpsAssinada;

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
            : new ResultadoEmissao(SituacaoEmissaoEnum::AUTORIZADA, $idDps, $chaveAcesso, $this->xmlNfse($chaveAcesso, $idDps));
    }

    public function consultarConvenio(string $municipioIbge, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ?array
    {
        return ['parametrosConvenio' => ['aderenteAmbienteNacional' => 1, 'aderenteEmissorNacional' => $this->aderenteEmissorNacional]];
    }

    private function erroDeAmbiente(): ErroSefin
    {
        return new ErroSefin('EMISSOR_SIMULADO', 'O emissor simulado só pode operar no ambiente de testes.');
    }

    private function gerar(string $idDps): ResultadoEmissao
    {
        $chave = $this->geradas[$idDps] ??= $this->chave($idDps, count($this->geradas) + 1);

        return new ResultadoEmissao(SituacaoEmissaoEnum::AUTORIZADA, $idDps, $chave, $this->xmlNfse($chave, $idDps));
    }

    /**
     * Chave no formato da Sefin: município (7) + ambiente (1) + tipo de inscrição (1)
     * + inscrição (14) + número da NFS-e (13) + ano e mês (4) + código (9) + DV (1).
     */
    private function chave(string $idDps, int $sequencia): string
    {
        $municipio = substr($idDps, 3, 7);
        $tipoEInscricao = substr($idDps, 10, 15);

        return $municipio.'2'.$tipoEInscricao.str_pad((string) $sequencia, 13, '0', STR_PAD_LEFT).'2611'.str_pad((string) $sequencia, 9, '0', STR_PAD_LEFT).'1';
    }

    private function perderResposta(string $idDps): ResultadoEmissao
    {
        if ($this->incertaGeraNota) {
            $this->gerar($idDps);
        }

        return ResultadoEmissao::incerta($idDps, 'Tempo esgotado (emissor falso).');
    }

    private function xmlNfse(string $chave, string $idDps): string
    {
        $numero = (string) (int) substr($chave, 23, 13);

        return NfseFicticia::deDps($this->dpsRecebidas[$idDps], $chave, $numero);
    }
}
