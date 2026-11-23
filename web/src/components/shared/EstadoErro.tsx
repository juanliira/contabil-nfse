import { AlertTriangle, SearchX, ShieldAlert } from "lucide-react";

import { EmptyState } from "@/components/ui/empty-state";
import { ehErroDeAutorizacao, mensagemErroApi } from "@/hooks/useErroApi";
import { toApiError } from "@/lib/apiError";

interface EstadoErroProps {
  /** O erro cru — de um `useQuery`, `catch` ou `onError`. */
  erro: unknown;
  /** Título do bloco. Default: "Não foi possível carregar". */
  titulo?: string;
  /** Mensagem quando o erro não traz nenhuma. */
  fallback?: string;
  /**
   * Título quando a resposta é **404**.
   *
   * Fora do escopo, a API responde 404 de propósito (a existência do registro
   * não vaza) — é estado de "não encontrado", não erro genérico (RF2 §3.4).
   */
  titulo404?: string;
  /** Se passado, mostra o botão "Tentar novamente". */
  onTentarNovamente?: () => void;
  /**
   * Ação alternativa, para estados em que **repetir não resolve** — o "sem
   * unidade acessível" do RF3 é o caso: a chamada foi bem-sucedida, só não há o
   * que mostrar até alguém conceder acesso. Vence `onTentarNovamente`.
   */
  onIrPara?: { rotulo: string; acao: () => void };
}

/**
 * Erro **na área da listagem**, não só no toast (RF2 §3.3).
 *
 * Um 403 de escopo (`ESCOPO_MEDICO_INDISPONIVEL`, `PROIBIDO`) precisa virar
 * estado de tela: uma grade vazia sem explicação faz o usuário achar que não há
 * dados. O texto é o **mesmo** do toast (`mensagemErroApi`), então as duas
 * superfícies nunca divergem.
 */
export function EstadoErro({
  erro,
  titulo = "Não foi possível carregar",
  fallback,
  titulo404,
  onTentarNovamente,
  onIrPara,
}: EstadoErroProps) {
  const naoEncontrado = toApiError(erro).status === 404;
  const autorizacao = ehErroDeAutorizacao(erro);

  const icone = naoEncontrado
    ? SearchX
    : autorizacao
      ? ShieldAlert
      : AlertTriangle;

  return (
    <EmptyState
      icon={icone}
      title={naoEncontrado ? (titulo404 ?? "Não encontrado") : titulo}
      description={mensagemErroApi(erro, fallback)}
      action={
        onIrPara
          ? { label: onIrPara.rotulo, onClick: onIrPara.acao }
          : // Em 404 não há o que repetir: o registro não existe para este usuário.
            onTentarNovamente && !naoEncontrado
            ? { label: "Tentar novamente", onClick: onTentarNovamente }
            : undefined
      }
    />
  );
}
