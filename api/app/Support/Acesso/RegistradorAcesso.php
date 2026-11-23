<?php

declare(strict_types=1);

namespace App\Support\Acesso;

use App\Models\RegistroAcesso;
use App\Models\User;
use Illuminate\Support\Facades\Request;

/**
 * Grava um registro de acesso (data/hora, IP, usuário). Nunca grava senha nem
 * código. Falha ao gravar não derruba a requisição.
 */
class RegistradorAcesso
{
    public function gravar(string $evento, ?User $usuario, ?string $emailTentado = null): void
    {
        // Seeders e comandos não são acessos de usuário.
        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return;
        }

        try {
            RegistroAcesso::query()->create([
                'conta_id' => $usuario?->conta_id,
                'user_id' => $usuario?->getKey(),
                'email_tentado' => $emailTentado,
                'evento' => $evento,
                'ip' => Request::ip(),
                'user_agent' => mb_substr((string) Request::userAgent(), 0, 255) ?: null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
