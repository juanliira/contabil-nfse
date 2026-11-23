<?php

declare(strict_types=1);

namespace App\Data\Empresa;

use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class SalvarTextoDescricaoData extends Data
{
    public function __construct(
        public readonly string $titulo,
        public readonly string $texto,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            titulo: trim((string) $request->validated('titulo')),
            texto: trim((string) $request->validated('texto')),
        );
    }
}
