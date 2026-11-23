<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Cadastro público do escritório e do Dono (tela de cadastro). */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomeConta' => ['required', 'string', 'max:150'],
            'cnpj' => ['nullable', 'string', 'cnpj'],
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'senha' => ['required', 'confirmed', Password::min(8)],
            'aceiteTermos' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return ['nomeConta' => 'nome do escritório'];
    }

    public function messages(): array
    {
        return ['aceiteTermos.accepted' => 'Para criar a conta, aceite os Termos de Uso e a Política de Privacidade.'];
    }
}
