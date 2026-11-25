<?php

declare(strict_types=1);

namespace App\Enums\Nota;

/** Linha do tempo da nota (nota_eventos). */
enum TipoEventoNotaEnum: string
{
    case CRIADA = 'criada';
    case ENVIADA = 'enviada';
    case AUTORIZADA = 'autorizada';
    case REJEITADA = 'rejeitada';
    case INCERTA = 'incerta';
    case CONSULTADA = 'consultada';
    case REENVIO = 'reenvio';
    case EMAIL_ENVIADO = 'email_enviado';
    case CANCELADA = 'cancelada';
    case CANCELAMENTO_RECUSADO = 'cancelamento_recusado';
    case SUBSTITUIDA = 'substituida';

    public function rotulo(): string
    {
        return match ($this) {
            self::CRIADA => 'Pedido de emissão recebido',
            self::ENVIADA => 'Enviada à Sefin',
            self::AUTORIZADA => 'Autorizada pela Sefin',
            self::REJEITADA => 'Recusada',
            self::INCERTA => 'Sem resposta da Sefin: confirmando antes de reenviar',
            self::CONSULTADA => 'Consulta à Sefin',
            self::REENVIO => 'Sefin confirmou que a nota não existe: reenviando com o mesmo número',
            self::EMAIL_ENVIADO => 'PDF e XML enviados por e-mail',
            self::CANCELADA => 'Cancelada na Sefin',
            self::CANCELAMENTO_RECUSADO => 'A Sefin recusou o cancelamento',
            self::SUBSTITUIDA => 'Substituída por outra nota',
        };
    }
}
