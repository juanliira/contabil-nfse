<?php

declare(strict_types=1);

namespace App\Repositories\Auditoria\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditoriaRepositoryInterface
{
    /**
     * Registros da conta, do mais recente para o mais antigo (pela data do registro).
     *
     * @param  array<string, mixed>  $filtros  classe, acao, usuarioId, de, ate
     */
    public function listar(int $contaId, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;
}
