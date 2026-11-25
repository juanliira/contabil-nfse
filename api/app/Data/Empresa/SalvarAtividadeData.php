<?php

declare(strict_types=1);

namespace App\Data\Empresa;

use App\Services\Fiscal\CatalogoFiscal;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class SalvarAtividadeData extends Data
{
    public function __construct(
        public readonly string $codigoTributacaoNacional,
        public readonly string $itemListaServico,
        public readonly ?string $cnae,
        public readonly ?string $nbs,
        public readonly string $descricao,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $digitos = fn ($v): ?string => ($d = preg_replace('/\D/', '', (string) $v)) !== '' ? $d : null;
        // O item vem do catálogo pelo código (a validação já garantiu que existe).
        $codigo = $digitos($request->validated('codigoTributacaoNacional')) ?? '';
        $item = str_replace('.', '', (string) (app(CatalogoFiscal::class)->servico($codigo)['item'] ?? ''));

        return new self(
            codigoTributacaoNacional: $digitos($request->validated('codigoTributacaoNacional')) ?? '',
            // Sempre no formato da LC 116: "01.04".
            itemListaServico: substr($item, 0, 2).'.'.substr($item, 2, 2),
            cnae: $digitos($request->validated('cnae')),
            nbs: $digitos($request->validated('nbs')),
            descricao: trim((string) $request->validated('descricao')),
        );
    }
}
