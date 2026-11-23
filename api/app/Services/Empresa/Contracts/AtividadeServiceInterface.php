<?php

declare(strict_types=1);

namespace App\Services\Empresa\Contracts;

use App\Data\Empresa\SalvarAtividadeData;
use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Atividade;
use App\Models\Empresa;
use Illuminate\Support\Collection;

interface AtividadeServiceInterface
{
    /** @return Collection<int, Atividade> */
    public function listar(Empresa $empresa): Collection;

    /** A primeira atividade da empresa já nasce padrão. */
    public function criar(Empresa $empresa, SalvarAtividadeData $dados): Atividade;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function atualizar(Empresa $empresa, int $id, SalvarAtividadeData $dados): Atividade;

    /**
     * Remover a padrão promove outra, para a tela de emissão sempre ter uma escolhida.
     *
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function remover(Empresa $empresa, int $id): void;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function tornarPadrao(Empresa $empresa, int $id): Atividade;
}
