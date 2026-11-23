<?php

declare(strict_types=1);

namespace App\Http\Requests\Usuario;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'papel' => ['sometimes', Rule::in(PapelEnum::atribuiveis())],
            'status' => ['sometimes', Rule::in([StatusUsuarioEnum::ATIVO->value, StatusUsuarioEnum::INATIVO->value])],
        ];
    }
}
