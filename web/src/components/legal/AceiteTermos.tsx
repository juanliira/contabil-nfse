import { forwardRef, type InputHTMLAttributes } from "react";
import { Link } from "react-router-dom";

import { CampoErro } from "@/components/shared/CampoErro";

/** Caixa de aceite dos Termos de Uso e da Política de Privacidade (cadastro e convite). */
export const AceiteTermos = forwardRef<HTMLInputElement, InputHTMLAttributes<HTMLInputElement> & { erro?: string }>(function AceiteTermos(
  { erro, ...props },
  ref,
) {
  return (
    <div>
      <label htmlFor="aceiteTermos" className="flex cursor-pointer items-start gap-2.5 text-[13px] leading-snug text-muted-foreground-strong">
        <input
          id="aceiteTermos"
          type="checkbox"
          ref={ref}
          aria-invalid={erro ? true : undefined}
          className="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-primary"
          {...props}
        />
        <span>
          Li e aceito os{" "}
          <Link to="/termos" target="_blank" className="font-medium text-primary underline-offset-2 hover:underline">
            Termos de Uso
          </Link>{" "}
          e a{" "}
          <Link to="/privacidade" target="_blank" className="font-medium text-primary underline-offset-2 hover:underline">
            Política de Privacidade
          </Link>
          .
        </span>
      </label>
      <CampoErro mensagem={erro} />
    </div>
  );
});
