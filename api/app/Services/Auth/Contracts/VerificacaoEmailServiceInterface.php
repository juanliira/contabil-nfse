<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Enums\Auth\TipoEmailVerificacaoEnum;
use App\Exceptions\Auth\TokenVerificacaoInvalidoException;
use App\Models\User;

interface VerificacaoEmailServiceInterface
{
    public function enviarToken(User $usuario, TipoEmailVerificacaoEnum $tipo = TipoEmailVerificacaoEnum::BOAS_VINDAS): void;

    /**
     * @throws TokenVerificacaoInvalidoException
     */
    public function verificar(#[\SensitiveParameter] string $token): void;
}
