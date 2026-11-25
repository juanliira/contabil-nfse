<?php

declare(strict_types=1);

namespace App\Http\Requests\Empresa;

use App\Services\Fiscal\CatalogoFiscal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            // O item sai do próprio código (lista nacional); se vier, tem de bater com ele.
            'itemListaServico' => ['nullable', 'digits:4'],
            'cnae' => ['nullable', 'digits:7'],
            'nbs' => ['nullable', 'digits:9'],
            'descricao' => ['required', 'string', 'max:255'],
        ];
    }

    /** Confere contra o catálogo oficial (Etapa 4B) o que antes só a Sefin recusava. */
    public function after(): array
    {
        return [function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $catalogo = app(CatalogoFiscal::class);
            $codigo = (string) $this->input('codigoTributacaoNacional');
            $servico = $catalogo->servico($codigo);

            if ($servico === null) {
                $v->errors()->add('codigoTributacaoNacional', 'Este código não está na lista nacional de serviços da NFS-e. Busque o serviço pelo nome.');

                return;
            }

            $item = $this->input('itemListaServico');
            if (filled($item) && str_replace('.', '', $servico['item']) !== $item) {
                $v->errors()->add('itemListaServico', "O código {$codigo} é do item {$servico['item']} da LC 116.");
            }

            $nbs = (string) $this->input('nbs');
            if ($nbs !== '' && !$catalogo->nbsCombina($servico['item'], $nbs)) {
                $validos = array_column($catalogo->nbsDoItem($servico['item']), 'codigo');
                $v->errors()->add('nbs', $catalogo->nbsExiste($nbs)
                    ? "Este NBS não é do item {$servico['item']}. Os do item: ".implode(', ', $validos).'.'
                    : 'Este NBS não existe na tabela oficial (NBS 2.0).');
            }
        }];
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
