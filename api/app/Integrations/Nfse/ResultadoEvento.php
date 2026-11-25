<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

/** Resposta ao pedido de registro de evento (cancelamento). */
final readonly class ResultadoEvento
{
    public const string REGISTRADO = 'registrado';

    public const string REJEITADO = 'rejeitado';

    /** Sem resposta: consultar os eventos da nota antes de dizer qualquer coisa. */
    public const string INCERTO = 'incerto';

    public const string NAO_ENCONTRADO = 'nao_encontrado';

    /** @param  list<ErroSefin>  $erros */
    public function __construct(
        public string $situacao,
        public ?string $xmlEvento = null,
        public array $erros = [],
    ) {}

    public function registrado(): bool
    {
        return $this->situacao === self::REGISTRADO;
    }
}
