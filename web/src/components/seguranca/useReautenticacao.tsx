import { useCallback, useRef, useState, type ReactNode } from "react";

import { ReautenticarDialog } from "@/components/seguranca/ReautenticarDialog";
import { toApiError } from "@/lib/apiError";

/**
 * Executa uma ação sensível. Se a API pedir reautenticação, abre a caixa de
 * senha (e código), confirma e repete a ação uma vez.
 *
 * ```tsx
 * const { executar, dialogo } = useReautenticacao();
 * await executar(() => authService.novosCodigosRecuperacao());
 * return <>{dialogo}...</>;
 * ```
 */
export function useReautenticacao(): { executar: <T>(acao: () => Promise<T>) => Promise<T>; dialogo: ReactNode } {
  const [aberto, setAberto] = useState(false);
  const pendente = useRef<{ confirmar: () => void; cancelar: (erro: unknown) => void } | null>(null);

  const executar = useCallback(async <T,>(acao: () => Promise<T>): Promise<T> => {
    try {
      return await acao();
    } catch (erro) {
      if (toApiError(erro).codigo !== "REAUTENTICACAO_NECESSARIA") throw erro;

      await new Promise<void>((confirmar, cancelar) => {
        pendente.current = { confirmar, cancelar };
        setAberto(true);
      });

      return acao();
    }
  }, []);

  const dialogo = (
    <ReautenticarDialog
      aberto={aberto}
      onConfirmado={() => {
        setAberto(false);
        pendente.current?.confirmar();
        pendente.current = null;
      }}
      onCancelar={() => {
        setAberto(false);
        pendente.current?.cancelar(new Error("Confirmação cancelada."));
        pendente.current = null;
      }}
    />
  );

  return { executar, dialogo };
}
