<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;
use App\Services\Certificado\LeitorCertificado;
use App\Services\Nfse\Dps\DadosDps;
use App\Services\Nfse\Dps\EnderecoDps;
use App\Services\Nfse\Dps\TomadorDps;
use Carbon\CarbonImmutable;

/** Dados de DPS fictícios e credencial gerada na hora, sem arquivo e sem rede. */
trait CriaDps
{
    use CriaCertificados;

    protected const string CNPJ_PRESTADOR = '11222333000181';

    /** @param  array<string, mixed>  $sobrescrever  argumentos nomeados de DadosDps */
    protected function dadosDps(array $sobrescrever = []): DadosDps
    {
        return new DadosDps(...[
            'ambiente' => AmbienteEmissaoEnum::PRODUCAO_RESTRITA,
            'emitidaEm' => CarbonImmutable::parse('2026-11-24 10:00:00', 'America/Sao_Paulo'),
            'competencia' => '2026-11-24',
            'serie' => '1',
            'numero' => 42,
            'municipioEmissor' => '3550308',
            'cnpjPrestador' => self::CNPJ_PRESTADOR,
            'inscricaoMunicipal' => '1234567',
            'municipioPrestacao' => '3550308',
            'codigoTributacaoNacional' => '010401',
            'codigoNbs' => '115022000',
            'descricao' => 'Desenvolvimento de software referente a novembro',
            'valorServico' => '1500.00',
            'issRetido' => false,
            'percentualTributosSimples' => '6.00',
            'tomador' => $this->tomadorCnpj(),
            ...$sobrescrever,
        ]);
    }

    protected function tomadorCnpj(): TomadorDps
    {
        return new TomadorDps('11444777000161', 'CLIENTE EXEMPLO S.A.', 'financeiro@exemplo.invalid', new EnderecoDps('3550308', '01001000', 'RUA EXEMPLO', '10', 'CENTRO', 'SALA 2'));
    }

    /** Gera um .pfx autoassinado (CriaCertificados) e abre pelo mesmo caminho da emissão real. */
    protected function credencialDeTeste(string $cnpj = self::CNPJ_PRESTADOR): CredencialCertificado
    {
        return (new LeitorCertificado)->abrirParaAssinar($this->gerarPfx($cnpj, 'senha-teste'), 'senha-teste');
    }
}
