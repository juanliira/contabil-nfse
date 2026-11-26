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
    // Exportar material do A1 exige permissão específica e reautenticação.
    case CERTIFICADO_REVELAR = 'certificado.revelar';
    case CERTIFICADO_BAIXAR = 'certificado.baixar';

    // Notas (Etapa 4): os três papéis, o cliente só nas suas empresas (recorte no service).
    case NOTAS_VER = 'notas.ver';
    case NOTAS_EMITIR = 'notas.emitir';
    // Cancelar e substituir: com reautenticação (§4.1).
    case NOTAS_CANCELAR = 'notas.cancelar';

    // Guias e documentos (Etapa 6, §7.5): o escritório sobe e exclui; todos veem; quem vê a guia marca como paga.
    case GUIAS_VER = 'guias.ver';
    case GUIAS_GERENCIAR = 'guias.gerenciar';
    case GUIAS_PAGAR = 'guias.pagar';
    case DOCUMENTOS_VER = 'documentos.ver';
    case DOCUMENTOS_GERENCIAR = 'documentos.gerenciar';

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
            self::CERTIFICADO_REVELAR => 'Ver a senha do certificado digital A1',
            self::CERTIFICADO_BAIXAR => 'Baixar o certificado digital A1',
            self::NOTAS_VER => 'Ver notas fiscais e tomadores',
            self::NOTAS_EMITIR => 'Emitir notas fiscais',
            self::NOTAS_CANCELAR => 'Cancelar e substituir notas fiscais',
            self::GUIAS_VER => 'Ver guias de imposto',
            self::GUIAS_GERENCIAR => 'Subir e excluir guias de imposto',
            self::GUIAS_PAGAR => 'Marcar guia como paga',
            self::DOCUMENTOS_VER => 'Ver documentos e recibos de pró-labore',
            self::DOCUMENTOS_GERENCIAR => 'Subir e excluir documentos e recibos de pró-labore',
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
                self::NOTAS_VER->value,
                self::NOTAS_EMITIR->value,
                self::NOTAS_CANCELAR->value,
                self::GUIAS_VER->value,
                self::GUIAS_GERENCIAR->value,
                self::GUIAS_PAGAR->value,
                self::DOCUMENTOS_VER->value,
                self::DOCUMENTOS_GERENCIAR->value,
            ],
            PapelEnum::CLIENTE => [
                self::EMPRESAS_VER->value,
                self::CERTIFICADO_REVELAR->value,
                self::CERTIFICADO_BAIXAR->value,
                self::TEXTOS_GERENCIAR->value,
                self::NOTAS_VER->value,
                self::NOTAS_EMITIR->value,
                self::NOTAS_CANCELAR->value,
                self::GUIAS_VER->value,
                self::GUIAS_PAGAR->value,
                self::DOCUMENTOS_VER->value,
            ],
        };
    }
}
