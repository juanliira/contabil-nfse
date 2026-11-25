<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class ContextoEmissao
{
    private array $chave;

    public function __construct(int $empresa, string $cnpj, string $municipio, AmbienteEmissaoEnum $ambiente)
    {
        $this->chave = ['empresa_id' => $empresa, 'cnpj' => $cnpj, 'municipio' => $municipio, 'ambiente' => $ambiente->value];
    }

    public function buscar(): ?object
    {
        return DB::table('contextos_emissao')->where($this->chave)->first();
    }

    public function convenioVigente(): ?bool
    {
        $registro = $this->buscar();
        $validade = (int) config('nfse.convenio_validade_dias', 7);
        if ($registro?->convenio_consultado_em === null
            || !CarbonImmutable::parse($registro->convenio_consultado_em)->greaterThan(now()->subDays($validade))) {
            return null;
        }

        return $registro->convenio;
    }

    public function guardar(array $dados): void
    {
        DB::table('contextos_emissao')->upsert([$this->chave + $dados], array_keys($this->chave), array_keys($dados));
    }
}
