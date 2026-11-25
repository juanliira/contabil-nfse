/** Catálogo de permissões (espelha `App\Enums\Permissao\PermissoesEnum`). */
export type Permissao =
  | "usuarios.ver"
  | "equipe.gerenciar"
  | "clientes.gerenciar"
  | "conta.gerenciar"
  | "auditoria.ver"
  | "empresas.ver"
  | "empresas.gerenciar"
  | "textos.gerenciar"
  | "certificado.gerenciar"
  | "certificado.revelar"
  | "notas.ver"
  | "notas.emitir"
  | "notas.cancelar";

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
  /** Interruptor geral desligado na API: login e reautenticação pedem só a senha. */
  suspensa: boolean;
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

export type TipoRegistroAuditoria = "conta" | "usuario" | "empresa" | "atividade" | "certificado";
export type AcaoAuditoria =
  | "created"
  | "updated"
  | "deleted"
  | "restored"
  | "papel_alterado"
  | "duas_etapas_ativada"
  | "duas_etapas_desativada"
  | "codigos_recuperacao_gerados"
  | "certificado_senha_revelada"
  | "certificado_baixado"
  | "certificado_usado"
  | "nota_status_alterado";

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
  destino: { tipo: "usuario" | "empresa"; id: number } | null;
  usuario: ResumoUsuario | null;
  alteracoes: { campo: string; rotulo: string; de: string | null; para: string | null }[];
  ip: string | null;
  criadoEm: string;
}

export type AnexoSimples = "III" | "IV" | "V";
export type AmbienteEmissao = "producao_restrita" | "producao";

export interface Endereco {
  logradouro: string | null;
  numero: string | null;
  complemento: string | null;
  bairro: string | null;
  cep: string | null;
}

/** Só metadados: senha e arquivo saem apenas pelas rotas de revelar e baixar. */
export interface Certificado {
  titular: string;
  cnpjTitular: string;
  emissor: string | null;
  numeroSerie: string;
  validoDe: string;
  validoAte: string;
  vencido: boolean;
  diasParaVencer: number;
  enviadoEm: string | null;
}

export interface PendenciaEmpresa {
  codigo: "SEM_CERTIFICADO" | "CERTIFICADO_VENCIDO" | "SEM_INSCRICAO_MUNICIPAL" | "SEM_MUNICIPIO" | "SEM_ANEXO" | "SEM_ATIVIDADE";
  mensagem: string;
}

export interface Empresa {
  id: number;
  cnpj: string;
  razaoSocial: string;
  nomeFantasia: string | null;
  nomeExibicao: string;
  inscricaoMunicipal: string | null;
  municipioIbge: string | null;
  municipioNome: string | null;
  uf: string | null;
  endereco: Endereco | null;
  regime: "simples_me_epp";
  anexoSimples: AnexoSimples | null;
  /** String decimal ("120000.50"). */
  receitaInicial12m: string;
  serieDps: string;
  proximoNumeroDps: number;
  ambienteEmissao: AmbienteEmissao;
  emailsPadrao: string[];
  ativa: boolean;
  certificado: Certificado | null;
  pendencias: PendenciaEmpresa[];
  podeEmitir: boolean;
  /** Só para quem gerencia a empresa. */
  clientes?: { id: number; nome: string; email: string; status: StatusUsuario }[];
  criadoEm: string | null;
}

export interface Atividade {
  id: number;
  codigoTributacaoNacional: string;
  itemListaServico: string;
  cnae: string | null;
  nbs: string | null;
  descricao: string;
  padrao: boolean;
}

export interface TextoDescricao {
  id: number;
  titulo: string;
  texto: string;
}

/** Dados públicos do CNPJ (consulta à Receita pela API). */
export interface DadosCnpj {
  cnpj: string;
  razaoSocial: string;
  nomeFantasia: string | null;
  municipioIbge: string | null;
  municipioNome: string | null;
  uf: string | null;
  endereco: Endereco;
  cnaes: { codigo: string; descricao: string }[];
  situacao: string | null;
}
