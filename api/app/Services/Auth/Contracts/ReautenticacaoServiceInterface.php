<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Exceptions\Auth\ReautenticacaoInvalidaException;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Confirmação de identidade antes de ações sensíveis (ESPECIFICACAO §4.1):
 * senha, e o código se a pessoa tiver duas etapas ativas.
 */
interface ReautenticacaoServiceInterface
{
    /**
     * @throws ReautenticacaoInvalidaException
     */
    public function reautenticar(User $usuario, string $senha, ?string $codigo, Session $sessao): void;

    public function marcar(Session $sessao): void;

    public function estaRecente(Session $sessao): bool;
}
