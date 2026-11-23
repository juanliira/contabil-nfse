<?php

declare(strict_types=1);

namespace App\Repositories\Empresa\Contracts;

use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Empresa;
use App\Models\TextoDescricao;
use Illuminate\Support\Collection;

interface TextoDescricaoRepositoryInterface
{
    /** @return Collection<int, TextoDescricao> */
    public function listar(Empresa $empresa): Collection;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function buscar(Empresa $empresa, int $id): TextoDescricao;

    /** @param  array<string, mixed>  $dados */
    public function criar(Empresa $empresa, array $dados): TextoDescricao;

    /** @param  array<string, mixed>  $dados */
    public function atualizar(TextoDescricao $texto, array $dados): TextoDescricao;

    public function remover(TextoDescricao $texto): void;
}
