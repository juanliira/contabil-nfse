<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;

/**
 * Quem gera a NFS-e. Hoje só a Sefin Nacional; um intermediário pago para os
 * municípios fora do Emissor Nacional entraria como outra implementação (A12).
 * Nenhum método lança erro de rede: falta de resposta vira "incerta"/"sem resposta".
 */
interface EmissorNfseInterface
{
    /** Envia a DPS já assinada (`POST /nfse`, síncrono). */
    public function emitir(string $dpsAssinada, string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao;

    /** Diz se a DPS gerou NFS-e e, quando o certificado é de um ator da nota, a chave (`GET /dps/{id}`). */
    public function consultarDps(string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ConsultaDps;

    /** Busca a NFS-e autorizada pela chave (`GET /nfse/{chave}`). */
    public function consultarNfse(string $chaveAcesso, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao;

    /** Pedido de registro de evento já assinado (`POST /nfse/{chave}/eventos`, síncrono). */
    public function registrarEvento(string $chaveAcesso, string $pedidoAssinado, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEvento;

    /**
     * O evento já está registrado na nota? (`GET /nfse/{chave}/eventos/{tipo}`). null = sem resposta.
     */
    public function eventoRegistrado(string $chaveAcesso, string $tipoEvento, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ?bool;

    /**
     * Parâmetros do convênio do município (`GET /parametros_municipais/{cMun}/convenio`), como vieram.
     *
     * @return array<string, mixed>|null null quando a Sefin não respondeu
     */
    public function consultarConvenio(string $municipioIbge, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ?array;
}
