<?php

declare(strict_types=1);

namespace App\Data\Conta;

use App\Support\Fiscal\Cnpj;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class CadastrarContaData extends Data
{
    public function __construct(
        public readonly string $nomeConta,
        public readonly ?string $cnpj,
        public readonly string $nome,
        public readonly string $email,
        public readonly ?string $telefone,
        #[\SensitiveParameter] public readonly string $senha,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            nomeConta: trim((string) $request->input('nomeConta')),
            cnpj: Cnpj::limpar($request->input('cnpj')),
            nome: trim((string) $request->input('nome')),
            email: mb_strtolower(trim((string) $request->input('email'))),
            telefone: self::soDigitos($request->input('telefone')),
            senha: (string) $request->input('senha'),
        );
    }

    private static function soDigitos(mixed $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);

        return $digitos !== '' ? $digitos : null;
    }
}
