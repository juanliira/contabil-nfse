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
    public function reautenticar(User $usuario, #[\SensitiveParameter] string $senha, #[\SensitiveParameter] ?string $codigo, Session $sessao): void;

    /**
     * `$explicita`: a pessoa confirmou na caixa "Confirme que é você" (não só entrou).
     * Login e cadastro marcam só a reautenticação comum.
     */
    public function marcar(Session $sessao, bool $explicita = false): void;

    /** `$exigirExplicita`: para o certificado (RN12), entrar há pouco não basta. */
    public function estaRecente(Session $sessao, bool $exigirExplicita = false): bool;
}
