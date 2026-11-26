<?php

declare(strict_types=1);

namespace App\Data\Guia;

use App\Enums\Guia\TipoGuiaEnum;
use App\Support\Fiscal\CodigoBarrasGuia;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class SalvarGuiaData extends Data
{
    public function __construct(
        public readonly TipoGuiaEnum $tipo,
        /** Primeiro dia do mês da competência. */
        public readonly CarbonImmutable $competencia,
        public readonly CarbonImmutable $vencimento,
        public readonly string $valor,
        public readonly ?string $codigoBarras,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        [$inteiro, $centavos] = array_pad(explode('.', (string) $request->validated('valor'), 2), 2, '');

        return new self(
            tipo: TipoGuiaEnum::from((string) $request->validated('tipo')),
            competencia: CarbonImmutable::parse($request->validated('competencia').'-01'),
            vencimento: CarbonImmutable::parse((string) $request->validated('vencimento')),
            valor: (ltrim($inteiro, '0') ?: '0').'.'.str_pad($centavos, 2, '0'),
            codigoBarras: CodigoBarrasGuia::normalizar($request->validated('codigoBarras')),
        );
    }
}
