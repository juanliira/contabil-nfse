<?php

declare(strict_types=1);

namespace App\Repositories\Guia;

use App\Enums\Guia\SituacaoGuiaEnum;
use App\Exceptions\Guia\GuiaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\Guia;
use App\Repositories\Guia\Contracts\GuiaRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GuiaRepository implements GuiaRepositoryInterface
{
    public function listar(Builder $idsEmpresas, array $filtros, CarbonImmutable $hoje, int $limite): Collection
    {
        $dia = $hoje->toDateString();

        return Guia::query()
            ->whereIn('empresa_id', $idsEmpresas)
            ->when($filtros['empresaId'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))
            ->when($filtros['ano'] ?? null, fn ($q, $ano) => $q->whereYear('competencia', $ano))
            ->when($filtros['situacao'] ?? null, fn ($q, $situacao) => match (SituacaoGuiaEnum::from($situacao)) {
                SituacaoGuiaEnum::PAGA => $q->whereNotNull('paga_em'),
                SituacaoGuiaEnum::ATRASADA => $q->whereNull('paga_em')->where('vencimento', '<', $dia),
                SituacaoGuiaEnum::A_VENCER => $q->whereNull('paga_em')->where('vencimento', '>=', $dia),
            })
            ->with('empresa:id,razao_social,nome_fantasia,cnpj')
            ->orderByRaw('paga_em IS NOT NULL')
            ->orderBy('vencimento')
            ->orderByDesc('id')
            ->limit($limite)
            ->get();
    }

    public function buscarDaEmpresa(Empresa $empresa, int $id): Guia
    {
        return Guia::query()->where('empresa_id', $empresa->id)->whereKey($id)->first() ?? throw new GuiaNaoEncontradaException;
    }

    public function criar(array $dados): Guia
    {
        return Guia::query()->create($dados)->refresh();
    }

    public function atualizar(Guia $guia, array $dados): Guia
    {
        $guia->update($dados);

        return $guia->refresh();
    }

    public function excluir(Guia $guia): void
    {
        $guia->delete();
    }
}
