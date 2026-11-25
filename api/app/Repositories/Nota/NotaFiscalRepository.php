<?php

declare(strict_types=1);

namespace App\Repositories\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\NotaEvento;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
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

    public function comDocumentosNoPeriodo(Empresa $empresa, CarbonImmutable $de, CarbonImmutable $ate, int $limite): Collection
    {
        return $empresa->notas()
            ->whereNotNull('xml_caminho')
            ->whereBetween('competencia', [$de->toDateString(), $ate->toDateString()])
            ->orderBy('competencia')->orderBy('id')
            ->limit($limite)
            ->get();
    }

    /** @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string}  $filtros */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        $busca = trim((string) ($filtros['busca'] ?? ''));
        $digitos = preg_replace('/\D/', '', $busca);

        return $consulta
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filtros['de'] ?? null, fn ($q, $de) => $q->where('competencia', '>=', $de))
            ->when($filtros['ate'] ?? null, fn ($q, $ate) => $q->where('competencia', '<=', $ate))
            ->when($busca !== '', function ($q) use ($busca, $digitos) {
                $q->where(function ($q) use ($busca, $digitos) {
                    $q->whereRaw("tomador_snapshot->>'nome' ILIKE ?", ['%'.$busca.'%'])
                        ->orWhere('descricao', 'ILIKE', '%'.$busca.'%');
                    if ($digitos !== '') {
                        $q->orWhereRaw("tomador_snapshot->>'documento' LIKE ?", [$digitos.'%'])
                            ->orWhere('numero_nfse', $digitos);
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
        // Soma no banco e volta como texto: decimal exato, sem passar por float.
        return (string) NotaFiscal::query()->withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->whereIn('status', [StatusNotaEnum::AUTORIZADA->value, StatusNotaEnum::SUBSTITUIDA->value])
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

    public function primeiraCompetenciaAutorizada(Empresa $empresa): ?CarbonImmutable
    {
        $data = NotaFiscal::query()->withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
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
