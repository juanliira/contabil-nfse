<?php

declare(strict_types=1);

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Certificado\EnviarCertificadoRequest;
use App\Http\Resources\Empresa\CertificadoResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Certificado A1 da empresa (ESPECIFICACAO §8, RN12). */
class CertificadoController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly CertificadoServiceInterface $certificadoService,
    ) {}

    public function show(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $certificado = $this->certificadoService->ativo($empresa);

        return ApiResponseFactory::success(
            dados: $certificado ? CertificadoResource::make($certificado) : null,
            mensagem: $certificado ? 'Certificado da empresa.' : 'A empresa ainda não tem certificado.',
        );
    }

    public function store(EnviarCertificadoRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $certificado = $this->certificadoService->enviar(
            autor: $request->user(),
            empresa: $empresa,
            arquivo: $request->file('arquivo'),
            senha: (string) $request->input('senha'),
        );

        return ApiResponseFactory::success(dados: CertificadoResource::make($certificado), mensagem: 'Certificado salvo.', statusCode: Response::HTTP_CREATED);
    }

    public function revelarSenha(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(
            dados: ['senha' => $this->certificadoService->revelarSenha($request->user(), $empresa)],
            mensagem: 'Senha do certificado.',
        )->header('Cache-Control', 'no-store, private');
    }

    public function baixar(Request $request, string $contaExternalId, int $empresaId): Response
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['conteudo' => $conteudo, 'nomeArquivo' => $nome] = $this->certificadoService->baixar($request->user(), $empresa);

        // Direto na resposta: o arquivo em claro nunca é gravado em disco nem em cache.
        return response($conteudo, Response::HTTP_OK, [
            'Content-Type' => 'application/x-pkcs12',
            'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
