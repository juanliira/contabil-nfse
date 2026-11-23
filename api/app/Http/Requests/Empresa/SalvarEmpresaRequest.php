<?php

declare(strict_types=1);

namespace App\Http\Requests\Empresa;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Empresa\AnexoSimplesEnum;
use App\Support\UnidadesFederativas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $digitos = fn ($v) => is_string($v) ? preg_replace('/\D/', '', $v) : $v;
        $endereco = $this->input('endereco');

        $this->merge([
            'uf' => is_string($this->input('uf')) ? strtoupper(trim($this->input('uf'))) : $this->input('uf'),
            'municipioIbge' => $digitos($this->input('municipioIbge')),
            'endereco' => is_array($endereco) ? [...$endereco, 'cep' => $digitos($endereco['cep'] ?? null)] : $endereco,
        ]);
    }

    public function rules(): array
    {
        return [
            'cnpj' => ['required', 'string', 'cnpj'],
            'razaoSocial' => ['required', 'string', 'max:200'],
            'nomeFantasia' => ['nullable', 'string', 'max:200'],
            'inscricaoMunicipal' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-\/]+$/'],
            'municipioIbge' => ['nullable', 'digits:7'],
            'municipioNome' => ['nullable', 'string', 'max:100'],
            'uf' => ['nullable', Rule::in(UnidadesFederativas::SIGLAS)],
            'endereco' => ['nullable', 'array'],
            'endereco.logradouro' => ['nullable', 'string', 'max:150'],
            'endereco.numero' => ['nullable', 'string', 'max:20'],
            'endereco.complemento' => ['nullable', 'string', 'max:100'],
            'endereco.bairro' => ['nullable', 'string', 'max:100'],
            'endereco.cep' => ['nullable', 'digits:8'],
            'anexoSimples' => ['nullable', Rule::enum(AnexoSimplesEnum::class)],
            'receitaInicial12m' => ['nullable', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'serieDps' => ['nullable', 'regex:/^\d{1,5}$/'],
            'ambienteEmissao' => ['nullable', Rule::enum(AmbienteEmissaoEnum::class)],
            'emailsPadrao' => ['nullable', 'array', 'max:5'],
            'emailsPadrao.*' => ['email', 'max:190'],
        ];
    }

    public function attributes(): array
    {
        return [
            'razaoSocial' => 'razão social',
            'nomeFantasia' => 'nome fantasia',
            'inscricaoMunicipal' => 'inscrição municipal',
            'municipioIbge' => 'código IBGE do município',
            'anexoSimples' => 'anexo do Simples',
            'receitaInicial12m' => 'receita dos últimos 12 meses',
            'serieDps' => 'série da DPS',
            'ambienteEmissao' => 'ambiente de emissão',
            'emailsPadrao' => 'e-mails padrão',
            'emailsPadrao.*' => 'e-mail',
            'endereco.cep' => 'CEP',
        ];
    }
}
