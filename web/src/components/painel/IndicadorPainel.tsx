import type { ReactNode } from "react";
import type { LucideIcon } from "lucide-react";

import { cn } from "@/lib/utils";

export function IndicadorPainel({ titulo, icone: Icone, children, detalhe, cor = "primaria" }: {
  titulo: string;
  icone: LucideIcon;
  children: ReactNode;
  detalhe?: ReactNode;
  cor?: "primaria" | "verde" | "ambar";
}) {
  return (
    <div className="min-w-0 bg-card px-4 py-5 sm:px-5">
      <div className="flex items-center gap-2.5">
        <span className={cn("flex size-8 shrink-0 items-center justify-center rounded-lg", {
          primaria: "bg-secondary text-secondary-foreground",
          verde: "bg-success/10 text-success-texto",
          ambar: "bg-warning/10 text-warning-texto",
        }[cor])}>
          <Icone className="size-[17px]" aria-hidden="true" />
        </span>
        <h3 className="text-sm font-medium text-muted-foreground">{titulo}</h3>
      </div>
      <div className="mt-3 break-words font-titulo text-[26px] font-semibold leading-tight tracking-tight tabular-nums xl:text-[29px]">{children}</div>
      {detalhe && <div className="mt-2 text-[13px] leading-snug text-muted-foreground">{detalhe}</div>}
    </div>
  );
}
