<?php

declare(strict_types=1);

namespace App\Repositories\Empresa\Contracts;

use App\Exceptions\Empresa\EmpresaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

interface EmpresaRepositoryInterface
{
    /**
     * Empresas que a pessoa enxerga: todas da conta para o escritório, só as
     * vinculadas para o cliente.
     *
     * @param  array{busca?: ?string, ativa?: ?bool}  $filtros
     */
    public function listarVisiveis(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /** Ids das empresas que a pessoa vê, como subconsulta (mesmo recorte da listagem). */
    public function idsVisiveis(User $usuario): Builder;

    /**
     * @throws EmpresaNaoEncontradaException
     */
    public function buscarVisivel(User $usuario, int $id): Empresa;

    public function cnpjEmUso(int $contaId, string $cnpj, ?int $ignorarId = null): bool;

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados): Empresa;

    /** @param  array<string, mixed>  $dados */
    public function atualizar(Empresa $empresa, array $dados): Empresa;

    /**
     * Trava a linha da empresa, devolve a série e o próximo número da DPS e avança
     * o contador (RN2). Chamar dentro de transação: a trava vale até o commit.
     *
     * @return array{serie: string, numero: int}
     */
    public function reservarNumeroDps(Empresa $empresa): array;

    /** @param  list<int>  $usuarioIds */
    public function sincronizarClientes(Empresa $empresa, array $usuarioIds): void;
}
