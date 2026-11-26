<?php

declare(strict_types=1);

namespace App\Services\Guia;

use App\Data\Guia\SalvarGuiaData;
use App\Exceptions\Guia\GuiaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Repositories\Guia\Contracts\GuiaRepositoryInterface;
use App\Services\Midia\ArquivoPrivado;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Guias de imposto (ESPECIFICACAO M6, §7.5). */
final readonly class GuiaService
{
    private const int LIMITE_LISTA = 200;

    public function __construct(
        private GuiaRepositoryInterface $guias,
        private EmpresaRepositoryInterface $empresas,
        private ArquivoPrivado $arquivos,
    ) {}

    /**
     * Guias das empresas que a pessoa vê (T14, painéis).
     *
     * @param  array{situacao?: ?string, empresaId?: ?int, ano?: ?int}  $filtros
     * @return Collection<int, Guia>
     */
    public function listarVisiveis(User $usuario, array $filtros): Collection
    {
        return $this->guias->listar($this->empresas->idsVisiveis($usuario), $filtros, $this->hoje(), self::LIMITE_LISTA);
    }

    public function criar(User $autor, Empresa $empresa, SalvarGuiaData $dados, UploadedFile $arquivo): Guia
    {
        $guardado = $this->arquivos->guardar($arquivo, $empresa->conta_id, "contas/{$empresa->conta_id}/empresas/{$empresa->id}/guias", ['application/pdf']);

        try {
            return DB::transaction(fn (): Guia => $this->registrar($autor, $empresa, $dados, $guardado['caminho']));
        } catch (\Throwable $e) {
            // Sem registro no banco, o PDF não fica órfão no bucket (ArquivoPrivado::descartar).
            $this->arquivos->descartar($guardado['caminho']);

            throw $e;
        }
    }

    private function registrar(User $autor, Empresa $empresa, SalvarGuiaData $dados, string $caminho): Guia
    {
        $guia = $this->guias->criar([
            'conta_id' => $empresa->conta_id,
            'empresa_id' => $empresa->id,
            'tipo' => $dados->tipo,
            'competencia' => $dados->competencia->toDateString(),
            'vencimento' => $dados->vencimento->toDateString(),
            'valor' => $dados->valor,
            'codigo_barras' => $dados->codigoBarras,
            'arquivo_caminho' => $caminho,
            'enviada_por' => $autor->id,
        ]);
        $this->arquivos->confirmar($caminho);

        return $guia;
    }

    public function marcarPaga(User $autor, Empresa $empresa, int $id, ?CarbonImmutable $pagaEm): Guia
    {
        $guia = $this->guias->buscarDaEmpresa($empresa, $id);

        return $this->guias->atualizar($guia, ['paga_em' => ($pagaEm ?? $this->hoje())->toDateString(), 'paga_por' => $autor->id]);
    }

    /** Erro acontece: quem pode marcar também desfaz (§7.5). Fica na auditoria. */
    public function desfazerPagamento(Empresa $empresa, int $id): Guia
    {
        return $this->guias->atualizar($this->guias->buscarDaEmpresa($empresa, $id), ['paga_em' => null, 'paga_por' => null]);
    }

    public function excluir(Empresa $empresa, int $id): void
    {
        $guia = $this->guias->buscarDaEmpresa($empresa, $id);
        // A pendência entra na mesma transação; o objeto só sai do bucket depois do commit.
        DB::transaction(function () use ($guia): void {
            $this->guias->excluir($guia);
            $this->arquivos->agendarExclusao($guia->conta_id, $guia->arquivo_caminho);
        });
    }

    /**
     * @return array{conteudo: string, nomeArquivo: string}
     *
     * @throws GuiaNaoEncontradaException
     */
    public function arquivo(Empresa $empresa, int $id): array
    {
        $guia = $this->guias->buscarDaEmpresa($empresa, $id);

        return [
            'conteudo' => $this->arquivos->ler($guia->arquivo_caminho) ?? throw new GuiaNaoEncontradaException,
            'nomeArquivo' => "{$guia->tipo->value}-{$guia->competencia->format('Y-m')}.pdf",
        ];
    }

    private function hoje(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('app.timezone'))->startOfDay();
    }
}
