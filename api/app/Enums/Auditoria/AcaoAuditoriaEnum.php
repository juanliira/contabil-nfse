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
    case CERTIFICADO_SENHA_REVELADA = 'certificado_senha_revelada';
    case CERTIFICADO_BAIXADO = 'certificado_baixado';
    case CERTIFICADO_USADO = 'certificado_usado';
    case NOTA_STATUS_ALTERADO = 'nota_status_alterado';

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
            self::CERTIFICADO_SENHA_REVELADA => 'Viu a senha do certificado',
            self::CERTIFICADO_BAIXADO => 'Baixou o certificado',
            self::CERTIFICADO_USADO => 'Usou o certificado para assinar',
            self::NOTA_STATUS_ALTERADO => 'Mudou o status da nota',
        };
    }
}
