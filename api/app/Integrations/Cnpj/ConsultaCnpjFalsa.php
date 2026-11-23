<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

/**
 * Sem rede: para testes e para quem roda local sem internet
 * (`CONSULTA_CNPJ_PROVEDOR=falso`). CNPJ terminado em 0000-00 "não existe".
 */
final readonly class ConsultaCnpjFalsa implements ConsultaCnpjInterface
{
    public function consultar(string $cnpj): ?DadosCnpj
    {
        if (str_ends_with($cnpj, '000000')) {
            return null;
        }

        return new DadosCnpj(
            cnpj: $cnpj,
            razaoSocial: 'EMPRESA FICTICIA LTDA',
            nomeFantasia: 'Fictícia',
            municipioIbge: '3550308',
            municipioNome: 'SAO PAULO',
            uf: 'SP',
            endereco: ['logradouro' => 'RUA EXEMPLO', 'numero' => '100', 'complemento' => null, 'bairro' => 'CENTRO', 'cep' => '01001000'],
            cnaes: [['codigo' => '6201501', 'descricao' => 'Desenvolvimento de programas de computador sob encomenda']],
            situacao: 'ATIVA',
        );
    }
}
