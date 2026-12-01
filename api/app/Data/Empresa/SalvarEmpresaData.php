<?php

declare(strict_types=1);

namespace App\Data\Empresa;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Empresa\AnexoSimplesEnum;
use App\Support\Fiscal\Cnpj;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class SalvarEmpresaData extends Data
{
    /**
     * @param  array{logradouro: ?string, numero: ?string, complemento: ?string, bairro: ?string, cep: ?string}|null  $endereco
     * @param  list<string>  $emailsPadrao
     */
    public function __construct(
        public readonly string $cnpj,
        public readonly string $razaoSocial,
        public readonly ?string $nomeFantasia,
        public readonly ?string $inscricaoMunicipal,
        public readonly ?string $municipioIbge,
        public readonly ?string $municipioNome,
        public readonly ?string $uf,
        public readonly ?array $endereco,
        public readonly ?AnexoSimplesEnum $anexoSimples,
        public readonly string $receitaInicial12m,
        public readonly string $serieDps,
        public readonly AmbienteEmissaoEnum $ambienteEmissao,
        public readonly array $emailsPadrao,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $endereco = $request->validated('endereco');

        return new self(
            cnpj: Cnpj::limpar($request->validated('cnpj')) ?? '',
            razaoSocial: trim((string) $request->validated('razaoSocial')),
            nomeFantasia: self::textoOuNulo($request->validated('nomeFantasia')),
            inscricaoMunicipal: self::textoOuNulo($request->validated('inscricaoMunicipal')),
            municipioIbge: self::digitos($request->validated('municipioIbge')),
            municipioNome: self::textoOuNulo($request->validated('municipioNome')),
            uf: ($uf = self::textoOuNulo($request->validated('uf'))) !== null ? strtoupper($uf) : null,
            endereco: is_array($endereco) ? [
                'logradouro' => self::textoOuNulo($endereco['logradouro'] ?? null),
                'numero' => self::textoOuNulo($endereco['numero'] ?? null),
                'complemento' => self::textoOuNulo($endereco['complemento'] ?? null),
                'bairro' => self::textoOuNulo($endereco['bairro'] ?? null),
                'cep' => self::digitos($endereco['cep'] ?? null),
            ] : null,
            anexoSimples: ($anexo = $request->validated('anexoSimples')) ? AnexoSimplesEnum::from((string) $anexo) : null,
            receitaInicial12m: (string) ($request->validated('receitaInicial12m') ?? '0'),
            serieDps: (string) ($request->validated('serieDps') ?? '1'),
            ambienteEmissao: AmbienteEmissaoEnum::from((string) ($request->validated('ambienteEmissao') ?? AmbienteEmissaoEnum::PRODUCAO_RESTRITA->value)),
            emailsPadrao: array_values(array_unique(array_map(
                fn ($e) => mb_strtolower(trim((string) $e)),
                (array) ($request->validated('emailsPadrao') ?? []),
            ))),
        );
    }

    private static function digitos(mixed $valor): ?string
    {
        $d = preg_replace('/\D/', '', (string) $valor);

        return $d !== '' ? $d : null;
    }

    private static function textoOuNulo(mixed $valor): ?string
    {
        $t = trim((string) $valor);

        return $t !== '' ? $t : null;
    }
}
