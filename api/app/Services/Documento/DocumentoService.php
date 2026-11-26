<?php

declare(strict_types=1);

namespace App\Services\Documento;

use App\Enums\Guia\CategoriaDocumentoEnum;
use App\Exceptions\Documento\DocumentoNaoEncontradoException;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Documento\Contracts\DocumentoRepositoryInterface;
use App\Services\Midia\ArquivoPrivado;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Documentos da empresa e recibos de pró-labore (ESPECIFICACAO M7, §7.5). */
final readonly class DocumentoService
{
    private const array TIPOS = ['application/pdf', 'image/jpeg', 'image/png'];

    public function __construct(
        private DocumentoRepositoryInterface $documentos,
        private ArquivoPrivado $arquivos,
    ) {}

    /**
     * @param  array{categoria?: ?string, ano?: ?int}  $filtros
     * @return Collection<int, Documento>
     */
    public function listar(Empresa $empresa, array $filtros): Collection
    {
        return $this->documentos->listar($empresa, $filtros);
    }

    public function criar(User $autor, Empresa $empresa, CategoriaDocumentoEnum $categoria, string $nome, ?CarbonImmutable $competencia, UploadedFile $arquivo): Documento
    {
        $guardado = $this->arquivos->guardar($arquivo, $empresa->conta_id, "contas/{$empresa->conta_id}/empresas/{$empresa->id}/documentos", self::TIPOS);

        try {
            return DB::transaction(function () use ($autor, $empresa, $categoria, $nome, $competencia, $guardado): Documento {
                $documento = $this->documentos->criar([
                    'conta_id' => $empresa->conta_id,
                    'empresa_id' => $empresa->id,
                    'categoria' => $categoria,
                    'nome' => $nome,
                    'competencia' => $competencia?->toDateString(),
                    'arquivo_caminho' => $guardado['caminho'],
                    'tipo_arquivo' => $guardado['tipo'],
                    'tamanho' => $guardado['tamanho'],
                    'enviado_por' => $autor->id,
                ]);
                $this->arquivos->confirmar($guardado['caminho']);

                return $documento;
            });
        } catch (\Throwable $e) {
            $this->arquivos->descartar($guardado['caminho']);

            throw $e;
        }
    }

    public function excluir(Empresa $empresa, int $id): void
    {
        $documento = $this->documentos->buscarDaEmpresa($empresa, $id);
        DB::transaction(function () use ($documento): void {
            $this->documentos->excluir($documento);
            $this->arquivos->agendarExclusao($documento->conta_id, $documento->arquivo_caminho);
        });
    }

    /**
     * @return array{conteudo: string, nomeArquivo: string, tipo: string}
     *
     * @throws DocumentoNaoEncontradoException
     */
    public function arquivo(Empresa $empresa, int $id): array
    {
        $documento = $this->documentos->buscarDaEmpresa($empresa, $id);
        $extensao = pathinfo($documento->arquivo_caminho, PATHINFO_EXTENSION);
        $base = $documento->categoria->value.($documento->competencia ? '-'.$documento->competencia->format('Y-m') : '').'-'.$documento->id;

        return [
            'conteudo' => $this->arquivos->ler($documento->arquivo_caminho) ?? throw new DocumentoNaoEncontradoException,
            'nomeArquivo' => "{$base}.{$extensao}",
            'tipo' => $documento->tipo_arquivo,
        ];
    }
}
