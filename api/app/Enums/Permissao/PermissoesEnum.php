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

    // Empresas: o cliente vê só as vinculadas a ele (recorte no service).
    case EMPRESAS_VER = 'empresas.ver';
    // Cadastro, configuração fiscal, atividades e vínculo de clientes: só o escritório.
    case EMPRESAS_GERENCIAR = 'empresas.gerenciar';
    case TEXTOS_GERENCIAR = 'textos.gerenciar';
    // Enviar e trocar o certificado: só o escritório (D12).
    case CERTIFICADO_GERENCIAR = 'certificado.gerenciar';
    // Ver a senha e baixar o arquivo (RN12, D4): sempre com reautenticação.
    case CERTIFICADO_REVELAR = 'certificado.revelar';

    // Notas (Etapa 4): os três papéis, o cliente só nas suas empresas (recorte no service).
    case NOTAS_VER = 'notas.ver';
    case NOTAS_EMITIR = 'notas.emitir';
    // Cancelar e substituir: com reautenticação (§4.1).
    case NOTAS_CANCELAR = 'notas.cancelar';

    public function descricao(): string
    {
        return match ($this) {
            self::USUARIOS_VER => 'Ver os usuários do escritório e dos clientes',
            self::EQUIPE_GERENCIAR => 'Convidar e desativar pessoas da equipe do escritório',
            self::CLIENTES_GERENCIAR => 'Convidar e desativar usuários dos clientes',
            self::CONTA_GERENCIAR => 'Alterar os dados e o logo do escritório',
            self::AUDITORIA_VER => 'Ver o log de auditoria',
            self::EMPRESAS_VER => 'Ver empresas (o cliente vê só as suas)',
            self::EMPRESAS_GERENCIAR => 'Cadastrar empresas, configuração fiscal, atividades e clientes vinculados',
            self::TEXTOS_GERENCIAR => 'Cadastrar textos de descrição das notas',
            self::CERTIFICADO_GERENCIAR => 'Enviar e trocar o certificado digital A1',
            self::CERTIFICADO_REVELAR => 'Ver a senha e baixar o certificado digital A1',
            self::NOTAS_VER => 'Ver notas fiscais e tomadores',
            self::NOTAS_EMITIR => 'Emitir notas fiscais',
            self::NOTAS_CANCELAR => 'Cancelar e substituir notas fiscais',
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
                self::EMPRESAS_VER->value,
                self::EMPRESAS_GERENCIAR->value,
                self::TEXTOS_GERENCIAR->value,
                self::CERTIFICADO_GERENCIAR->value,
                self::CERTIFICADO_REVELAR->value,
                self::NOTAS_VER->value,
                self::NOTAS_EMITIR->value,
                self::NOTAS_CANCELAR->value,
            ],
            // O certificado é responsabilidade do escritório (D12): o cliente só consulta,
            // vê a senha e baixa (D4). Guias chegam na Etapa 6.
            PapelEnum::CLIENTE => [
                self::EMPRESAS_VER->value,
                self::TEXTOS_GERENCIAR->value,
                self::CERTIFICADO_REVELAR->value,
                self::NOTAS_VER->value,
                self::NOTAS_EMITIR->value,
                self::NOTAS_CANCELAR->value,
            ],
        };
    }
}
