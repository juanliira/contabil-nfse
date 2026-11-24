<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

/** Como a Sefin respondeu ao envio de uma DPS (ESPECIFICACAO §7 e RN4). */
enum SituacaoEmissaoEnum: string
{
    /** NFS-e gerada: há chave de acesso. */
    case AUTORIZADA = 'autorizada';
    /** Recusada por regra de negócio: nada foi gerado, pode corrigir e reenviar. */
    case REJEITADA = 'rejeitada';
    /** E0014: série e número já geraram NFS-e. Consultar a DPS antes de qualquer coisa. */
    case DUPLICADA = 'duplicada';
    /** Sem resposta conclusiva (tempo esgotado, 5xx): consultar a DPS antes de reenviar. */
    case INCERTA = 'incerta';
}
