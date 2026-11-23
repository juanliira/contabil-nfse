<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class MuitasTentativasDuasEtapasException extends BusinessException
{
    public function __construct(int $minutos)
    {
        parent::__construct(
            "Muitos códigos errados. Tente de novo em {$minutos} minutos.",
            'MUITAS_TENTATIVAS_DUAS_ETAPAS',
            Response::HTTP_TOO_MANY_REQUESTS,
        );
    }
}
