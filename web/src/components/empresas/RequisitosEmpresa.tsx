import { Check } from "lucide-react";

import { cn } from "@/lib/utils";
import type { EmpresaLista, PendenciaEmpresa } from "@/types";

/** Os 5 requisitos da RN1 para a empresa emitir, na ordem em que o escritório resolve. */
const REQUISITOS: { rotulo: string; pendencias: PendenciaEmpresa["codigo"][] }[] = [
  { rotulo: "Inscrição municipal", pendencias: ["SEM_INSCRICAO_MUNICIPAL"] },
  { rotulo: "Município", pendencias: ["SEM_MUNICIPIO"] },
  { rotulo: "Anexo do Simples", pendencias: ["SEM_ANEXO"] },
  { rotulo: "Atividade", pendencias: ["SEM_ATIVIDADE"] },
  { rotulo: "Certificado A1", pendencias: ["SEM_CERTIFICADO", "CERTIFICADO_VENCIDO"] },
];

function requisitosCumpridos(empresa: EmpresaLista): boolean[] {
  const faltando = new Set(empresa.pendencias.map((p) => p.codigo));
  return REQUISITOS.map((r) => !r.pendencias.some((c) => faltando.has(c)));
}

/**
 * Cinco marcas, uma por requisito. `compacto` (lista): só a régua e "4 de 5".
 * Completo (página da empresa): a régua com o nome de cada requisito.
 */
export function RequisitosEmpresa({ empresa, compacto = false }: { empresa: EmpresaLista; compacto?: boolean }) {
  const cumpridos = requisitosCumpridos(empresa);
  const total = cumpridos.filter(Boolean).length;
  const resumo = `${total} de ${REQUISITOS.length} requisitos para emitir`;

  if (compacto) {
    return (
      <div className="flex items-center gap-2.5" title={resumo}>
        <div className="flex gap-1" aria-hidden="true">
          {cumpridos.map((ok, i) => (
            <span key={REQUISITOS[i].rotulo} className={cn("h-1.5 w-5 rounded-full", ok ? "bg-success" : "bg-border")} />
          ))}
        </div>
        <span className="num font-mono text-[12px] text-muted-foreground">
          {total}/{REQUISITOS.length}
          <span className="sr-only"> requisitos para emitir</span>
        </span>
      </div>
    );
  }

  return (
    <ol className="grid grid-cols-2 gap-2 lg:grid-cols-5" aria-label={resumo}>
      {REQUISITOS.map((r, i) => (
        <li
          key={r.rotulo}
          className={cn(
            "flex items-center gap-2 rounded-lg border px-3 py-2 text-[13px] last:col-span-2 lg:last:col-span-1",
            cumpridos[i] ? "border-success/25 bg-success/[0.06] text-foreground" : "border-dashed bg-card text-muted-foreground",
          )}
        >
          <span
            className={cn(
              "flex h-4 w-4 shrink-0 items-center justify-center rounded-full",
              cumpridos[i] ? "bg-success text-success-foreground" : "border-[1.5px] border-muted-foreground/50",
            )}
          >
            {cumpridos[i] && <Check className="h-3 w-3" strokeWidth={3} aria-hidden="true" />}
          </span>
          <span>
            {r.rotulo}
            <span className="sr-only">{cumpridos[i] ? ": ok" : ": falta"}</span>
          </span>
        </li>
      ))}
    </ol>
  );
}
