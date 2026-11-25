import { AlertTriangle, Ban, CheckCircle2, Clock, Loader2, RefreshCw, XCircle, type LucideIcon } from "lucide-react";

import { Badge, type BadgeProps } from "@/components/ui/badge";
import type { StatusNota as Status } from "@/types";

const VISUAL: Record<Status, { variante: BadgeProps["variant"]; icone: LucideIcon; rotulo: string; gira?: boolean }> = {
  agendada: { variante: "neutro", icone: Clock, rotulo: "Agendada" },
  processando: { variante: "alerta", icone: Loader2, rotulo: "Emitindo", gira: true },
  incerta: { variante: "alerta", icone: RefreshCw, rotulo: "Confirmando com a Sefin" },
  autorizada: { variante: "sucesso", icone: CheckCircle2, rotulo: "Autorizada" },
  rejeitada: { variante: "erro", icone: XCircle, rotulo: "Recusada" },
  cancelada: { variante: "neutro", icone: Ban, rotulo: "Cancelada" },
  substituida: { variante: "neutro", icone: AlertTriangle, rotulo: "Substituída" },
};

/** Selo do status da nota: sempre ícone e texto (nunca só cor). */
export function StatusNota({ status }: { status: Status }) {
  const v = VISUAL[status];
  const Icone = v.icone;

  return (
    <Badge variant={v.variante} className="gap-1 whitespace-nowrap">
      <Icone className={v.gira ? "h-3 w-3 animate-spin motion-reduce:animate-none" : "h-3 w-3"} aria-hidden="true" />
      {v.rotulo}
    </Badge>
  );
}
