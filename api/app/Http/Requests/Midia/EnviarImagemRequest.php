<?php

declare(strict_types=1);

namespace App\Http\Requests\Midia;

use Illuminate\Foundation\Http\FormRequest;

/** Capa e logos. `mimetypes` confere o conteúdo; SVG fica de fora (pode carregar script). */
class EnviarImagemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'arquivo' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ];
    }
}
