import { AlertTriangle, CheckCircle2, Clock } from "lucide-react";

import { Badge } from "@/components/ui/badge";
import type { SituacaoGuia as Situacao } from "@/types";

/** Situação da guia: sempre ícone e texto, nunca só cor. */
export function SituacaoGuia({ situacao }: { situacao: Situacao }) {
  if (situacao === "paga") {
    return (
      <Badge variant="sucesso" className="gap-1 whitespace-nowrap">
        <CheckCircle2 className="h-3 w-3" aria-hidden="true" />
        Paga
      </Badge>
    );
  }
  if (situacao === "atrasada") {
    return (
      <Badge variant="erro" className="gap-1 whitespace-nowrap">
        <AlertTriangle className="h-3 w-3" aria-hidden="true" />
        Atrasada
      </Badge>
    );
  }
  return (
    <Badge variant="alerta" className="gap-1 whitespace-nowrap">
      <Clock className="h-3 w-3" aria-hidden="true" />A vencer
    </Badge>
  );
}
