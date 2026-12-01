<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

use App\Support\Fiscal\Cnpj;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedido de emissão (ESPECIFICACAO M4 e §7.4). Limites de tamanho iguais aos do
 * leiaute da DPS (XSD v1.01). `referencia` vem do front ao abrir a tela (RN3).
 */
class EmitirNotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $digitos = fn ($v) => is_string($v) ? preg_replace('/\D/', '', $v) : $v;
        $tomador = $this->input('tomador');

        if (is_array($tomador)) {
            // CNPJ pode ter letras (A13): limpa a máscara sem apagá-las.
            $tomador['documento'] = is_string($tomador['documento'] ?? null) ? Cnpj::limpar($tomador['documento']) : ($tomador['documento'] ?? null);
            if (is_array($tomador['endereco'] ?? null)) {
                $tomador['endereco']['cep'] = $digitos($tomador['endereco']['cep'] ?? null);
            }
            $this->merge(['tomador' => $tomador]);
        }

        $obra = $this->input('obra');
        if (is_array($obra)) {
            $obra['cno'] = $digitos($obra['cno'] ?? null) ?: null;
            if (is_array($obra['endereco'] ?? null)) {
                $obra['endereco']['cep'] = $digitos($obra['endereco']['cep'] ?? null);
            }
            $this->merge(['obra' => $obra]);
        }
    }

    public function rules(): array
    {
        $endereco = fn (string $base): array => [
            "{$base}" => ['nullable', 'array'],
            "{$base}.municipioIbge" => ["required_with:{$base}", 'digits:7'],
            "{$base}.cep" => ["required_with:{$base}", 'digits:8'],
            "{$base}.logradouro" => ["required_with:{$base}", 'string', 'max:255'],
            "{$base}.numero" => ['nullable', 'string', 'max:60'],
            "{$base}.bairro" => ["required_with:{$base}", 'string', 'max:60'],
            "{$base}.complemento" => ['nullable', 'string', 'max:156'],
        ];

        return [
            'referencia' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9:_-]+$/', 'not_regex:/^agendamento:/'],
            'tomador' => ['nullable', 'array'],
            'tomador.documento' => ['required_with:tomador', 'string', 'cpf_ou_cnpj'],
            'tomador.nome' => ['required_with:tomador', 'string', 'max:300'],
            'tomador.email' => ['nullable', 'email', 'max:80'],
            ...$endereco('tomador.endereco'),
            'atividadeId' => ['nullable', 'integer'],
            'valor' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'descricao' => ['required', 'string', 'max:2000', 'not_regex:/^\s*$/'],
            'competencia' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'issRetido' => ['boolean'],
            'municipioPrestacaoIbge' => ['nullable', 'digits:7'],
            'obra' => ['nullable', 'array'],
            'obra.cno' => ['nullable', 'string', 'max:30'],
            ...$endereco('obra.endereco'),
        ];
    }

    public function attributes(): array
    {
        return [
            'referencia' => 'referência do pedido',
            'tomador.documento' => 'CPF ou CNPJ do tomador',
            'tomador.nome' => 'nome do tomador',
            'tomador.email' => 'e-mail do tomador',
            'valor' => 'valor',
            'descricao' => 'descrição do serviço',
            'competencia' => 'competência',
            'obra.cno' => 'CNO da obra',
        ];
    }
}
