<?php

declare(strict_types=1);

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

/** A lista enviada é a final: quem não está nela deixa de ver a empresa. */
class DefinirClientesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'usuarioIds' => ['present', 'array', 'max:20'],
            'usuarioIds.*' => ['integer', 'min:1'],
        ];
    }
}
