/** Catálogo de permissões (espelha `App\Enums\Permissao\PermissoesEnum`). */
export type Permissao =
  | "usuarios.ver"
  | "equipe.gerenciar"
  | "clientes.gerenciar"
  | "conta.gerenciar"
  | "auditoria.ver";

/** Papéis do MVP (espelha `App\Enums\Permissao\PapelEnum`). */
export type Papel = "dono" | "equipe" | "cliente";

/** Lado do usuário (espelha `App\Enums\Usuario\TipoUsuarioEnum`). */
export type TipoUsuario = "escritorio" | "cliente";

export type StatusUsuario = "convidado" | "ativo" | "inativo";

/** Contexto de autorização devolvido por `GET /api/user`. */
export interface ContaDoUsuario {
  externalId: string;
  nome: string;
  demo: boolean;
  papel: Papel | null;
  permissoes: Permissao[];
}

export interface EstadoDuasEtapas {
  ativa: boolean;
  /** Para quem é do escritório: sem ela, as rotas da conta respondem DUAS_ETAPAS_OBRIGATORIA. */
  obrigatoria: boolean;
  codigosRecuperacaoRestantes: number | null;
}

export interface UsuarioAutenticado {
  id: number;
  tipo: TipoUsuario;
  nome: string;
  email: string;
  telefone: string | null;
  status: StatusUsuario;
  emailVerificado: boolean;
  duasEtapas: EstadoDuasEtapas;
  conta: ContaDoUsuario;
}

/** Resposta do primeiro passo do login: entrou, ou falta o código. */
export type ResultadoLogin = { tipo: "entrou"; usuario: UsuarioAutenticado } | { tipo: "codigo" };

export interface ConfiguracaoDuasEtapas {
  segredo: string;
  /** `otpauth://` para o QR code. */
  uri: string;
}

export interface Usuario {
  id: number;
  tipo: TipoUsuario;
  nome: string;
  email: string;
  telefone: string | null;
  status: StatusUsuario;
  papel: Papel | null;
  emailVerificado: boolean;
  duasEtapasAtiva: boolean;
  criadoEm: string;
  atualizadoEm: string;
}

export interface Conta {
  externalId: string;
  nome: string;
  cnpj: string | null;
  email: string | null;
  telefone: string | null;
  logoUrl: string | null;
  status: "ativa" | "suspensa";
  demo: boolean;
  criadoEm: string;
  atualizadoEm: string;
}

/** Envelope de sucesso da API. */
export interface RespostaApi<T> {
  sucesso: boolean;
  mensagem: string;
  payload: T;
}

export interface Paginacao {
  totalItens: number;
  totalPaginas: number;
  paginaAtual: number;
  itensNaPagina: number;
  temProximaPagina: boolean;
  temPaginaAnterior: boolean;
  proximaPagina: number | null;
  paginaAnterior: number | null;
  primeiraPagina: number;
  ultimaPagina: number;
}

export interface RespostaListaApi<T> extends RespostaApi<T[]> {
  metadata: Paginacao;
}

export interface ResumoUsuario {
  id: number;
  nome: string;
}

export type TipoRegistroAuditoria = "conta" | "usuario";
export type AcaoAuditoria =
  | "created"
  | "updated"
  | "deleted"
  | "restored"
  | "papel_alterado"
  | "duas_etapas_ativada"
  | "duas_etapas_desativada"
  | "codigos_recuperacao_gerados";

/** Registro do log já traduzido pela API (rótulos, enums e datas formatados). */
export interface RegistroAuditoria {
  id: number;
  acao: AcaoAuditoria | string;
  acaoRotulo: string;
  tipo: TipoRegistroAuditoria | null;
  tipoRotulo: string;
  registroId: number;
  registroDescricao: string | null;
  /** Tela para onde o registro leva; nulo quando foi excluído ou não tem tela própria. */
  destino: { tipo: "usuario"; id: number } | null;
  usuario: ResumoUsuario | null;
  alteracoes: { campo: string; rotulo: string; de: string | null; para: string | null }[];
  ip: string | null;
  criadoEm: string;
}
