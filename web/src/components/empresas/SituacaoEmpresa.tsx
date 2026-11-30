import { AlertTriangle, CheckCircle2, ShieldAlert } from "lucide-react";

import { Badge } from "@/components/ui/badge";
import type { EmpresaLista } from "@/types";

/** Selo da lista: pronta para emitir, pendências ou certificado vencendo. Sempre ícone + texto. */
export function SituacaoEmpresa({ empresa }: { empresa: EmpresaLista }) {
  if (!empresa.ativa) {
    return <Badge variant="neutro">Desativada</Badge>;
  }

  if (empresa.pendencias.length > 0) {
    return (
      <Badge variant="alerta" className="gap-1">
        <AlertTriangle className="h-3 w-3" aria-hidden="true" />
        {empresa.pendencias.length === 1 ? "1 pendência" : `${empresa.pendencias.length} pendências`}
      </Badge>
    );
  }

  const dias = empresa.certificado?.diasParaVencer ?? 999;
  if (dias <= 30) {
    return (
      <Badge variant="alerta" className="gap-1">
        <ShieldAlert className="h-3 w-3" aria-hidden="true" />
        Certificado vence em {dias} {dias === 1 ? "dia" : "dias"}
      </Badge>
    );
  }

  return (
    <Badge variant="sucesso" className="gap-1">
      <CheckCircle2 className="h-3 w-3" aria-hidden="true" />
      Pronta para emitir
    </Badge>
  );
}
