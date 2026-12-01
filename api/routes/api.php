<?php

use App\Enums\Permissao\PermissoesEnum as P;
use App\Http\Controllers\Auditoria\AuditoriaController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\DuasEtapasController;
use App\Http\Controllers\Conta\ContaController;
use App\Http\Controllers\Documento\DocumentoController;
use App\Http\Controllers\Empresa\AtividadeController;
use App\Http\Controllers\Empresa\CertificadoController;
use App\Http\Controllers\Empresa\EmpresaController;
use App\Http\Controllers\Empresa\TextoDescricaoController;
use App\Http\Controllers\Fiscal\CatalogoFiscalController;
use App\Http\Controllers\Guia\GuiaController;
use App\Http\Controllers\Midia\MidiaController;
use App\Http\Controllers\Nota\AgendamentoNotaController;
use App\Http\Controllers\Nota\NotaFiscalController;
use App\Http\Controllers\Nota\ResumoNotasController;
use App\Http\Controllers\Painel\AtividadesRecentesController;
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
Route::post('/auth/convite', [AuthController::class, 'validarConvite'])->middleware('throttle:10,1');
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

            // Empresas (ESPECIFICACAO M2/M3). O recorte do cliente (só as vinculadas) é do service:
            // empresa fora do recorte responde 404.
            Route::get('/empresas', [EmpresaController::class, 'index'])
                ->middleware('permissao:'.P::EMPRESAS_VER->value);
            Route::post('/empresas', [EmpresaController::class, 'store'])
                ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
            Route::get('/empresas/consulta-cnpj/{cnpj}', [EmpresaController::class, 'consultarCnpj'])
                ->where('cnpj', '[0-9A-Za-z]{14}')
                ->middleware(['permissao:'.P::EMPRESAS_GERENCIAR->value, 'throttle:20,1']);

            // Catálogo fiscal oficial (Etapa 4B): quem configura empresas busca o serviço pelo nome.
            Route::get('/catalogo/servicos', [CatalogoFiscalController::class, 'servicos'])
                ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
            Route::get('/catalogo/servicos/{codigo}', [CatalogoFiscalController::class, 'servicoComNbs'])->where('codigo', '[0-9]{6}')
                ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);

            // T4: notas de todas as empresas que a pessoa vê (o recorte é do service).
            Route::get('/notas', [NotaFiscalController::class, 'indexConta'])
                ->middleware('permissao:'.P::NOTAS_VER->value);
            // Painel (M8): números das notas da carteira que a pessoa vê.
            Route::get('/notas/resumo', [ResumoNotasController::class, 'daCarteira'])
                ->middleware('permissao:'.P::NOTAS_VER->value);

            Route::get('/painel/atividades-recentes', AtividadesRecentesController::class)
                ->middleware('permissao:'.P::GUIAS_VER->value.','.P::DOCUMENTOS_VER->value);

            Route::get('/agendamentos', [AgendamentoNotaController::class, 'index'])
                ->middleware('permissao:'.P::NOTAS_VER->value);

            // Guias (M6, §7.5): de todas as empresas visíveis; o recorte é do service.
            Route::get('/guias', [GuiaController::class, 'index'])
                ->middleware('permissao:'.P::GUIAS_VER->value);

            Route::prefix('/empresas/{empresaId}')->whereNumber('empresaId')->group(function () {
                Route::get('/', [EmpresaController::class, 'show'])
                    ->middleware('permissao:'.P::EMPRESAS_VER->value);
                Route::put('/', [EmpresaController::class, 'update'])
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
                Route::patch('/ativa', [EmpresaController::class, 'ativa'])
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
                Route::put('/clientes', [EmpresaController::class, 'clientes'])
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);

                Route::get('/atividades', [AtividadeController::class, 'index'])
                    ->middleware('permissao:'.P::EMPRESAS_VER->value);
                Route::post('/atividades', [AtividadeController::class, 'store'])
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
                Route::put('/atividades/{atividadeId}', [AtividadeController::class, 'update'])->whereNumber('atividadeId')
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
                Route::delete('/atividades/{atividadeId}', [AtividadeController::class, 'destroy'])->whereNumber('atividadeId')
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);
                Route::post('/atividades/{atividadeId}/padrao', [AtividadeController::class, 'padrao'])->whereNumber('atividadeId')
                    ->middleware('permissao:'.P::EMPRESAS_GERENCIAR->value);

                Route::get('/textos', [TextoDescricaoController::class, 'index'])
                    ->middleware('permissao:'.P::EMPRESAS_VER->value);
                Route::post('/textos', [TextoDescricaoController::class, 'store'])
                    ->middleware('permissao:'.P::TEXTOS_GERENCIAR->value);
                Route::put('/textos/{textoId}', [TextoDescricaoController::class, 'update'])->whereNumber('textoId')
                    ->middleware('permissao:'.P::TEXTOS_GERENCIAR->value);
                Route::delete('/textos/{textoId}', [TextoDescricaoController::class, 'destroy'])->whereNumber('textoId')
                    ->middleware('permissao:'.P::TEXTOS_GERENCIAR->value);

                // Certificado A1 (§8). Ver a senha e baixar: reautenticação recente + limite no service (RN12).
                Route::get('/certificado', [CertificadoController::class, 'show'])
                    ->middleware('permissao:'.P::EMPRESAS_VER->value);
                // Trocar o A1 também é ação sensível (§4.1): confirmação recente, como cancelar nota.
                Route::post('/certificado', [CertificadoController::class, 'store'])
                    ->middleware(['permissao:'.P::CERTIFICADO_GERENCIAR->value, 'reautenticado', 'throttle:10,1']);
                Route::post('/certificado/revelar-senha', [CertificadoController::class, 'revelarSenha'])
                    ->middleware(['permissao:'.P::CERTIFICADO_REVELAR->value, 'reautenticado:explicita']);
                Route::get('/certificado/arquivo', [CertificadoController::class, 'baixar'])
                    ->middleware(['permissao:'.P::CERTIFICADO_BAIXAR->value, 'reautenticado:explicita']);

                // Notas (ESPECIFICACAO M4, §7.4). Emitir tem limite por pessoa contra abuso; a idempotência é a RN3.
                Route::get('/notas', [NotaFiscalController::class, 'index'])
                    ->middleware('permissao:'.P::NOTAS_VER->value);
                Route::post('/notas', [NotaFiscalController::class, 'store'])
                    ->middleware(['permissao:'.P::NOTAS_EMITIR->value, 'throttle:30,1']);
                Route::get('/notas/resumo', [ResumoNotasController::class, 'daEmpresa'])
                    ->middleware('permissao:'.P::NOTAS_VER->value);
                Route::get('/notas/zip', [NotaFiscalController::class, 'zip'])
                    ->middleware(['permissao:'.P::NOTAS_VER->value, 'throttle:6,1']);
                Route::get('/notas/estimativa', [NotaFiscalController::class, 'estimativa'])
                    ->middleware('permissao:'.P::NOTAS_EMITIR->value);
                Route::get('/notas/{notaId}', [NotaFiscalController::class, 'show'])->whereNumber('notaId')
                    ->middleware('permissao:'.P::NOTAS_VER->value);
                Route::get('/notas/{notaId}/xml', [NotaFiscalController::class, 'xml'])->whereNumber('notaId')
                    ->middleware('permissao:'.P::NOTAS_VER->value);
                // Cancelar e substituir são ações sensíveis: reautenticação recente (§4.1).
                Route::post('/notas/{notaId}/cancelar', [NotaFiscalController::class, 'cancelar'])->whereNumber('notaId')
                    ->middleware(['permissao:'.P::NOTAS_CANCELAR->value, 'reautenticado', 'throttle:10,1']);
                Route::post('/notas/{notaId}/substituir', [NotaFiscalController::class, 'substituir'])->whereNumber('notaId')
                    ->middleware(['permissao:'.P::NOTAS_CANCELAR->value, 'reautenticado', 'throttle:10,1']);
                Route::get('/notas/{notaId}/pdf', [NotaFiscalController::class, 'pdf'])->whereNumber('notaId')
                    ->middleware('permissao:'.P::NOTAS_VER->value);
                Route::post('/agendamentos', [AgendamentoNotaController::class, 'store'])
                    ->middleware(['permissao:'.P::NOTAS_EMITIR->value, 'reautenticado', 'throttle:30,1']);
                Route::patch('/agendamentos/{agendaId}', [AgendamentoNotaController::class, 'alterarPausa'])->whereNumber('agendaId')
                    ->middleware(['permissao:'.P::NOTAS_EMITIR->value, 'reautenticado', 'throttle:30,1']);
                Route::get('/documentos', [DocumentoController::class, 'index'])
                    ->middleware('permissao:'.P::DOCUMENTOS_VER->value);
                Route::post('/documentos', [DocumentoController::class, 'store'])
                    ->middleware(['permissao:'.P::DOCUMENTOS_GERENCIAR->value, 'throttle:30,1']);
                Route::get('/documentos/{documentoId}/arquivo', [DocumentoController::class, 'arquivo'])->whereNumber('documentoId')
                    ->middleware('permissao:'.P::DOCUMENTOS_VER->value);
                Route::delete('/documentos/{documentoId}', [DocumentoController::class, 'destroy'])->whereNumber('documentoId')
                    ->middleware('permissao:'.P::DOCUMENTOS_GERENCIAR->value);
                Route::post('/guias', [GuiaController::class, 'store'])
                    ->middleware(['permissao:'.P::GUIAS_GERENCIAR->value, 'throttle:30,1']);
                Route::get('/guias/{guiaId}/arquivo', [GuiaController::class, 'arquivo'])->whereNumber('guiaId')
                    ->middleware('permissao:'.P::GUIAS_VER->value);
                Route::post('/guias/{guiaId}/paga', [GuiaController::class, 'marcarPaga'])->whereNumber('guiaId')
                    ->middleware('permissao:'.P::GUIAS_PAGAR->value);
                Route::delete('/guias/{guiaId}/paga', [GuiaController::class, 'desfazerPagamento'])->whereNumber('guiaId')
                    ->middleware('permissao:'.P::GUIAS_PAGAR->value);
                Route::delete('/guias/{guiaId}', [GuiaController::class, 'destroy'])->whereNumber('guiaId')
                    ->middleware('permissao:'.P::GUIAS_GERENCIAR->value);
                Route::get('/tomadores/consulta-cnpj/{cnpj}', [NotaFiscalController::class, 'consultarCnpjTomador'])->where('cnpj', '[0-9A-Za-z]{14}')
                    ->middleware(['permissao:'.P::NOTAS_EMITIR->value, 'throttle:20,1']);
                Route::get('/tomadores', [NotaFiscalController::class, 'tomadores'])
                    ->middleware('permissao:'.P::NOTAS_EMITIR->value);
            });

            // Log de auditoria: só o Dono.
            Route::get('/auditoria', [AuditoriaController::class, 'index'])
                ->middleware('permissao:'.P::AUDITORIA_VER->value);
        });
});
