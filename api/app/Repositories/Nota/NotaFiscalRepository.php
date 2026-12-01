<?php

declare(strict_types=1);

namespace App\Repositories\Nota;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\NotaEvento;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Support\Fiscal\Cnpj;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NotaFiscalRepository implements NotaFiscalRepositoryInterface
{
    public function porReferencia(Empresa $empresa, string $referencia): ?NotaFiscal
    {
        return $empresa->notas()->where('referencia', $referencia)->first();
    }

    public function criar(array $dados): NotaFiscal
    {
        return NotaFiscal::query()->create($dados)->refresh();
    }

    public function buscarDaEmpresa(Empresa $empresa, int $id): NotaFiscal
    {
        return $empresa->notas()->whereKey($id)->first() ?? throw new NotaNaoEncontradaException;
    }

    public function listar(Empresa $empresa, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->filtrar($empresa->notas()->getQuery(), $filtros)
            ->orderByDesc('id')
            ->paginate(perPage: $porPagina, page: $pagina);
    }

    public function listarDasEmpresas(Builder $idsEmpresas, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->filtrar(NotaFiscal::query()->whereIn('empresa_id', $idsEmpresas), $filtros)
            ->when($filtros['empresaId'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))
            ->with('empresa:id,razao_social,nome_fantasia,cnpj')
            ->orderByDesc('id')
            ->paginate(perPage: $porPagina, page: $pagina);
    }

    public function comDocumentosNoPeriodo(Empresa $empresa, AmbienteEmissaoEnum $ambiente, CarbonImmutable $de, CarbonImmutable $ate, int $apos, int $limite): Collection
    {
        return $empresa->notas()
            ->whereIn('status', [StatusNotaEnum::AUTORIZADA, StatusNotaEnum::CANCELADA, StatusNotaEnum::SUBSTITUIDA])
            ->whereBetween('competencia', [$de->toDateString(), $ate->toDateString()])
            ->where('ambiente', $ambiente->value)
            ->where('id', '>', $apos)
            ->with(['eventos' => fn ($q) => $q->whereIn('tipo', [TipoEventoNotaEnum::CANCELADA->value, TipoEventoNotaEnum::SUBSTITUIDA->value])])
            ->orderBy('id')
            ->limit($limite)
            ->get();
    }

    /** @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string}  $filtros */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        $busca = trim((string) ($filtros['busca'] ?? ''));
        $documento = Cnpj::limpar($busca) ?? '';

