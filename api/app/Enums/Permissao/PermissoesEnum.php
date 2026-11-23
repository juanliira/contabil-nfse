<?php

declare(strict_types=1);

namespace App\Enums\Permissao;

/**
 * Catálogo de permissões da conta, no padrão `recurso.acao` (ESPECIFICACAO §4).
 *
 * O valor é o que vai para a tabela `permissions` do Spatie e para o middleware
 * `permissao:` nas rotas. Cada etapa acrescenta as permissões do seu módulo.
 */
enum PermissoesEnum: string
{
    case USUARIOS_VER = 'usuarios.ver';
    // Convidar, desativar e reativar quem é do escritório.
    case EQUIPE_GERENCIAR = 'equipe.gerenciar';
    // Convidar, desativar e reativar os usuários dos clientes.
    case CLIENTES_GERENCIAR = 'clientes.gerenciar';

    case CONTA_GERENCIAR = 'conta.gerenciar';
    case AUDITORIA_VER = 'auditoria.ver';

    public function descricao(): string
    {
        return match ($this) {
            self::USUARIOS_VER => 'Ver os usuários do escritório e dos clientes',
            self::EQUIPE_GERENCIAR => 'Convidar e desativar pessoas da equipe do escritório',
            self::CLIENTES_GERENCIAR => 'Convidar e desativar usuários dos clientes',
            self::CONTA_GERENCIAR => 'Alterar os dados e o logo do escritório',
            self::AUDITORIA_VER => 'Ver o log de auditoria',
        };
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Permissões padrão de criação de cada papel (ESPECIFICACAO §4). Semente,
     * não verdade em runtime: depois de criado, o papel vale pelo banco.
     *
     * @return list<string>
     */
    public static function paraPapel(PapelEnum $papel): array
    {
        return match ($papel) {
            PapelEnum::DONO => self::valores(),
            PapelEnum::EQUIPE => [
                self::USUARIOS_VER->value,
                self::CLIENTES_GERENCIAR->value,
            ],
            // O cliente ganha as permissões de nota, certificado e guias nas próximas etapas.
            PapelEnum::CLIENTE => [],
        };
    }
}
