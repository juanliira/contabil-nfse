import { AxiosError } from "axios";

/** Detalhes de validação do backend: `{ campo: ["mensagem", ...] }`. */
export type DetalhesErro = Record<string, string[]>;

/**
 * Erro de API normalizado. Preserva o **status HTTP**, o **código de domínio**
 * (`erro.codigo`) e os **detalhes** de validação, além da mensagem — o que o
 * `throw new Error(mensagem)` dos services descartava.
 *
 * `message` e `mensagem` são o mesmo texto: tudo que hoje exibe
 * `error.message` continua funcionando sem mudança.
 *
 * Envelope de erro do backend:
 * `{ erro: { codigo: string, mensagem: string, detalhes: object | null } }`
 */
export class ApiError extends Error {
  /** Status HTTP. Ausente quando o erro não chegou a ter resposta (rede/timeout). */
  readonly status?: number;
  /** Código de domínio (`PROIBIDO`, `ESCOPO_MEDICO_INDISPONIVEL`, ...). */
  readonly codigo?: string;
  /** Mesma string de `message` — nome em PT-BR, alinhado ao envelope da API. */
  readonly mensagem: string;
  /** Erros por campo (422). `null`/ausente fora de validação. */
  readonly detalhes?: DetalhesErro | null;

  constructor(
    mensagem: string,
    codigo?: string,
    status?: number,
    detalhes?: DetalhesErro | null,
  ) {
    super(mensagem);
    this.name = "ApiError";
    this.mensagem = mensagem;
    this.codigo = codigo;
    this.status = status;
    this.detalhes = detalhes ?? null;
  }

  /** Mensagens de `detalhes` achatadas, na ordem devolvida pelo backend. */
  get mensagensDetalhes(): string[] {
    if (!this.detalhes) return [];
    return Object.values(this.detalhes).flat().filter(Boolean);
  }
}

const FALLBACK_PADRAO = "Não foi possível concluir a operação. Tente novamente.";
const FALLBACK_REDE =
  "Não foi possível falar com o servidor. Verifique sua conexão e tente novamente.";

function extrairDetalhes(detalhes: unknown): DetalhesErro | null {
  if (!detalhes || typeof detalhes !== "object" || Array.isArray(detalhes)) {
    return null;
  }
  const saida: DetalhesErro = {};
  for (const [campo, valor] of Object.entries(detalhes as Record<string, unknown>)) {
    if (Array.isArray(valor)) saida[campo] = valor.map(String);
    else if (typeof valor === "string") saida[campo] = [valor];
  }
  return Object.keys(saida).length ? saida : null;
}

/**
 * Converte qualquer erro capturado em `ApiError`. Entende três formatos:
 *
 * 1. envelope atual — `{ erro: { codigo, mensagem, detalhes } }`;
 * 2. formato legado — `{ message }` (recursos mais antigos da API);
 * 3. erro sem resposta — rede/timeout/CORS, que vira mensagem de conexão.
 *
 * Um `ApiError` recebido de volta é devolvido como está (idempotente).
 */
export function toApiError(error: unknown, fallback?: string): ApiError {
  if (error instanceof ApiError) return error;

  const textoPadrao = fallback ?? FALLBACK_PADRAO;

  if (error instanceof AxiosError) {
    const resposta = error.response;

    // Sem resposta: rede, timeout ou requisição cancelada. O problema é de
    // conexão, não da operação — a mensagem do service ("não foi possível
    // carregar a agenda") só confundiria. O contexto continua no título do toast.
    if (!resposta) {
      return new ApiError(FALLBACK_REDE, error.code, undefined, null);
    }

    const data = resposta.data as
      | {
          erro?: { codigo?: string; mensagem?: string; detalhes?: unknown };
          message?: string;
          errors?: unknown;
        }
      | undefined;
    const mensagem = data?.erro?.mensagem || data?.message || textoPadrao;
    return new ApiError(
      mensagem,
      data?.erro?.codigo,
      resposta.status,
      // `errors` é o formato legado do Laravel, irmão de `message`.
      extrairDetalhes(data?.erro?.detalhes ?? data?.errors),
    );
  }

  // Erro que não veio do axios (um `throw` de código nosso, um TypeError):
  // preserva a mensagem original em vez de trocá-la pelo fallback genérico.
  if (error instanceof Error && error.message) {
    return new ApiError(error.message);
  }

  return new ApiError(textoPadrao);
}

/**
 * Igual a `toApiError`, mas prioriza as mensagens de `detalhes` sobre a
 * mensagem genérica. É o que serve nos 422 em que o texto útil vive por campo
 * (ex.: "A confirmação da senha não corresponde."), e não na mensagem.
 */
export function toApiErrorDetalhado(error: unknown, fallback?: string): ApiError {
  const erro = toApiError(error, fallback);
  const detalhado = erro.mensagensDetalhes.join(" ");
  if (!detalhado) return erro;
  return new ApiError(detalhado, erro.codigo, erro.status, erro.detalhes);
}
