/**
 * Dados do responsável (controlador) que aparecem na Política de Privacidade e nos
 * Termos de Uso. PREENCHA antes de abrir para os escritórios: enquanto houver um valor
 * "[PREENCHER ...]", as páginas mostram um aviso de dados pendentes.
 */
export const EMPRESA = {
  nome: "[PREENCHER razão social]",
  documento: "[PREENCHER CNPJ]",
  endereco: "[PREENCHER endereço]",
  /** Comarca para a escolha de foro nos Termos. */
  foro: "[PREENCHER comarca]",
  /** Onde ficam os servidores (país e provedor), para a transferência internacional de dados. */
  servidor: "[PREENCHER país e provedor]",
  /** Canal do titular dos dados e do suporte. */
  email: "[PREENCHER e-mail de contato]",
} as const;

export const TEM_DADOS_PENDENTES = Object.values(EMPRESA).some((v) => v.startsWith("[PREENCHER"));
