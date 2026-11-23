<?php

declare(strict_types=1);

namespace App\Services\Permissao\Contracts;

use App\Enums\Permissao\PapelEnum;
use App\Models\Conta;
use App\Models\User;

interface PapelServiceInterface
{
    /**
     * Cria os papéis fixos da conta com as permissões padrão (idempotente).
     */
    public function criarPapeisPadrao(Conta $conta): void;

    /**
     * Substitui o papel do usuário na conta dele.
     */
    public function atribuir(User $usuario, PapelEnum $papel): void;

    public function papelDe(User $usuario): ?PapelEnum;

    /**
     * @return list<string>
     */
    public function permissoesDe(User $usuario): array;
}
