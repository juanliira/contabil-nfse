<?php

use App\Enums\Permissao\PermissoesEnum as P;
use App\Http\Controllers\Auditoria\AuditoriaController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\DuasEtapasController;
use App\Http\Controllers\Conta\ContaController;
use App\Http\Controllers\Midia\MidiaController;
use App\Http\Controllers\Usuario\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas públicas de autenticação
|--------------------------------------------------------------------------
| Limite por IP, compartilhado entre login, código, cadastro e senha.
*/
Route::middleware('throttle:'.config('auth.tentativas_por_minuto').',1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/login/duas-etapas', [AuthController::class, 'loginDuasEtapas']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/solicitar-redefinicao-senha', [AuthController::class, 'solicitarRedefinicaoSenha']);
});

// Arquivos privados (logo do escritório e, nas próximas etapas, XML, PDF e documentos)
// por URL assinada e de curta duração.
Route::get('/midia/{caminho}', [MidiaController::class, 'mostrar'])
    ->where('caminho', '.*')
    ->middleware('signed')
    ->name('midia.mostrar');

Route::post('/auth/verificar-email', [AuthController::class, 'verificarEmail']);
Route::post('/auth/redefinir-senha', [AuthController::class, 'redefinirSenha']);
Route::get('/auth/convite', [AuthController::class, 'validarConvite']);
Route::post('/auth/aceitar-convite', [AuthController::class, 'aceitarConvite']);

/*
|--------------------------------------------------------------------------
| Autenticado (sem conta na URL)
|--------------------------------------------------------------------------
| Estas rotas ficam fora de `duas.etapas`: é por elas que quem ainda não
| configurou chega à configuração.
*/
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/auth/reenviar-verificacao-email', [AuthController::class, 'reenviarVerificacaoEmail'])
        ->middleware('throttle:3,1');

    // Confirmar a identidade antes de ação sensível (senha e, se ativa, o código).
    Route::post('/user/reautenticar', [DuasEtapasController::class, 'reautenticar'])
        ->middleware('throttle:10,1');

    Route::prefix('/user/duas-etapas')->middleware('reautenticado')->group(function () {
        Route::post('/iniciar', [DuasEtapasController::class, 'iniciar']);
        Route::post('/confirmar', [DuasEtapasController::class, 'confirmar'])->middleware('throttle:10,1');
        Route::post('/codigos-recuperacao', [DuasEtapasController::class, 'novosCodigos']);
        Route::delete('/', [DuasEtapasController::class, 'desativar']);
    });

    /*
    |----------------------------------------------------------------------
    | Rotas da conta (escritório)
    |----------------------------------------------------------------------
    | Toda rota nova aqui nasce com `permissao:`. Exceções ficam listadas em
    | `tests/Feature/Rotas/InventarioRotasTest` e são decisão explícita.
    */
    Route::prefix('/conta/{contaExternalId}')
        ->middleware(['email.verificado', 'verificar.conta', 'duas.etapas'])
        ->group(function () {
            Route::get('/', [ContaController::class, 'show']);
            Route::patch('/', [ContaController::class, 'update'])
                ->middleware('permissao:'.P::CONTA_GERENCIAR->value);
            Route::post('/logo', [ContaController::class, 'enviarLogo'])
                ->middleware(['permissao:'.P::CONTA_GERENCIAR->value, 'throttle:20,1']);
            Route::delete('/logo', [ContaController::class, 'removerLogo'])
                ->middleware('permissao:'.P::CONTA_GERENCIAR->value);

            // Equipe só o Dono gerencia; clientes, Dono e Equipe. O service confere pelo papel convidado.
            Route::prefix('/usuarios')->group(function () {
                Route::get('/', [UsuarioController::class, 'index'])
                    ->middleware('permissao:'.P::USUARIOS_VER->value);
                Route::get('/{usuarioId}', [UsuarioController::class, 'show'])
                    ->whereNumber('usuarioId')
                    ->middleware('permissao:'.P::USUARIOS_VER->value);
                Route::post('/', [UsuarioController::class, 'store'])
                    ->middleware('permissao:'.P::EQUIPE_GERENCIAR->value.','.P::CLIENTES_GERENCIAR->value);
                Route::post('/{usuarioId}/reenviar-convite', [UsuarioController::class, 'reenviarConvite'])
                    ->whereNumber('usuarioId')
                    ->middleware('permissao:'.P::EQUIPE_GERENCIAR->value.','.P::CLIENTES_GERENCIAR->value);
                Route::patch('/{usuarioId}', [UsuarioController::class, 'update'])
                    ->whereNumber('usuarioId')
                    ->middleware('permissao:'.P::EQUIPE_GERENCIAR->value.','.P::CLIENTES_GERENCIAR->value);
            });

            // Log de auditoria: só o Dono.
            Route::get('/auditoria', [AuditoriaController::class, 'index'])
                ->middleware('permissao:'.P::AUDITORIA_VER->value);
        });
});
