<?php

declare(strict_types=1);

namespace App\Http\Requests\Guia;

use Illuminate\Foundation\Http\FormRequest;

class MarcarGuiaPagaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['pagaEm' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    public function attributes(): array
    {
        return ['pagaEm' => 'data do pagamento'];
    }
}
