<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Exceptions\Auth\TokenRedefinicaoSenhaInvalidoException;

interface RedefinicaoSenhaServiceInterface
{
    /**
     * Envia o link se o e-mail existir. Não revela se o e-mail está cadastrado.
     */
    public function enviarLink(string $email): void;

    /**
     * @throws TokenRedefinicaoSenhaInvalidoException
     */
    public function redefinir(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $novaSenha): void;
}
