<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Models\User;
use App\Services\Legal\Contracts\AceiteLegalServiceInterface;

readonly class AceiteLegalService implements AceiteLegalServiceInterface
{
    public function registrar(User $usuario): void
    {
        $usuario->forceFill([
            'aceitou_termos_em' => now(),
            'versao_termos' => (string) config('legal.versao_termos'),
        ])->save();
    }
}
