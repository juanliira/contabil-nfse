<?php

declare(strict_types=1);

namespace App\Services\Legal\Contracts;

use App\Models\User;

interface AceiteLegalServiceInterface
{
    /** Registra que o usuário aceitou os Termos de Uso e a Política de Privacidade vigentes. */
    public function registrar(User $usuario): void;
}
