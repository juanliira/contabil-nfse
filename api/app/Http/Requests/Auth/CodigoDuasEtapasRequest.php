<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** Código de 6 dígitos do autenticador ou código de recuperação (XXXXX-XXXXX). */
class CodigoDuasEtapasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['codigo' => 'código'];
    }
}
