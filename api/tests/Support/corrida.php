<?php

declare(strict_types=1);

/*
 * Processo filho dos testes de corrida (Tests\Feature\Seguranca\CorridaTokensTest):
 * sobe a aplicação com o ambiente herdado do PHPUnit e executa uma ação.
 * Sai com 0 se venceu e 3 se a regra recusou; 1 em qualquer outro erro.
 */

use App\Exceptions\Auth\TokenJwtInvalidoException;
use App\Exceptions\Auth\TokenRedefinicaoSenhaInvalidoException;
use App\Exceptions\BusinessException;
use App\Services\Auth\Contracts\RedefinicaoSenhaServiceInterface;
use App\UseCases\Usuario\AceitarConviteUseCase;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Nunca fora do banco de teste: este script troca senha e ativa usuário de verdade.
if (!app()->environment('testing') || config('database.default') !== 'pgsql_testing') {
    fwrite(STDERR, 'Recusado: só roda com APP_ENV=testing no banco de teste.');
    exit(1);
}

[, $acao, $token, $senha] = $argv;

try {
    match ($acao) {
        'redefinir' => app(RedefinicaoSenhaServiceInterface::class)->redefinir($token, $senha),
        'convite' => app(AceitarConviteUseCase::class)->executar($token, $senha, null),
    };
    echo 'venceu';
    exit(0);
} catch (BusinessException|TokenRedefinicaoSenhaInvalidoException|TokenJwtInvalidoException $e) {
    echo 'recusado: '.class_basename($e);
    exit(3);
} catch (Throwable $e) {
    echo 'erro: '.class_basename($e);
    exit(1);
}
