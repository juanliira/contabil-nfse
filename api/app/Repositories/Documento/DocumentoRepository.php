<?php

declare(strict_types=1);

namespace App\Repositories\Documento;

use App\Exceptions\Documento\DocumentoNaoEncontradoException;
use App\Models\Documento;
use App\Models\Empresa;
use App\Repositories\Documento\Contracts\DocumentoRepositoryInterface;
use Illuminate\Support\Collection;

class DocumentoRepository implements DocumentoRepositoryInterface
{
    public function listar(Empresa $empresa, array $filtros): Collection
    {
        return Documento::query()
            ->where('empresa_id', $empresa->id)
            ->when($filtros['categoria'] ?? null, fn ($q, $c) => $q->where('categoria', $c))
            ->when($filtros['ano'] ?? null, fn ($q, $ano) => $q->whereYear('competencia', $ano))
            ->orderByRaw('competencia DESC NULLS LAST')
            ->orderByDesc('id')
            ->limit(500)
            ->get();
    }

    public function buscarDaEmpresa(Empresa $empresa, int $id): Documento
    {
        return Documento::query()->where('empresa_id', $empresa->id)->whereKey($id)->first() ?? throw new DocumentoNaoEncontradoException;
    }

    public function criar(array $dados): Documento
    {
        return Documento::query()->create($dados)->refresh();
    }

    public function excluir(Documento $documento): void
    {
        $documento->delete();
    }
}
