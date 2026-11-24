<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

/**
 * Resposta traduzida da Sefin. O XML da NFS-e vem descompactado; quem guarda
 * decide onde (bucket privado), nunca em log.
 */
final readonly class ResultadoEmissao
{
    /**
     * @param  list<ErroSefin>  $erros
     * @param  list<ErroSefin>  $alertas
     */
    public function __construct(
        public SituacaoEmissaoEnum $situacao,
        public string $idDps,
        public ?string $chaveAcesso = null,
        public ?string $xmlNfse = null,
        public array $erros = [],
        public array $alertas = [],
        public ?string $motivoIncerteza = null,
    ) {}

    public static function incerta(string $idDps, string $motivo): self
    {
        return new self(SituacaoEmissaoEnum::INCERTA, $idDps, motivoIncerteza: $motivo);
    }

    public function autorizada(): bool
    {
        return $this->situacao === SituacaoEmissaoEnum::AUTORIZADA;
    }

    /** @return list<string> */
    public function codigosDeErro(): array
    {
        return array_map(fn (ErroSefin $e): string => $e->codigo, $this->erros);
    }
}
