<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Exceptions\Auth\CodigoDuasEtapasInvalidoException;
use App\Exceptions\Auth\CredenciaisInvalidasException;
use App\Exceptions\Auth\DesafioLoginExpiradoException;
use App\Exceptions\Usuario\UsuarioInativoException;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Login em dois passos: senha e, para quem tem duas etapas ativas, o código.
 * Entre os dois passos a pessoa NÃO está autenticada; o desafio fica na sessão.
 */
interface LoginServiceInterface
{
    /**
     * Confere e-mail e senha. Devolve o usuário autenticado ou null quando
     * falta o código (o desafio fica guardado na sessão).
     *
     * @throws CredenciaisInvalidasException
     * @throws UsuarioInativoException
     */
    public function entrarComSenha(string $email, #[\SensitiveParameter] string $senha, Session $sessao): ?User;

    /**
     * @throws DesafioLoginExpiradoException
     * @throws CodigoDuasEtapasInvalidoException
     */
    public function concluirComCodigo(#[\SensitiveParameter] string $codigo, Session $sessao): User;

    /** Autentica na sessão, troca o id da sessão e já conta como reautenticação recente. */
    public function autenticar(User $usuario, Session $sessao): void;
}
