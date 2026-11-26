<?php

declare(strict_types=1);

namespace App\Http\Requests\Guia;

use App\Enums\Guia\TipoGuiaEnum;
use App\Support\Fiscal\CodigoBarrasGuia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Guia que o escritório sobe (§7.5): o PDF é obrigatório e conferido pelo conteúdo. */
class SalvarGuiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(TipoGuiaEnum::valores())],
            'competencia' => ['required', 'date_format:Y-m'],
            'vencimento' => ['required', 'date_format:Y-m-d'],
            'valor' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'codigoBarras' => ['nullable', 'string', 'max:80'],
            'arquivo' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v): void {
            // Lista ou número no lugar do texto já cai na regra `string`; aqui não pode virar 500.
            $bruto = $this->input('codigoBarras');
            $codigo = is_string($bruto) ? CodigoBarrasGuia::normalizar($bruto) : null;
            if ($codigo !== null && !CodigoBarrasGuia::formatoValido($codigo)) {
                $v->errors()->add('codigoBarras', 'O código tem de ter 44, 47 ou 48 dígitos (código de barras, boleto ou linha de arrecadação).');
            }
        }];
    }

    public function attributes(): array
    {
        return ['tipo' => 'tipo da guia', 'competencia' => 'competência', 'vencimento' => 'vencimento', 'valor' => 'valor', 'codigoBarras' => 'código de barras', 'arquivo' => 'PDF da guia'];
    }
}
