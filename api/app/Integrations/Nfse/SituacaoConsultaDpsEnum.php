<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

/** Resultado da consulta de uma DPS pelo Id (RN4: antes de reenviar uma incerta). */
enum SituacaoConsultaDpsEnum: string
{
    case GEROU_NFSE = 'gerou_nfse';
    case NAO_ENCONTRADA = 'nao_encontrada';
    /** A Sefin não respondeu: a nota continua incerta. */
    case SEM_RESPOSTA = 'sem_resposta';
}
