<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use Carbon\CarbonImmutable;

/**
 * Tudo o que a DPS precisa, já decidido pelas regras do sistema. O montador só
 * traduz para o leiaute; nenhuma regra de negócio fica nele.
 *
 * Valores em string decimal ("1500.00"), nunca float.
 */
final readonly class DadosDps
{
    public function __construct(
        public AmbienteEmissaoEnum $ambiente,
        public CarbonImmutable $emitidaEm,
        /** Data em que a prestação começou (AAAA-MM-DD); não pode ser depois da emissão (E0015). */
        public string $competencia,
        public string $serie,
        public int $numero,
        /** Município emissor (IBGE): o do prestador. */
        public string $municipioEmissor,
        public string $cnpjPrestador,
        public ?string $inscricaoMunicipal,
        public string $municipioPrestacao,
        public string $codigoTributacaoNacional,
        public ?string $codigoNbs,
        public string $descricao,
        public string $valorServico,
        public bool $issRetido,
        /** Percentual aproximado dos tributos do Simples (pTotTribSN), ex.: "6.00". */
        public string $percentualTributosSimples,
        public ?TomadorDps $tomador = null,
        /** Só para serviço de construção (E0370). */
        public ?ObraDps $obra = null,
        /** RN7: esta DPS substitui uma NFS-e autorizada. */
        public ?SubstituicaoDps $substituicao = null,
    ) {}
}
