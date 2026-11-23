<?php

declare(strict_types=1);

namespace App\Repositories\Conta;

use App\Exceptions\Conta\ContaNaoEncontradaException;
use App\Models\Conta;
use App\Repositories\Conta\Contracts\ContaRepositoryInterface;
use Illuminate\Support\Str;

class ContaRepository implements ContaRepositoryInterface
{
    public function criar(array $dados): Conta
    {
        return Conta::query()->create($dados);
    }

    public function buscarPorExternalId(string $externalId): Conta
    {
        // UUID malformado nunca existe; evita erro de cast no Postgres.
        if (!Str::isUuid($externalId)) {
            throw new ContaNaoEncontradaException;
        }

        return Conta::query()->where('external_id', $externalId)->first()
            ?? throw new ContaNaoEncontradaException;
    }

    public function buscarPorId(int $id): Conta
    {
        return Conta::query()->find($id) ?? throw new ContaNaoEncontradaException;
    }

    public function atualizar(Conta $conta, array $dados): Conta
    {
        $conta->fill($dados)->save();

        return $conta->refresh();
    }
}