        return $consulta
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filtros['de'] ?? null, fn ($q, $de) => $q->where('competencia', '>=', $de))
            ->when($filtros['ate'] ?? null, fn ($q, $ate) => $q->where('competencia', '<=', $ate))
            ->when($busca !== '', function ($q) use ($busca, $documento) {
                $q->where(function ($q) use ($busca, $documento) {
                    $q->whereRaw("tomador_snapshot->>'nome' ILIKE ?", ['%'.$busca.'%'])
                        ->orWhere('descricao', 'ILIKE', '%'.$busca.'%');
                    if ($documento !== '') {
                        $q->orWhereRaw("tomador_snapshot->>'documento' LIKE ?", [$documento.'%'])
                            ->when(ctype_digit($documento), fn ($q) => $q->orWhere('numero_nfse', $documento));
                    }
                });
            });
    }

    public function travar(int $id): ?NotaFiscal
    {
        return NotaFiscal::query()->withoutGlobalScopes()->whereKey($id)->lockForUpdate()->first();
    }

    public function atualizar(NotaFiscal $nota, array $campos): NotaFiscal
    {
        // Pela query: a auditoria do status é gravada pela transição (inclusive em fila).
        NotaFiscal::query()->withoutGlobalScopes()->whereKey($nota->id)->update($this->paraBanco($nota, $campos));

        return $nota->refresh();
    }

    public function registrarEvento(NotaFiscal $nota, TipoEventoNotaEnum $tipo, ?StatusNotaEnum $anterior, ?StatusNotaEnum $novo, array $detalhe = [], ?int $userId = null): void
    {
        NotaEvento::query()->create([
            'conta_id' => $nota->conta_id,
            'nota_id' => $nota->id,
            'tipo' => $tipo,
            'status_anterior' => $anterior,
            'status_novo' => $novo,
            'detalhe' => $detalhe === [] ? null : $detalhe,
            'user_id' => $userId,
        ]);
    }

    public function incertasParaConsultar(CarbonImmutable $agora, int $limite): Collection
    {
        return NotaFiscal::query()->withoutGlobalScopes()
            ->where('status', StatusNotaEnum::INCERTA->value)
            ->where('proxima_consulta_em', '<=', $agora)
            ->orderBy('proxima_consulta_em')
            ->limit($limite)
            ->pluck('id');
    }

    public function temSubstitutaEmAndamento(NotaFiscal $original): bool
    {
        return NotaFiscal::query()->withoutGlobalScopes()
            ->where('substitui_nota_id', $original->id)
            ->whereIn('status', [StatusNotaEnum::PROCESSANDO->value, StatusNotaEnum::INCERTA->value])
            ->exists();
    }

    public function processandoParadas(CarbonImmutable $antes, int $limite): Collection
    {
        return NotaFiscal::query()->withoutGlobalScopes()
            ->where('status', StatusNotaEnum::PROCESSANDO->value)
            ->where('updated_at', '<', $antes)
            ->orderBy('updated_at')
            ->limit($limite)
            ->pluck('id');
    }

    public function receitaAutorizada(Empresa $empresa, CarbonImmutable $de, CarbonImmutable $ate): string
    {
        // Só a nota vigente: a substituída foi trocada pela nova (também autorizada) e
        // contar as duas somaria o mesmo serviço duas vezes. Soma no banco, como texto.
        return (string) NotaFiscal::query()->withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('ambiente', $empresa->ambiente_emissao->value)
            ->where('status', StatusNotaEnum::AUTORIZADA->value)
            ->whereBetween('competencia', [$de->toDateString(), $ate->toDateString()])
            ->selectRaw('COALESCE(SUM(valor_servico), 0)::numeric(14,2)::text AS soma')
            ->value('soma');
    }

    public function ultimaPorTomador(Empresa $empresa, array $tomadorIds): Collection
    {
        if ($tomadorIds === []) {
            return collect();
        }

        // DISTINCT ON: a mais recente de cada tomador numa consulta só.
        return NotaFiscal::query()->fromSub(
            NotaFiscal::query()->where('empresa_id', $empresa->id)->whereIn('tomador_id', $tomadorIds)
                ->selectRaw('DISTINCT ON (tomador_id) *')->orderBy('tomador_id')->orderByDesc('id'),
            'notas_fiscais',
        )->get()->keyBy('tomador_id');
    }

    public function totaisPorMes(Builder $idsEmpresas, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $linhas = NotaFiscal::query()->withoutGlobalScopes()
            ->whereIn('empresa_id', $idsEmpresas)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('empresas')
                ->whereColumn('empresas.id', 'notas_fiscais.empresa_id')
                ->whereColumn('empresas.ambiente_emissao', 'notas_fiscais.ambiente'))
            ->where('status', StatusNotaEnum::AUTORIZADA->value)
            ->whereBetween('competencia', [$de->toDateString(), $ate->toDateString()])
            ->selectRaw("to_char(competencia, 'YYYY-MM') AS mes, SUM(valor_servico)::numeric(14,2)::text AS faturamento, COUNT(*) AS notas")
            ->groupBy('mes')
            ->get();

        $totais = [];
        foreach ($linhas as $l) {
            $totais[(string) $l->getAttribute('mes')] = ['faturamento' => (string) $l->getAttribute('faturamento'), 'notas' => (int) $l->getAttribute('notas')];
        }

        return $totais;
    }

    public function recentes(Builder $idsEmpresas, int $limite): Collection
    {
        return NotaFiscal::query()->withoutGlobalScopes()->whereIn('empresa_id', $idsEmpresas)
            ->with('empresa:id,razao_social,nome_fantasia,cnpj')
            ->orderByDesc('id')->limit($limite)->get();
    }

    public function pedindoAtencao(Builder $idsEmpresas, CarbonImmutable $desde, int $limite): array
    {
        $base = fn () => NotaFiscal::query()->withoutGlobalScopes()->whereIn('empresa_id', $idsEmpresas)->with('empresa:id,razao_social,nome_fantasia,cnpj');

        return [
            'rejeitadas' => $base()->where('status', StatusNotaEnum::REJEITADA->value)->where('updated_at', '>=', $desde)->orderByDesc('updated_at')->limit($limite)->get(),
            'incertas' => $base()->where('status', StatusNotaEnum::INCERTA->value)->count(),
            // Esgotou as consultas sem resposta: só uma pessoa resolve (escritório).
            'incertasSemResposta' => $base()->where('status', StatusNotaEnum::INCERTA->value)->whereNull('proxima_consulta_em')->limit($limite)->get(),
        ];
    }

    public function primeiraCompetenciaAutorizada(Empresa $empresa): ?CarbonImmutable
    {
        $data = NotaFiscal::query()->withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('ambiente', $empresa->ambiente_emissao->value)
            ->whereIn('status', [StatusNotaEnum::AUTORIZADA->value, StatusNotaEnum::SUBSTITUIDA->value])
            ->min('competencia');

        return $data === null ? null : CarbonImmutable::parse($data);
    }

    /**
     * Casts do model aplicados à mão, porque o update vai pela query.
     *
     * @param  array<string, mixed>  $campos
     * @return array<string, mixed>
     */
    private function paraBanco(NotaFiscal $nota, array $campos): array
    {
        $temporario = (new NotaFiscal)->forceFill($campos);

        return array_intersect_key($temporario->getAttributes(), $campos);
    }
}
