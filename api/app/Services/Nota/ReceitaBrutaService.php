<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Models\Empresa;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Fiscal\Decimal;
use Carbon\CarbonImmutable;

/**
 * RBT12 da RN8: notas autorizadas dos 12 meses anteriores à competência mais a
 * receita inicial informada, proporcional aos meses da janela que vêm antes do
 * primeiro mês com nota no sistema (1/12 por mês).
 */
final readonly class ReceitaBrutaService
{
    public function __construct(private NotaFiscalRepositoryInterface $notas) {}

    public function dozeMeses(Empresa $empresa, CarbonImmutable $competencia): string
    {
        $mes = $competencia->startOfMonth();
        $inicioJanela = $mes->subMonths(12);
        $fimJanela = $mes->subDay();

        $notas = $this->notas->receitaAutorizada($empresa, $inicioJanela, $fimJanela);
        $primeiro = $this->notas->primeiraCompetenciaAutorizada($empresa)?->startOfMonth() ?? $mes;
        $mesesSemSistema = max(0, min(12, (int) $inicioJanela->diffInMonths($primeiro)));

        $inicial = Decimal::div(Decimal::mul((string) $empresa->receita_inicial_12m, (string) $mesesSemSistema), '12');

        return Decimal::arredondar(Decimal::soma($notas, $inicial));
    }
}
