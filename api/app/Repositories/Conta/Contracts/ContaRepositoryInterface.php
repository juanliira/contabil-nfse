<?php

declare(strict_types=1);

namespace App\Repositories\Conta\Contracts;

use App\Exceptions\Conta\ContaNaoEncontradaException;
use App\Models\Conta;

interface ContaRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): Conta;

    /**
     * @throws ContaNaoEncontradaException
     */
    public function buscarPorExternalId(string $externalId): Conta;

    /**
     * @throws ContaNaoEncontradaException
     */
    public function buscarPorId(int $id): Conta;

    /**
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(Conta $conta, array $dados): Conta;
}
