<?php

declare(strict_types=1);

namespace App\Http\Requests\Usuario;

use App\Enums\Usuario\StatusUsuarioEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'busca' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusUsuarioEnum::valores())],
            'tipo' => ['nullable', Rule::in(TipoUsuarioEnum::valores())],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
