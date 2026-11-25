<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

use Illuminate\Foundation\Http\FormRequest;

class EstimarNotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'valor' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'competencia' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
