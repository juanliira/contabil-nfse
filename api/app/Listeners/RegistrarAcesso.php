<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\RegistroAcesso;
use App\Models\User;
use App\Support\Acesso\RegistradorAcesso;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

/**
 * Registros de acesso a partir dos eventos de autenticação do Laravel.
 * Duas etapas e reautenticação gravam direto pelo `RegistradorAcesso`.
 */
class RegistrarAcesso
{
    public function __construct(private readonly RegistradorAcesso $registrador) {}

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'aoEntrar',
            Failed::class => 'aoFalhar',
            Logout::class => 'aoSair',
        ];
    }

    public function aoEntrar(Login $evento): void
    {
        $this->registrador->gravar(RegistroAcesso::LOGIN, $evento->user instanceof User ? $evento->user : null);
    }

    public function aoSair(Logout $evento): void
    {
        $this->registrador->gravar(RegistroAcesso::LOGOUT, $evento->user instanceof User ? $evento->user : null);
    }

    public function aoFalhar(Failed $evento): void
    {
        $email = isset($evento->credentials['email']) ? mb_substr(mb_strtolower((string) $evento->credentials['email']), 0, 190) : null;

        $this->registrador->gravar(RegistroAcesso::FALHA, $evento->user instanceof User ? $evento->user : null, $email);
    }
}
