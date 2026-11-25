<?php

declare(strict_types=1);

namespace App\Data\Nota;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Data;

class EmitirNotaData extends Data
{
    /**
     * @param  ?array{documento: string, nome: string, email: ?string, endereco: ?array<string, string|null>}  $tomador
     * @param  ?array{cno: ?string, endereco: ?array<string, string|null>}  $obra
     */
    public function __construct(
        public readonly string $referencia,
        public readonly ?array $tomador,
        public readonly ?int $atividadeId,
        public readonly string $valor,
        public readonly string $descricao,
        public readonly CarbonImmutable $competencia,
        public readonly bool $issRetido,
        public readonly ?array $obra,
        public readonly ?string $municipioPrestacaoIbge = null,
        public readonly ?int $agendamentoId = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $tomador = $request->validated('tomador');
        $obra = $request->validated('obra');

        return new self(
            referencia: (string) $request->validated('referencia'),
            tomador: $tomador === null ? null : [
                'documento' => (string) $tomador['documento'],
                'nome' => trim((string) $tomador['nome']),
                'email' => isset($tomador['email']) && $tomador['email'] !== '' ? mb_strtolower(trim((string) $tomador['email'])) : null,
                'endereco' => self::endereco($tomador['endereco'] ?? null),
            ],
            atividadeId: $request->validated('atividadeId') !== null ? (int) $request->validated('atividadeId') : null,
            valor: self::decimal((string) $request->validated('valor')),
            descricao: trim((string) $request->validated('descricao')),
            competencia: CarbonImmutable::parse((string) ($request->validated('competencia') ?? now(config('app.timezone'))->toDateString())),
            issRetido: (bool) $request->validated('issRetido', false),
            obra: $obra === null || (blank($obra['cno'] ?? null) && empty($obra['endereco'])) ? null : [
                'cno' => blank($obra['cno'] ?? null) ? null : (string) $obra['cno'],
                'endereco' => self::endereco($obra['endereco'] ?? null),
            ],
            municipioPrestacaoIbge: $request->validated('municipioPrestacaoIbge') !== null ? (string) $request->validated('municipioPrestacaoIbge') : null,
        );
    }

    /** "1500" ou "1500.5" vira "1500.00" / "1500.50", sem passar por float. */
    private static function decimal(string $valor): string
    {
        [$inteiro, $centavos] = array_pad(explode('.', $valor, 2), 2, '');

        return (ltrim($inteiro, '0') ?: '0').'.'.str_pad($centavos, 2, '0');
    }

    /** @param  ?array<string, mixed>  $e @return ?array<string, string|null> */
    private static function endereco(?array $e): ?array
    {
        if ($e === null || blank($e['cep'] ?? null)) {
            return null;
        }

        return [
            'municipio_ibge' => (string) $e['municipioIbge'],
            'cep' => (string) $e['cep'],
            'logradouro' => trim((string) $e['logradouro']),
            'numero' => blank($e['numero'] ?? null) ? null : trim((string) $e['numero']),
            'bairro' => trim((string) $e['bairro']),
            'complemento' => blank($e['complemento'] ?? null) ? null : trim((string) $e['complemento']),
        ];
    }
}
