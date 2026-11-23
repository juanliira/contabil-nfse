<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ReautenticarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'senha' => ['required', 'string'],
            // Obrigatório só para quem tem duas etapas; o service confere.
            'codigo' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['codigo' => 'código'];
    }
}
