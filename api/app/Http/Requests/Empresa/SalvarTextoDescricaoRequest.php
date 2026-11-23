<?php

declare(strict_types=1);

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class SalvarTextoDescricaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:80'],
            // Limite da descrição do serviço na DPS nacional.
            'texto' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['titulo' => 'título', 'texto' => 'texto'];
    }
}
