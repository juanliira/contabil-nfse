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
  | "certificado.baixar"
  | "notas.ver"
  | "notas.emitir"
  | "notas.cancelar"
  | "guias.ver"
  | "guias.gerenciar"
  | "guias.pagar"
  | "documentos.ver"
  | "documentos.gerenciar";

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

export type EmpresaLista = Pick<Empresa, "id" | "cnpj" | "razaoSocial" | "nomeExibicao" | "municipioNome" | "uf" | "anexoSimples" | "ambienteEmissao" | "ativa" | "pendencias" | "podeEmitir"> & {
  certificado: Pick<Certificado, "validoAte" | "vencido" | "diasParaVencer"> | null;
};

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
  /** Serviço de construção: a nota pede o CNO ou o endereço da obra (E0370). */
  exigeObra: boolean;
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

/* Notas fiscais (Etapa 4, ESPECIFICACAO §7). Dinheiro sempre em string decimal. */

export type StatusNota = "agendada" | "processando" | "incerta" | "autorizada" | "rejeitada" | "cancelada" | "substituida";

export type TipoTomador = "cnpj" | "cpf";

export interface EnderecoTomador {
  municipioIbge: string;
  cep: string;
  logradouro: string;
  numero: string | null;
  bairro: string;
  complemento: string | null;
}

export interface ErroSefin {
  codigo: string;
  descricao: string;
  complemento: string | null;
}

export interface EventoNota {
  tipo: string;
  rotulo: string;
  statusNovo: StatusNota | null;
  detalhe: Record<string, unknown> | null;
  por: string | null;
  em: string;
}

export type NotaLista = Pick<NotaFiscal, "id" | "status" | "ambiente" | "numeroNfse" | "numeroDps" | "competencia" | "valorServico"> & {
  tomador: { nome: string } | null;
  empresa?: { id: number; nome: string };
};

export interface NotaPendencia {
  id: number;
  empresa: { id: number; nome: string };
  codigoRejeicao: string | null;
}

export interface NotaFiscal {
  id: number;
  referencia: string;
  status: StatusNota;
  statusRotulo: string;
  ambiente: AmbienteEmissao;
  numeroNfse: string | null;
  chaveAcesso: string | null;
  serieDps: string;
  numeroDps: number;
  competencia: string;
  valorServico: string;
  impostoEstimado: string;
  aliquotaEfetiva: string;
  valorLiquido: string | null;
  descricao: string;
  issRetido: boolean;
  tomador: { tipo: TipoTomador; documento: string; nome: string; email: string | null } | null;
  atividade: { id: number | null; codigoTributacaoNacional: string | null; itemListaServico: string | null; descricao: string | null };
  rejeicao: { codigo: string; mensagem: string | null; erros: ErroSefin[] } | null;
  municipioPrestacaoIbge: string | null;
  cancelamentoPendente: boolean;
  recuperandoXml: boolean;
  cancelamento: { em: string; codigoMotivo: string | null; motivo: string | null } | null;
  substituiNotaId: number | null;
  temXml: boolean;
  temPdf: boolean;
  emailEnvioIncerto: boolean;
  emailEnviadoEm: string | null;
  autorizadaEm: string | null;
  criadaEm: string;
  /** Só na lista da conta (T4). */
  empresa?: { id: number; nome: string; cnpj: string };
  /** Só no detalhe. */
  eventos?: EventoNota[];
}

export interface TomadorRecente {
  id: number;
  tipo: TipoTomador;
  documento: string;
  nome: string;
  email: string | null;
  endereco: EnderecoTomador | null;
  ultimoUsoEm: string | null;
  ultimaNota: { valorServico: string; descricao: string; atividadeId: number | null } | null;
}

export interface EstimativaImposto {
  anexo: AnexoSimples;
  faixa: number;
  receitaBruta12Meses: string;
  aliquotaEfetiva: string;
  impostoEstimado: string;
  partilha: Record<string, string>;
  cppForaDoDas: boolean;
  acimaDoLimite: boolean;
}

export interface TotalMes {
  faturamento: string;
  notas: number;
}

export interface AgendamentoNota {
  id: number;
  empresaId: number;
  empresaNome: string;
  ambiente: AmbienteEmissao;
  valor: string;
  descricao: string;
  tomadorNome: string | null;
  diaDoMes: number;
  inicio: string;
  fim: string | null;
  proximaEmissao: string | null;
  pausado: boolean;
  falha: string | null;
  ultimaNotaId: number | null;
  ultimaNotaStatus: StatusNota | null;
}

export interface ResumoEmpresa {
  /** "AAAA-MM". */
  competencia: string;
  mes: TotalMes;
  mesAnterior: TotalMes;
  historico: (TotalMes & { competencia: string })[];
  /** null quando não há nota autorizada no mês (nada a estimar). */
  das: EstimativaImposto | null;
  receita12Meses: string;
  /** Teto do Simples em 12 meses, da tabela vigente na API. */
  limiteSimples: string;
  agendamentosComFalha: AgendamentoNota[];
}

export interface ResumoCarteira {
  competencia: string;
  mes: TotalMes;
  mesAnterior: TotalMes;
  historico: (TotalMes & { competencia: string })[];
  incertas: number;
  agendamentosComFalha: AgendamentoNota[];
  rejeitadas: NotaPendencia[];
  incertasSemResposta: NotaPendencia[];
  recentes: NotaLista[];
}

/** Serviço da lista nacional da NFS-e (catálogo oficial, Etapa 4B). */
export interface ServicoNacional {
  /** Código de tributação nacional, 6 dígitos. */
  codigo: string;
  /** Item da LC 116 ("01.04"). */
  item: string;
  descricao: string;
  exigeObra: boolean;
  /** Só no detalhe: os NBS ligados ao subitem. */
  nbs?: { codigo: string; descricao: string }[];
}

/* Guias e documentos (Etapa 6, ESPECIFICACAO §7.5). */

export type TipoGuia = "das" | "dctfweb" | "darf" | "fgts" | "iss" | "outra";
export type SituacaoGuia = "a_vencer" | "atrasada" | "paga";

export interface Guia {
  id: number;
  tipo: TipoGuia;
  tipoRotulo: string;
  /** "AAAA-MM". */
  competencia: string;
  vencimento: string;
  valor: string;
  codigoBarras: string | null;
  /** null = sem DV de bloco para conferir; false = confira antes de pagar. */
  codigoConfere: boolean | null;
  situacao: SituacaoGuia;
  situacaoRotulo: string;
  pagaEm: string | null;
  pagaPor?: string | null;
  empresa?: { id: number; nome: string; cnpj: string };
  criadaEm: string;
}

export type CategoriaDocumento = "cartao_cnpj" | "contrato_social" | "alvara" | "termo_regime" | "contrato_escritorio" | "pro_labore" | "outros";

export interface DocumentoEmpresa {
  id: number;
  categoria: CategoriaDocumento;
  categoriaRotulo: string;
  nome: string;
  competencia: string | null;
  tipoArquivo: string;
  tamanho: number;
  criadoEm: string;
}
