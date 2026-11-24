<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Models\Empresa;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Numeração da DPS por empresa (RN2): sequencial, sem buraco por concorrência e
 * sem repetir. Número reservado e não usado não volta: a Sefin aceita lacuna,
 * mas não aceita o mesmo número duas vezes (E0014).
 */
final readonly class NumeracaoDps
{
    public function __construct(private EmpresaRepositoryInterface $empresas) {}

    /** @return array{serie: string, numero: int} */
    public function reservar(Empresa $empresa): array
    {
        return DB::transaction(fn (): array => $this->empresas->reservarNumeroDps($empresa));
    }
}
