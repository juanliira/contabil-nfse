<?php

declare(strict_types=1);

namespace App\Repositories\Documento\Contracts;

use App\Exceptions\Documento\DocumentoNaoEncontradoException;
use App\Models\Documento;
use App\Models\Empresa;
use Illuminate\Support\Collection;

interface DocumentoRepositoryInterface
{
    /**
     * @param  array{categoria?: ?string, ano?: ?int}  $filtros
     * @return Collection<int, Documento>
     */
    public function listar(Empresa $empresa, array $filtros): Collection;

    /**
     * @throws DocumentoNaoEncontradoException
     */
    public function buscarDaEmpresa(Empresa $empresa, int $id): Documento;

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados): Documento;

    public function excluir(Documento $documento): void;
}
