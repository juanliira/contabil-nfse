<?php

declare(strict_types=1);

namespace App\Repositories\Empresa\Contracts;

use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Atividade;
use App\Models\Empresa;
use Illuminate\Support\Collection;

interface AtividadeRepositoryInterface
{
    /** @return Collection<int, Atividade> A padrão primeiro */
    public function listar(Empresa $empresa): Collection;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function buscar(Empresa $empresa, int $id): Atividade;

    /** @param  array<string, mixed>  $dados */
    public function criar(Empresa $empresa, array $dados): Atividade;

    /** @param  array<string, mixed>  $dados */
    public function atualizar(Atividade $atividade, array $dados): Atividade;

    public function remover(Atividade $atividade): void;

    /** Troca a padrão numa transação (o índice único parcial garante uma só). */
    public function tornarPadrao(Atividade $atividade): void;

    public function primeiraQueNaoE(Empresa $empresa, int $id): ?Atividade;
}
