<?php

declare(strict_types=1);

namespace App\Data\Usuario;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class ConvidarUsuarioData extends Data
{
    public function __construct(
        public readonly string $nome,
        public readonly string $email,
        public readonly PapelEnum $papel,
        public readonly ?string $telefone,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            nome: trim((string) $request->input('nome')),
            email: mb_strtolower(trim((string) $request->input('email'))),
            papel: PapelEnum::from((string) $request->input('papel')),
            telefone: $request->filled('telefone') ? preg_replace('/\D/', '', (string) $request->input('telefone')) : null,
        );
    }
}
