<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Fiscal\CalculadoraSimples;
use App\Services\Fiscal\EstimativaImposto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Números do painel (ESPECIFICACAO M8, D14), sempre do que existe: sem nota no mês,
 * faturamento zero e DAS nulo, nunca número de exemplo. O DAS é estimado (RN8).
 */
final readonly class ResumoNotasService
{
    private const int MESES_HISTORICO = 6;

    public function __construct(
        private NotaFiscalRepositoryInterface $notas,
        private EmpresaRepositoryInterface $empresas,
        private ReceitaBrutaService $receita,
        private CalculadoraSimples $calculadora,
    ) {}

    /**
     * @return array{competencia: string, mes: array{faturamento: string, notas: int}, mesAnterior: array{faturamento: string, notas: int},
     *     historico: list<array{competencia: string, faturamento: string, notas: int}>, das: ?EstimativaImposto, receita12Meses: string, limiteSimples: string}
     */
    public function daEmpresa(Empresa $empresa, CarbonImmutable $mes): array
    {
        $mes = $mes->startOfMonth();
        $ids = Empresa::query()->withoutGlobalScopes()->whereKey($empresa->id)->select('id');
        $totais = $this->notas->totaisPorMes($ids, $mes->subMonths(self::MESES_HISTORICO - 1), $mes->endOfMonth());
        $doMes = $totais[$mes->format('Y-m')] ?? ['faturamento' => '0.00', 'notas' => 0];
        $receita12 = $this->receita->dozeMeses($empresa, $mes);

        return [
            'competencia' => $mes->format('Y-m'),
            'mes' => $doMes,
            'mesAnterior' => $totais[$mes->subMonth()->format('Y-m')] ?? ['faturamento' => '0.00', 'notas' => 0],
            'historico' => $this->historico($totais, $mes),
            // DAS do mês sobre o faturamento do mês, com a alíquota da receita dos 12 meses anteriores.
            'das' => $doMes['notas'] === 0 || $empresa->anexo_simples === null ? null : $this->calculadora->estimar($empresa->anexo_simples, $receita12, $doMes['faturamento'], $mes),
            'receita12Meses' => $receita12,
            // Teto do Simples da tabela vigente: o painel mostra quanto da receita ele já usa (D19).
            'limiteSimples' => $this->calculadora->limiteReceita($mes),
        ];
    }

    /**
     * @return array{competencia: string, mes: array{faturamento: string, notas: int}, mesAnterior: array{faturamento: string, notas: int},
     *     historico: list<array{competencia: string, faturamento: string, notas: int}>, incertas: int,
     *     rejeitadas: Collection<int, NotaFiscal>, incertasSemResposta: Collection<int, NotaFiscal>,
     *     recentes: Collection<int, NotaFiscal>}
     */
    public function daCarteira(User $usuario, CarbonImmutable $mes): array
    {
        $mes = $mes->startOfMonth();
        $ids = $this->empresas->idsVisiveis($usuario);
        // Os mesmos 6 meses do resumo da empresa: comparação com o mês anterior e gráfico do painel (D19).
        $totais = $this->notas->totaisPorMes($ids, $mes->subMonths(self::MESES_HISTORICO - 1), $mes->endOfMonth());
        $atencao = $this->notas->pedindoAtencao($ids, CarbonImmutable::now()->subDays(7), 5);

        return [
            'competencia' => $mes->format('Y-m'),
            'mes' => $totais[$mes->format('Y-m')] ?? ['faturamento' => '0.00', 'notas' => 0],
            'mesAnterior' => $totais[$mes->subMonth()->format('Y-m')] ?? ['faturamento' => '0.00', 'notas' => 0],
            'historico' => $this->historico($totais, $mes),
            ...$atencao,
            'recentes' => $this->notas->recentes($ids, 5),
        ];
    }

    /**
     * Os últimos meses em ordem, inclusive os sem nota (zero, para o gráfico não pular mês).
     *
     * @param  array<string, array{faturamento: string, notas: int}>  $totais
     * @return list<array{competencia: string, faturamento: string, notas: int}>
     */
    private function historico(array $totais, CarbonImmutable $mes): array
    {
        $lista = [];
        for ($i = self::MESES_HISTORICO - 1; $i >= 0; $i--) {
            $chave = $mes->subMonths($i)->format('Y-m');
            $lista[] = ['competencia' => $chave, ...($totais[$chave] ?? ['faturamento' => '0.00', 'notas' => 0])];
        }

        return $lista;
    }
}
