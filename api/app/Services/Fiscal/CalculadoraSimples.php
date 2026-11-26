<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Enums\Empresa\AnexoSimplesEnum;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Alíquota efetiva e imposto estimado do Simples Nacional (RN8), pelas tabelas
 * versionadas em resources/fiscal/simples-nacional (uma por vigência).
 * Alíquota efetiva = (RBT12 × alíquota nominal − parcela a deduzir) ÷ RBT12.
 */
final class CalculadoraSimples
{
    /** @var array<string, array<string, mixed>> */
    private array $tabelas = [];

    public function estimar(AnexoSimplesEnum $anexo, string $receita12Meses, string $valor, CarbonImmutable $competencia): EstimativaImposto
    {
        $tabela = $this->tabelaVigente($competencia);
        $dadosAnexo = $tabela['anexos'][$anexo->value] ?? throw new RuntimeException("Anexo {$anexo->value} sem tabela.");
        $acimaDoLimite = Decimal::compara($receita12Meses, (string) $tabela['limite_receita']) > 0;
        $faixa = $this->faixa($dadosAnexo['faixas'], $receita12Meses);
        $efetiva = $this->aliquotaEfetiva($faixa, $receita12Meses);
        $imposto = Decimal::arredondar(Decimal::percentual($valor, $efetiva));

        return new EstimativaImposto(
            anexo: $anexo->value,
            faixa: (int) $faixa['faixa'],
            receitaBruta12Meses: Decimal::arredondar($receita12Meses),
            aliquotaNominal: (string) $faixa['aliquota'],
            aliquotaEfetiva: Decimal::arredondar($efetiva, 4),
            imposto: $imposto,
            partilha: $this->partilha($dadosAnexo, $faixa, $efetiva, $valor),
            cppForaDoDas: (bool) ($dadosAnexo['cpp_fora_do_das'] ?? false),
            acimaDoLimite: $acimaDoLimite,
        );
    }

    /** @param  list<array<string, mixed>>  $faixas @return array<string, mixed> */
    /** Teto de receita bruta em 12 meses para continuar no Simples, pela tabela vigente. */
    public function limiteReceita(CarbonImmutable $competencia): string
    {
        return Decimal::arredondar((string) $this->tabelaVigente($competencia)['limite_receita']);
    }

    private function faixa(array $faixas, string $receita): array
    {
        foreach ($faixas as $faixa) {
            if (Decimal::compara($receita, (string) $faixa['ate']) <= 0) {
                return $faixa;
            }
        }

        return $faixas[array_key_last($faixas)];
    }

    /** Sem receita nos 12 meses (empresa nova), vale a nominal da 1ª faixa: lá não há parcela a deduzir. */
    private function aliquotaEfetiva(array $faixa, string $receita): string
    {
        if (Decimal::compara($receita, '0') <= 0) {
            return (string) $faixa['aliquota'];
        }

        $bruto = Decimal::sub(Decimal::percentual($receita, (string) $faixa['aliquota']), (string) $faixa['deduzir']);

        return Decimal::mul(Decimal::div($bruto, $receita), '100');
    }

    /**
     * Imposto dividido por tributo. Na 5ª faixa dos Anexos III e IV o ISS efetivo
     * tem teto de 5% e a diferença vai para os tributos federais (nota da LC 123).
     *
     * @param  array<string, mixed>  $anexo
     * @param  array<string, mixed>  $faixa
     * @return array<string, string>
     */
    private function partilha(array $anexo, array $faixa, string $efetiva, string $valor): array
    {
        $teto = $anexo['iss_maximo'] ?? null;
        $redistribui = $teto !== null && (int) $teto['faixa'] === (int) $faixa['faixa']
            && Decimal::compara($efetiva, (string) $teto['acima_de']) > 0;

        $pontos = [];
        if ($redistribui) {
            $excedente = Decimal::sub($efetiva, (string) $teto['teto']);
            foreach ($teto['redistribuicao'] as $tributo => $coeficiente) {
                $pontos[$tributo] = Decimal::percentual($excedente, (string) $coeficiente);
            }
            $pontos['iss'] = (string) $teto['teto'];
        } else {
            foreach ($faixa['partilha'] as $tributo => $pct) {
                $pontos[$tributo] = Decimal::percentual($efetiva, (string) $pct);
            }
        }

        return array_map(fn (string $pp): string => Decimal::arredondar(Decimal::percentual($valor, $pp)), $pontos);
    }

    /** @return array<string, mixed> */
    private function tabelaVigente(CarbonImmutable $competencia): array
    {
        $escolhida = null;
        foreach (glob(resource_path('fiscal/simples-nacional/vigencia-*.json')) ?: [] as $arquivo) {
            $inicio = substr(basename($arquivo, '.json'), strlen('vigencia-'));
            if ($inicio <= $competencia->toDateString() && ($escolhida === null || $inicio > $escolhida[0])) {
                $escolhida = [$inicio, $arquivo];
            }
        }

        if ($escolhida === null) {
            throw new RuntimeException('Sem tabela do Simples vigente em '.$competencia->toDateString());
        }

        return $this->tabelas[$escolhida[0]] ??= json_decode((string) file_get_contents($escolhida[1]), true, flags: JSON_THROW_ON_ERROR);
    }
}
