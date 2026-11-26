<?php

declare(strict_types=1);

namespace App\Services\Midia;

use App\Exceptions\Midia\ArmazenamentoIndisponivelException;
use App\Exceptions\Midia\ArquivoInvalidoException;
use App\Repositories\Midia\Contracts\ArquivoAApagarRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Arquivo de empresa no bucket privado (guias, documentos): o tipo vem do
 * conteúdo, o nome no bucket é um UUID (nada do usuário no caminho) e a
 * leitura é só pelo download autenticado.
 *
 * Banco e bucket não têm transação em comum, então toda divergência possível
 * fica registrada em `arquivos_a_apagar` e é resolvida por nova tentativa:
 * - envio: a intenção é gravada ANTES do put(); se o registro de negócio não
 *   se confirmar (banco fora, rollback), o objeto vira lixo e é apagado depois
 *   do prazo de envio, mesmo que nem a limpeza imediata tenha funcionado;
 * - exclusão: a pendência entra na mesma transação que apaga o registro, e o
 *   objeto só é apagado depois do commit.
 */
final class ArquivoPrivado
{
    private const array EXTENSOES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** Folga para um envio em andamento confirmar o registro antes de o objeto ser tratado como lixo. */
    private const int PRAZO_ENVIO_MINUTOS = 60;

    /** A partir daqui a pendência é anunciada no log e no comando, e continua sendo tentada. */
    public const int TENTATIVAS_ALERTA = 5;

    private const int ESPERA_MAXIMA_MINUTOS = 24 * 60;

    public function __construct(private readonly ArquivoAApagarRepositoryInterface $pendencias) {}

    /**
     * Grava o arquivo. O chamador confirma com `confirmar()` dentro da transação
     * que cria o registro, ou chama `descartar()` se a criação falhar.
     *
     * Não chamar dentro de transação: a intenção precisa estar gravada antes do put().
     *
     * @param  list<string>  $tiposAceitos
     * @return array{caminho: string, tipo: string, tamanho: int}
     *
     * @throws ArquivoInvalidoException
     * @throws ArmazenamentoIndisponivelException
     */
    public function guardar(UploadedFile $arquivo, int $contaId, string $pasta, array $tiposAceitos): array
    {
        $tipo = (string) $arquivo->getMimeType();
        $conteudo = (string) $arquivo->getContent();

        // Segunda barreira, além do `mimetypes` do FormRequest: PDF tem de começar como PDF.
        if (!in_array($tipo, $tiposAceitos, true) || !isset(self::EXTENSOES[$tipo])
            || ($tipo === 'application/pdf' && !str_starts_with($conteudo, '%PDF-'))) {
            throw new ArquivoInvalidoException('O arquivo não é um PDF, JPEG ou PNG válido.');
        }

        $caminho = trim($pasta, '/').'/'.Str::uuid().'.'.self::EXTENSOES[$tipo];
        $this->pendencias->registrar($contaId, $caminho, 'envio', $this->agora()->addMinutes(self::PRAZO_ENVIO_MINUTOS));

        // O disco tem `throw => false`: falha volta como false, nunca como sucesso silencioso.
        if (!$this->disco()->put($caminho, $conteudo, ['ContentType' => $tipo])) {
            throw new ArmazenamentoIndisponivelException;
        }

        return ['caminho' => $caminho, 'tipo' => $tipo, 'tamanho' => strlen($conteudo)];
    }

    /** O registro de negócio foi criado: o objeto deixa de ser lixo. Chamar dentro da mesma transação. */
    public function confirmar(string $caminho): void
    {
        $this->pendencias->remover($caminho);
    }

    /**
     * A criação do registro falhou: tenta apagar já. Se nem isso der (banco ou
     * bucket fora), a intenção gravada antes do put() garante a limpeza depois.
     */
    public function descartar(string $caminho): void
    {
        try {
            $this->tentarApagar($caminho);
        } catch (\Throwable) {
            // Sem banco não há o que registrar agora; a intenção já está gravada.
        }
    }

    /**
     * Registra a exclusão na transação corrente e apaga o objeto só depois do commit.
     * Rollback desfaz a pendência junto com o registro, e o objeto continua lá.
     */
    public function agendarExclusao(int $contaId, string $caminho): void
    {
        $this->pendencias->registrar($contaId, $caminho, 'exclusao', $this->agora());
        DB::afterCommit(fn () => $this->descartar($caminho));
    }

    public function ler(string $caminho): ?string
    {
        return $this->disco()->get($caminho);
    }

    /**
     * Uma tentativa para cada pendência vencida (comando agendado).
     *
     * @return array{apagados: int, falhas: int}
     */
    public function processarPendentes(int $limite = 200): array
    {
        $resultado = ['apagados' => 0, 'falhas' => 0];
        foreach ($this->pendencias->vencidas($this->agora(), $limite) as $pendencia) {
            $this->tentarApagar($pendencia->caminho) ? $resultado['apagados']++ : $resultado['falhas']++;
        }

        return $resultado;
    }

    /** Apaga o objeto e encerra a pendência. Objeto já ausente conta como exclusão concluída. */
    private function tentarApagar(string $caminho): bool
    {
        $pendencia = $this->pendencias->buscar($caminho);
        if ($pendencia === null) {
            return true;
        }

        // Intenção de envio cujo registro existe: o confirmar() se perdeu, o objeto é legítimo.
        if ($pendencia->motivo === 'envio' && $this->pendencias->emUso($caminho)) {
            $this->pendencias->remover($caminho);

            return true;
        }

        // delete() de chave inexistente é sucesso no S3 e no disco local; falha de rede volta false.
        // Não usamos exists(): com o bucket fora ele também responde false e enganaria.
        try {
            $apagou = $this->disco()->delete($caminho);
            $erro = 'O armazenamento recusou a exclusão.';
        } catch (\Throwable $e) {
            $apagou = false;
            $erro = 'Falha no armazenamento: '.class_basename($e);
        }

        if ($apagou) {
            $this->pendencias->remover($caminho);

            return true;
        }

        $this->registrarFalha((int) $pendencia->id, (int) $pendencia->tentativas, $erro);

        return false;
    }

    /** Espera dobra a cada falha (5, 10, 20... minutos) até um dia: a pendência nunca some. */
    private function registrarFalha(int $id, int $tentativasAntes, string $erro): void
    {
        $espera = min(5 * (2 ** min($tentativasAntes, 10)), self::ESPERA_MAXIMA_MINUTOS);
        $tentativas = $this->pendencias->registrarFalha($id, $erro, $this->agora()->addMinutes($espera));

        if ($tentativas >= self::TENTATIVAS_ALERTA) {
            // Só o id da pendência: o caminho fica na tabela, fora do log.
            Log::warning('[ArquivoPrivado] Exclusão de arquivo falhando repetidamente', ['pendencia' => $id, 'tentativas' => $tentativas]);
        }
    }

    private function disco(): Filesystem
    {
        return Storage::disk(MidiaService::disco());
    }

    private function agora(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}
