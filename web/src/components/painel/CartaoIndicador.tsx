import type { ReactNode } from "react";
import type { LucideIcon } from "lucide-react";

import { cn } from "@/lib/utils";

export type CorDestaque = "azul" | "verde" | "laranja";

const CORES_ICONE: Record<CorDestaque, string> = {
  azul: "bg-destaque/15 text-destaque-texto",
  verde: "bg-success/15 text-success-texto",
  laranja: "bg-warning/15 text-warning-texto",
};

interface Props {
  titulo: string;
  icone: LucideIcon;
  cor: CorDestaque;
  valor: ReactNode;
  /** Linha de baixo: o número em destaque e o texto que o explica ("+9 sobre outubro"). */
  destaque?: { texto: string; tom: "positivo" | "alerta" | "neutro" };
  complemento?: string;
}

/** Indicador do painel (D19): cartão com hachura suave, ícone colorido e a tendência. */
export function CartaoIndicador({ titulo, icone: Icone, cor, valor, destaque, complemento }: Props) {
  return (
    <div className="hachura-suave rounded-2xl border bg-card p-5">
      <div className="flex items-center justify-between gap-3 text-[13.5px] text-muted-foreground">
        <span>{titulo}</span>
        <span className={cn("flex h-7 w-7 items-center justify-center rounded-lg", CORES_ICONE[cor])}>
          <Icone className="h-4 w-4" aria-hidden="true" />
        </span>
      </div>
      <div className="num mt-3 text-[32px] font-semibold leading-none tracking-[-0.02em]">{valor}</div>
      {(destaque || complemento) && (
        <p className="mt-3 text-[13px] text-muted-foreground">
          {destaque && (
            <span
              className={cn(
                "mr-1 font-semibold",
                destaque.tom === "positivo" && "text-success-texto",
                destaque.tom === "alerta" && "text-warning-texto",
                destaque.tom === "neutro" && "text-foreground",
              )}
            >
              {destaque.texto}
            </span>
          )}
          {complemento}
        </p>
      )}
    </div>
  );
}
