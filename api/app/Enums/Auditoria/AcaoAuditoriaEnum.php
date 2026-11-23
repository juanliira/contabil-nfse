<?php

declare(strict_types=1);

namespace App\Enums\Auditoria;

/** Evento gravado pelo owen-it, mais os personalizados do sistema. */
enum AcaoAuditoriaEnum: string
{
    case CRIADO = 'created';
    case ALTERADO = 'updated';
    case EXCLUIDO = 'deleted';
    case RESTAURADO = 'restored';
    case PAPEL_ALTERADO = 'papel_alterado';
    case DUAS_ETAPAS_ATIVADA = 'duas_etapas_ativada';
    case DUAS_ETAPAS_DESATIVADA = 'duas_etapas_desativada';
    case CODIGOS_RECUPERACAO_GERADOS = 'codigos_recuperacao_gerados';

    public function rotulo(): string
    {
        return match ($this) {
            self::CRIADO => 'Criou',
            self::ALTERADO => 'Alterou',
            self::EXCLUIDO => 'Excluiu',
            self::RESTAURADO => 'Restaurou',
            self::PAPEL_ALTERADO => 'Trocou o papel',
            self::DUAS_ETAPAS_ATIVADA => 'Ativou a verificação em duas etapas',
            self::DUAS_ETAPAS_DESATIVADA => 'Desativou a verificação em duas etapas',
            self::CODIGOS_RECUPERACAO_GERADOS => 'Gerou novos códigos de recuperação',
        };
    }
}
