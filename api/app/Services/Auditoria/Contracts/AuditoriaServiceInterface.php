<?php

declare(strict_types=1);

namespace App\Services\Auditoria\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Log de auditoria da conta (ESPECIFICACAO §4, T15). */
interface AuditoriaServiceInterface
{
    /**
     * Registros já traduzidos para leitura: rótulos dos campos, valores de enum,
     * datas e dinheiro formatados, ids de usuário trocados por nomes.
     *
     * @param  array<string, mixed>  $filtros  tipo, acao, usuarioId, de, ate
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function listar(User $autor, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;
}
