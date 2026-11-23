<?php

declare(strict_types=1);

namespace App\Data\Usuario;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

/**
 * Campos nulos = não alterar.
 */
class AtualizarUsuarioData extends Data
{
    public function __construct(
        public readonly ?PapelEnum $papel = null,
        public readonly ?StatusUsuarioEnum $status = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            papel: $request->filled('papel') ? PapelEnum::from((string) $request->input('papel')) : null,
            status: $request->filled('status') ? StatusUsuarioEnum::from((string) $request->input('status')) : null,
        );
    }
}
