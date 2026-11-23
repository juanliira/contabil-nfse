<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Enums\Permissao\PapelEnum;
use App\Models\Conta;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

trait CriaContas
{
    /**
     * Quem é do escritório já nasce com duas etapas ativas (é obrigatório para entrar
     * nas rotas da conta); o cliente, sem.
     */
    protected function criarUsuario(PapelEnum $papel, ?Conta $conta = null, array $atributos = []): User
    {
        $conta ??= Conta::factory()->create();
        $fabrica = User::factory()->for($conta)->comPapel($papel);

        if ($papel->tipoUsuario()->exigeDuasEtapas()) {
            $fabrica = $fabrica->comDuasEtapas();
        }

        return $fabrica->create($atributos);
    }

    protected function urlConta(Conta $conta, string $caminho = ''): string
    {
        return "/api/conta/{$conta->external_id}".$caminho;
    }

    /** Código válido agora para o segredo da pessoa. */
    protected function codigoAtual(User $usuario): string
    {
        return app(Google2FA::class)->getCurrentOtp((string) $usuario->refresh()->totp_segredo);
    }
}
