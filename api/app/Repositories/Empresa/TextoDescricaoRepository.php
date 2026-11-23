<?php

declare(strict_types=1);

namespace App\Repositories\Empresa;

use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Empresa;
use App\Models\TextoDescricao;
use App\Repositories\Empresa\Contracts\TextoDescricaoRepositoryInterface;
use Illuminate\Support\Collection;

class TextoDescricaoRepository implements TextoDescricaoRepositoryInterface
{
    public function listar(Empresa $empresa): Collection
    {
        return $empresa->textos()->orderBy('titulo')->get();
    }

    public function buscar(Empresa $empresa, int $id): TextoDescricao
    {
        return $empresa->textos()->find($id) ?? throw new RegistroDaEmpresaNaoEncontradoException('Texto');
    }

    public function criar(Empresa $empresa, array $dados): TextoDescricao
    {
        return $empresa->textos()->create([...$dados, 'conta_id' => $empresa->conta_id]);
    }

    public function atualizar(TextoDescricao $texto, array $dados): TextoDescricao
    {
        $texto->fill($dados)->save();

        return $texto->refresh();
    }

    public function remover(TextoDescricao $texto): void
    {
        $texto->delete();
    }
}
