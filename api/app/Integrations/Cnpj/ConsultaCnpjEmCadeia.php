<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use App\Integrations\Ibge\MunicipiosIbgeInterface;
use Illuminate\Support\Facades\Log;

/**
 * Tenta as fontes em ordem (D11): a primeira que encontrar ganha. "Não encontrado"
 * numa fonte não encerra a busca (empresa recém-aberta pode faltar numa e estar
 * na outra). Sem código IBGE na resposta, completa pela API do IBGE.
 */
final readonly class ConsultaCnpjEmCadeia implements ConsultaCnpjInterface
{
    /**
     * @param  list<ConsultaCnpjInterface>  $fontes
     */
    public function __construct(
        private array $fontes,
        private MunicipiosIbgeInterface $municipios,
    ) {}

    public function consultar(string $cnpj): ?DadosCnpj
    {
        $algumaRespondeu = false;

        foreach ($this->fontes as $fonte) {
            try {
                $dados = $fonte->consultar($cnpj);
            } catch (ConsultaCnpjIndisponivelException) {
                Log::info('[ConsultaCnpj] Fonte fora do ar, tentando a próxima.', ['fonte' => class_basename($fonte)]);

                continue;
            }

            $algumaRespondeu = true;

            if ($dados !== null) {
                return $this->comCodigoIbge($dados);
            }
        }

        if (!$algumaRespondeu) {
            throw new ConsultaCnpjIndisponivelException;
        }

        return null;
    }

    private function comCodigoIbge(DadosCnpj $dados): DadosCnpj
    {
        if ($dados->municipioIbge !== null || $dados->uf === null || $dados->municipioNome === null) {
            return $dados;
        }

        return new DadosCnpj(
            cnpj: $dados->cnpj,
            razaoSocial: $dados->razaoSocial,
            nomeFantasia: $dados->nomeFantasia,
            municipioIbge: $this->municipios->codigoPorNome($dados->uf, $dados->municipioNome),
            municipioNome: $dados->municipioNome,
            uf: $dados->uf,
            endereco: $dados->endereco,
            cnaes: $dados->cnaes,
            situacao: $dados->situacao,
        );
    }
}
