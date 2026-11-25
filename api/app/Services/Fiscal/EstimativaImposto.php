<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

/** Resultado da RN8. Sempre "estimado": o valor oficial é o do PGDAS-D. */
final readonly class EstimativaImposto
{
    /** @param  array<string, string>  $partilha  tributo => valor em reais */
    public function __construct(
        public string $anexo,
        public int $faixa,
        public string $receitaBruta12Meses,
        public string $aliquotaNominal,
        /** Em %, 4 casas (ex.: "8.6000"). */
        public string $aliquotaEfetiva,
        public string $imposto,
        public array $partilha,
        /** Anexo IV: a CPP (INSS patronal) é paga fora do DAS. */
        public bool $cppForaDoDas,
        /** Receita de 12 meses acima do limite do Simples: a estimativa usa a última faixa. */
        public bool $acimaDoLimite,
    ) {}

    /** pTotTribSN da DPS: percentual com 2 casas. */
    public function percentualParaDps(): string
    {
        return Decimal::arredondar($this->aliquotaEfetiva, 2);
    }
}
