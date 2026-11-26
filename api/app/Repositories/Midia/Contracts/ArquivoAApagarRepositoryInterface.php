<?php

declare(strict_types=1);

namespace App\Repositories\Midia\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Pendências de exclusão de objetos do bucket (tabela `arquivos_a_apagar`). */
interface ArquivoAApagarRepositoryInterface
{
    public function registrar(int $contaId, string $caminho, string $motivo, CarbonImmutable $apagarAPartirDe): void;

    public function remover(string $caminho): void;

    /** @return object{id: int, caminho: string, motivo: string, tentativas: int}|null */
    public function buscar(string $caminho): ?object;

    /** @return Collection<int, object{id: int, caminho: string, motivo: string, tentativas: int}> */
    public function vencidas(CarbonImmutable $agora, int $limite): Collection;

    public function registrarFalha(int $id, string $erro, CarbonImmutable $proximaTentativa): int;

    /** Algum registro de guia ou documento ainda aponta para o objeto. */
    public function emUso(string $caminho): bool;

    /** @return Collection<int, object> */
    public function comFalhasRepetidas(int $tentativasMinimas): Collection;
}
