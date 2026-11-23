import { useCallback } from "react";

import { env } from "@/config/env";
import { useToast } from "@/hooks/use-toast";
import { ApiError, toApiError } from "@/lib/apiError";

/**
 * Mensagens que o front escreve por conta própria, porque a do backend é
 * genérica demais para a situação ou porque há um próximo passo a sugerir.
 * Todo código que não estiver aqui exibe a mensagem da API como veio — ela é
 * escrita em PT-BR e já é específica.
 */
const MENSAGENS_POR_CODIGO: Record<string, string> = {
  PROIBIDO: "Você não tem permissão para esta ação.",
  USUARIO_INATIVO: "Seu acesso está desativado. Fale com o escritório.",
  CONTA_SUSPENSA: "Este escritório está suspenso. Fale com o responsável.",
};

/**
 * Códigos que denunciam um **bug de tela**: a UI ofereceu algo fora do escopo
 * do usuário. Em dev, também vão para o console.
 */
const CODIGOS_DE_BUG_DE_TELA = new Set<string>([]);

const TITULO_PADRAO = "Não foi possível concluir";

/**
 * Em 422 a mensagem do envelope é a genérica do Laravel, às vezes com o sufixo
 * em inglês ("(and 1 more error)"); o texto útil por campo vive em `detalhes`.
 * A spec pede "mensagem da API" — é isso que fazemos, só escolhendo a parte
 * dela que o usuário consegue usar.
 */
const CODIGO_VALIDACAO = "ERRO_VALIDACAO";

/**
 * Texto que o usuário vê para um erro de API — a mesma regra do toast, exposta
 * à parte para os estados de tela (`EstadoErro`) usarem o **mesmo** texto.
 * Não é hook: pode ser chamada de qualquer lugar.
 */
export function mensagemErroApi(erro: unknown, fallback?: string): string {
  const apiErro = toApiError(erro, fallback);
  const codigo = apiErro.codigo;
  const detalhado =
    codigo === CODIGO_VALIDACAO ? apiErro.mensagensDetalhes.join(" ") : "";
  return (codigo && MENSAGENS_POR_CODIGO[codigo]) || detalhado || apiErro.mensagem;
}

/** O erro é de autorização/escopo? Decide o ícone do `EstadoErro`. */
export function ehErroDeAutorizacao(erro: unknown): boolean {
  const apiErro = toApiError(erro);
  return (
    apiErro.status === 403 ||
    (!!apiErro.codigo &&
      (apiErro.codigo in MENSAGENS_POR_CODIGO ||
        CODIGOS_DE_BUG_DE_TELA.has(apiErro.codigo)))
  );
}

export interface OpcoesErroApi {
  /** Título do toast. Default: "Não foi possível concluir". */
  titulo?: string;
  /** Mensagem usada quando o erro não traz nenhuma. */
  fallback?: string;
}

/**
 * Traduz um erro de API em toast.
 *
 * Recebe `unknown` (o que um `catch`/`onError` entrega) e normaliza com
 * `toApiError`, então serve tanto para services já migrados quanto para os que
 * ainda lançam `Error` cru.
 *
 * Uso:
 * ```ts
 * const mostrarErro = useErroApi();
 * // ...
 * onError: (erro) => mostrarErro(erro, { titulo: "Erro ao alterar cargo" }),
 * ```
 */
export function useErroApi() {
  const { toast } = useToast();

  return useCallback(
    (erro: unknown, opcoes: OpcoesErroApi = {}): ApiError => {
      const apiErro = toApiError(erro, opcoes.fallback);
      const codigo = apiErro.codigo;

      if (env.isDevelopment && codigo && CODIGOS_DE_BUG_DE_TELA.has(codigo)) {
        console.error(
          `[useErroApi] ${codigo}: a tela ofereceu algo fora do escopo do usuário.`,
          apiErro,
        );
      }

      const descricao = mensagemErroApi(apiErro, opcoes.fallback);

      toast({
        title: opcoes.titulo ?? TITULO_PADRAO,
        description: descricao,
        variant: "destructive",
      });

      return apiErro;
    },
    [toast],
  );
}
