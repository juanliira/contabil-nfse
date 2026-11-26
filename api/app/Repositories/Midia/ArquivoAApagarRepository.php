<?php

declare(strict_types=1);

namespace App\Repositories\Midia;

use App\Repositories\Midia\Contracts\ArquivoAApagarRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ArquivoAApagarRepository implements ArquivoAApagarRepositoryInterface
{
    private const string TABELA = 'arquivos_a_apagar';

    public function registrar(int $contaId, string $caminho, string $motivo, CarbonImmutable $apagarAPartirDe): void
    {
        $agora = CarbonImmutable::now();
        DB::table(self::TABELA)->upsert(
            [[
                'conta_id' => $contaId,
                'caminho' => $caminho,
                'motivo' => $motivo,
                'apagar_a_partir_de' => $apagarAPartirDe,
                'proxima_tentativa_em' => $apagarAPartirDe,
                'tentativas' => 0,
                'ultimo_erro' => null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]],
            ['caminho'],
            ['motivo', 'apagar_a_partir_de', 'proxima_tentativa_em', 'tentativas', 'ultimo_erro', 'updated_at'],
        );
    }

    public function remover(string $caminho): void
    {
        DB::table(self::TABELA)->where('caminho', $caminho)->delete();
    }

    public function buscar(string $caminho): ?object
    {
        return DB::table(self::TABELA)->where('caminho', $caminho)->first(['id', 'caminho', 'motivo', 'tentativas']);
    }

    public function vencidas(CarbonImmutable $agora, int $limite): Collection
    {
        return DB::table(self::TABELA)
            ->where('apagar_a_partir_de', '<=', $agora)
            ->where('proxima_tentativa_em', '<=', $agora)
            ->orderBy('proxima_tentativa_em')
            ->limit($limite)
            ->get(['id', 'caminho', 'motivo', 'tentativas']);
    }

    public function registrarFalha(int $id, string $erro, CarbonImmutable $proximaTentativa): int
    {
        DB::table(self::TABELA)->where('id', $id)->update([
            'tentativas' => DB::raw('tentativas + 1'),
            'ultimo_erro' => mb_substr($erro, 0, 200),
            'proxima_tentativa_em' => $proximaTentativa,
            'updated_at' => CarbonImmutable::now(),
        ]);

        return (int) DB::table(self::TABELA)->where('id', $id)->value('tentativas');
    }

    public function emUso(string $caminho): bool
    {
        return DB::table('guias')->where('arquivo_caminho', $caminho)->exists()
            || DB::table('documentos')->where('arquivo_caminho', $caminho)->exists();
    }

    public function comFalhasRepetidas(int $tentativasMinimas): Collection
    {
        return DB::table(self::TABELA)
            ->where('tentativas', '>=', $tentativasMinimas)
            ->orderBy('id')
            ->get(['id', 'conta_id', 'caminho', 'motivo', 'tentativas', 'ultimo_erro', 'proxima_tentativa_em']);
    }
}
