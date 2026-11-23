<?php

declare(strict_types=1);

namespace App\Repositories\Empresa;

use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Repositories\Empresa\Contracts\AtividadeRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AtividadeRepository implements AtividadeRepositoryInterface
{
    public function listar(Empresa $empresa): Collection
    {
        return $empresa->atividades()->orderByDesc('padrao')->orderBy('descricao')->get();
    }

    public function buscar(Empresa $empresa, int $id): Atividade
    {
        return $empresa->atividades()->find($id) ?? throw new RegistroDaEmpresaNaoEncontradoException('Atividade');
    }

    public function criar(Empresa $empresa, array $dados): Atividade
    {
        return $empresa->atividades()->create([...$dados, 'conta_id' => $empresa->conta_id]);
    }

    public function atualizar(Atividade $atividade, array $dados): Atividade
    {
        $atividade->fill($dados)->save();

        return $atividade->refresh();
    }

    public function remover(Atividade $atividade): void
    {
        $atividade->delete();
    }

    public function tornarPadrao(Atividade $atividade): void
    {
        DB::transaction(function () use ($atividade): void {
            Atividade::query()->where('empresa_id', $atividade->empresa_id)->whereKeyNot($atividade->id)->where('padrao', true)
                ->each(fn (Atividade $outra) => $outra->update(['padrao' => false]));
            $atividade->update(['padrao' => true]);
        });
    }

    public function primeiraQueNaoE(Empresa $empresa, int $id): ?Atividade
    {
        return $empresa->atividades()->whereKeyNot($id)->orderBy('id')->first();
    }
}
