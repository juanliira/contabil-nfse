<?php

declare(strict_types=1);

namespace App\Data\Conta;

use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class AtualizarContaData extends Data
{
    public function __construct(
        public readonly string $nome,
        public readonly ?string $cnpj,
        public readonly ?string $email,
        public readonly ?string $telefone,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            nome: trim((string) $request->validated('nome')),
            cnpj: self::soDigitos($request->validated('cnpj')),
            email: $request->filled('email') ? mb_strtolower(trim((string) $request->validated('email'))) : null,
            telefone: self::soDigitos($request->validated('telefone')),
        );
    }

    private static function soDigitos(mixed $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);

        return $digitos !== '' ? $digitos : null;
    }
}
