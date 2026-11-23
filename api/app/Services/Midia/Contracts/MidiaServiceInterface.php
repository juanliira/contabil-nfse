<?php

declare(strict_types=1);

namespace App\Services\Midia\Contracts;

use Illuminate\Http\UploadedFile;

interface MidiaServiceInterface
{
    /** Salva no disco de mídia e devolve o caminho relativo. */
    public function salvar(UploadedFile $arquivo, string $pasta): string;

    /**
     * Salva uma imagem reduzida para no máximo `$ladoMaximo` px no lado maior
     * (controla o custo de armazenamento) e devolve o caminho relativo.
     */
    public function salvarImagem(UploadedFile $arquivo, string $pasta, int $ladoMaximo): string;

    /** Copia um arquivo já salvo para outra pasta e devolve o novo caminho (null se não existir). */
    public function copiar(?string $caminho, string $pasta): ?string;

    public function remover(?string $caminho): void;

    /**
     * URL que o navegador consegue abrir: rota assinada da própria API
     * (o MinIO fica dentro da rede do Docker e não é exposto ao cliente).
     */
    public function url(string $caminho): string;
}
