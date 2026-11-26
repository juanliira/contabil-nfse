import { useState } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { FileText, Receipt } from "lucide-react";

import { StatusNota } from "@/components/notas/StatusNota";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Valor } from "@/components/shared/Valor";
import { Loading } from "@/components/ui/loading";
import { usePermissao } from "@/hooks/usePermissao";
import { competenciaCurta } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { cn } from "@/lib/utils";
import { painelService } from "@/services/painelService";
import type { NotaFiscal } from "@/types";

type Filtro = "notas" | "arquivos";

/**
 * Atividade recente (D19): as últimas notas e as guias e documentos enviados, com
 * filtro. Só o que existe; vazio diz que não há nada.
 */
export function AtividadeRecente({ contaId, notas, empresaId }: { contaId: string; notas: NotaFiscal[]; empresaId?: number }) {
  const { can } = usePermissao();
  const veArquivos = contaId !== "" && (can("guias.ver") || can("documentos.ver"));
  const [filtro, setFiltro] = useState<Filtro>("notas");
  const arquivos = useQuery({
    queryKey: queryKeys.painel.atividadesRecentes(contaId, empresaId),
    queryFn: () => painelService.atividadesRecentes(contaId, empresaId),
    enabled: veArquivos && filtro === "arquivos",
  });
  const filtros: { id: Filtro; nome: string }[] = [{ id: "notas", nome: "Notas" }, ...(veArquivos ? [{ id: "arquivos" as const, nome: "Guias e documentos" }] : [])];

  return (
    <section aria-labelledby="titulo-atividade" className="space-y-2">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 id="titulo-atividade" className="text-[16px] font-semibold">Atividade recente</h2>
        <div className="flex items-center gap-3">
          {filtros.length > 1 && (
            <div className="flex rounded-[10px] border p-[3px]" role="group" aria-label="Filtrar atividade">
              {filtros.map((f) => (
                <button
                  key={f.id}
                  type="button"
                  aria-pressed={filtro === f.id}
                  onClick={() => setFiltro(f.id)}
                  className={cn("h-8 rounded-lg px-3 text-[13px] transition-colors", filtro === f.id ? "bg-accent font-medium text-foreground" : "text-muted-foreground hover:text-foreground")}
                >
                  {f.nome}
                </button>
              ))}
            </div>
          )}
          <Link to={empresaId ? `/notas?empresa=${empresaId}` : "/notas"} className="text-[13.5px] font-semibold hover:underline">
            Ver tudo
          </Link>
        </div>
      </div>

      {filtro === "notas" &&
        (notas.length === 0 ? (
          <p className="border-t py-5 text-[14px] text-muted-foreground">Nenhuma nota emitida ainda.</p>
        ) : (
          <ul aria-label="Últimas notas" role="list">
            {notas.map((n) => (
              <li key={n.id} className="border-t">
                <Link to={`/notas/${n.empresa?.id ?? empresaId}/${n.id}`} className="flex flex-wrap items-center gap-x-3.5 gap-y-1.5 py-3 transition-colors hover:bg-accent/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:flex-nowrap">
                  {n.empresa ? (
                    <AvatarIniciais nome={n.empresa.nome} />
                  ) : (
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted"><FileText className="h-4 w-4" aria-hidden="true" /></span>
                  )}
                  <span className="min-w-0 flex-1 basis-48">
                    <span className="block truncate text-[14px]">
                      {n.numeroNfse ? `Nota nº ${n.numeroNfse}` : `DPS ${n.numeroDps}`} para {n.tomador?.nome ?? "tomador não identificado"}
                    </span>
                    <span className="block truncate text-[12.5px] text-muted-foreground">
                      {competenciaCurta(n.competencia)}
                      {n.empresa ? ` · ${n.empresa.nome}` : ""}
                    </span>
                  </span>
                  <Valor decimal={n.valorServico} className="text-[14.5px]" />
                  <StatusNota status={n.status} />
                </Link>
              </li>
            ))}
          </ul>
        ))}

      {filtro === "arquivos" && (
        <>
          {arquivos.isPending && <Loading className="py-4" />}
          {arquivos.isError && <EstadoErro erro={arquivos.error} onTentarNovamente={() => void arquivos.refetch()} />}
          {arquivos.data?.length === 0 && <p className="border-t py-5 text-[14px] text-muted-foreground">Nenhuma guia ou documento enviado.</p>}
          {Boolean(arquivos.data?.length) && (
            <ul aria-label="Guias e documentos enviados" role="list">
              {arquivos.data?.map((a) => {
                const guia = a.tipo === "guia";
                const Icone = guia ? Receipt : FileText;
                return (
                  <li key={`${a.tipo}-${a.id}`} className="border-t">
                    <Link to={`/empresas/${a.empresaId}?aba=${guia ? "guias" : "documentos"}`} className="flex items-center gap-3.5 py-3 transition-colors hover:bg-accent/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
                      <AvatarIniciais nome={a.empresaNome} />
                      <span className="min-w-0 flex-1">
                        <span className="block truncate text-[14px]">{a.titulo}</span>
                        <span className="block truncate text-[12.5px] text-muted-foreground">
                          {new Date(a.enviadoEm).toLocaleDateString("pt-BR")}
                          {empresaId === undefined ? ` · ${a.empresaNome}` : ""}
                        </span>
                      </span>
                      <span className={cn("flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[12px] font-medium", guia ? "bg-destaque/15 text-destaque-texto" : "bg-muted text-muted-foreground-strong")}>
                        <Icone className="h-3 w-3" aria-hidden="true" />
                        {guia ? "Guia" : "Documento"}
                      </span>
                    </Link>
                  </li>
                );
              })}
            </ul>
          )}
        </>
      )}
    </section>
  );
}
