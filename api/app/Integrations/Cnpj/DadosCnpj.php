<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

/** Dados públicos do CNPJ, já no formato do sistema (só dígitos, sem acentos trocados). */
final readonly class DadosCnpj
{
    /**
     * @param  list<array{codigo: string, descricao: string}>  $cnaes  O principal primeiro
     * @param  array{logradouro: ?string, numero: ?string, complemento: ?string, bairro: ?string, cep: ?string}  $endereco
     */
    public function __construct(
        public string $cnpj,
        public string $razaoSocial,
        public ?string $nomeFantasia,
        public ?string $municipioIbge,
        public ?string $municipioNome,
        public ?string $uf,
        public array $endereco,
        public array $cnaes,
        public ?string $situacao,
    ) {}

    /** @return array<string, mixed> */
    public function paraArray(): array
    {
        return [
            'cnpj' => $this->cnpj,
            'razaoSocial' => $this->razaoSocial,
            'nomeFantasia' => $this->nomeFantasia,
            'municipioIbge' => $this->municipioIbge,
            'municipioNome' => $this->municipioNome,
            'uf' => $this->uf,
            'endereco' => $this->endereco,
            'cnaes' => $this->cnaes,
            'situacao' => $this->situacao,
        ];
    }
}
