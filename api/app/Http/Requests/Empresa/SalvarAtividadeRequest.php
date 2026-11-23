<?php

declare(strict_types=1);

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class SalvarAtividadeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Aceita os códigos com ou sem pontuação ("01.04.01", "6201-5/01"). */
    protected function prepareForValidation(): void
    {
        $digitos = fn ($v) => is_string($v) ? preg_replace('/\D/', '', $v) : $v;

        // "1.04" é o mesmo item que "01.04" (a LC 116 às vezes aparece sem o zero).
        $item = $this->input('itemListaServico');
        if (is_string($item) && preg_match('/^\s*(\d{1,2})\.(\d{2})\s*$/', $item, $m) === 1) {
            $item = str_pad($m[1], 2, '0', STR_PAD_LEFT).$m[2];
        }

        $this->merge([
            'codigoTributacaoNacional' => $digitos($this->input('codigoTributacaoNacional')),
            'itemListaServico' => $digitos($item),
            'cnae' => $digitos($this->input('cnae')),
            'nbs' => $digitos($this->input('nbs')),
        ]);
    }

    public function rules(): array
    {
        return [
            'codigoTributacaoNacional' => ['required', 'digits:6'],
            'itemListaServico' => ['required', 'digits:4'],
            'cnae' => ['nullable', 'digits:7'],
            'nbs' => ['nullable', 'digits:9'],
            'descricao' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'codigoTributacaoNacional' => 'código de tributação nacional',
            'itemListaServico' => 'item da lista de serviços',
            'cnae' => 'CNAE',
            'nbs' => 'NBS',
            'descricao' => 'descrição',
        ];
    }
}
