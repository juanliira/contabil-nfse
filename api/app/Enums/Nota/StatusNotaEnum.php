<?php

declare(strict_types=1);

namespace App\Enums\Nota;

/** Ciclo de vida da nota (ESPECIFICACAO §7.1 e §7.2). Transição só por aqui. */
enum StatusNotaEnum: string
{
    case AGENDADA = 'agendada';
    case PROCESSANDO = 'processando';
    case INCERTA = 'incerta';
    case AUTORIZADA = 'autorizada';
    case REJEITADA = 'rejeitada';
    case CANCELADA = 'cancelada';
    case SUBSTITUIDA = 'substituida';

    /** @return list<self> */
    public function proximos(): array
    {
        return match ($this) {
            self::AGENDADA => [self::PROCESSANDO],
            self::PROCESSANDO => [self::AUTORIZADA, self::REJEITADA, self::INCERTA],
            // Consulta achou, não achou (volta a processar com o mesmo número) ou a Sefin recusou.
            self::INCERTA => [self::AUTORIZADA, self::REJEITADA, self::PROCESSANDO],
            self::AUTORIZADA => [self::CANCELADA, self::SUBSTITUIDA],
            self::REJEITADA, self::CANCELADA, self::SUBSTITUIDA => [],
        };
    }

    public function podeIrPara(self $novo): bool
    {
        return in_array($novo, $this->proximos(), true);
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::AGENDADA => 'Agendada',
            self::PROCESSANDO => 'Processando',
            self::INCERTA => 'Confirmando com a Sefin',
            self::AUTORIZADA => 'Autorizada',
            self::REJEITADA => 'Rejeitada',
            self::CANCELADA => 'Cancelada',
            self::SUBSTITUIDA => 'Substituída',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $s): string => $s->value, self::cases());
    }
}
