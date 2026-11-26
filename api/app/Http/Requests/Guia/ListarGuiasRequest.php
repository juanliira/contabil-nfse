<?php

declare(strict_types=1);

namespace App\Http\Requests\Guia;

use App\Enums\Guia\SituacaoGuiaEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarGuiasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'situacao' => ['nullable', Rule::in(array_map(fn (SituacaoGuiaEnum $s) => $s->value, SituacaoGuiaEnum::cases()))],
            'empresaId' => ['nullable', 'integer', 'min:1'],
            'ano' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ];
    }
}
