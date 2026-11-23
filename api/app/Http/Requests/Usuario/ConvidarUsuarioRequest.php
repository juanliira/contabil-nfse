<?php

declare(strict_types=1);

namespace App\Http\Requests\Usuario;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvidarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'papel' => ['required', Rule::in(PapelEnum::atribuiveis())],
            'telefone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
