<?php

namespace Database\Factories;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Empresa\AnexoSimplesEnum;
use App\Enums\Empresa\RegimeTributarioEnum;
use App\Models\Conta;
use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition(): array
    {
        return [
            'conta_id' => Conta::factory(),
            'cnpj' => self::cnpjValido(),
            'razao_social' => mb_strtoupper(fake()->lastName()).' TECNOLOGIA LTDA',
            'nome_fantasia' => null,
            'inscricao_municipal' => (string) fake()->numberBetween(100000, 999999),
            'municipio_ibge' => '3550308',
            'municipio_nome' => 'São Paulo',
            'uf' => 'SP',
            'regime' => RegimeTributarioEnum::SIMPLES_ME_EPP,
            'anexo_simples' => AnexoSimplesEnum::III,
            'receita_inicial_12m' => '0.00',
            'serie_dps' => '1',
            'ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO_RESTRITA,
            'emails_padrao' => [],
            'ativa' => true,
        ];
    }

    /** CNPJ com dígitos verificadores corretos (a validação do Request confere). */
    public static function cnpjValido(): string
    {
        $base = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT).'0001';
        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $pesos) {
            $soma = 0;
            foreach ($pesos as $i => $peso) {
                $soma += (int) $base[$i] * $peso;
            }
            $resto = $soma % 11;
            $base .= $resto < 2 ? '0' : (string) (11 - $resto);
        }

        return $base;
    }
}
