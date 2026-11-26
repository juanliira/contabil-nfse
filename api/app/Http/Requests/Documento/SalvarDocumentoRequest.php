<?php

declare(strict_types=1);

namespace App\Http\Requests\Documento;

use App\Enums\Guia\CategoriaDocumentoEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Documento da empresa ou recibo de pró-labore (§7.5): tipo conferido pelo conteúdo. */
class SalvarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoria' => ['required', Rule::in(CategoriaDocumentoEnum::valores())],
            'nome' => ['required', 'string', 'max:150'],
            // Pró-labore é por mês: sem competência não dá para achar o recibo depois.
            'competencia' => ['nullable', 'date_format:Y-m', Rule::requiredIf($this->input('categoria') === CategoriaDocumentoEnum::PRO_LABORE->value)],
            'arquivo' => ['required', 'file', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return ['categoria' => 'categoria', 'nome' => 'nome do documento', 'competencia' => 'competência', 'arquivo' => 'arquivo'];
    }
}
