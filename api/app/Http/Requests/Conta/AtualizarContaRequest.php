<?php

declare(strict_types=1);

namespace App\Http\Requests\Conta;

use Illuminate\Foundation\Http\FormRequest;

class AtualizarContaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'cnpj' => ['nullable', 'string', 'cnpj'],
            'email' => ['nullable', 'email', 'max:190'],
            'telefone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
