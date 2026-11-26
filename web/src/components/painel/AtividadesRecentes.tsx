import { useQuery } from "@tanstack/react-query";
import { FileText, Receipt } from "lucide-react";
import { Link } from "react-router-dom";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Loading } from "@/components/ui/loading";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { painelService } from "@/services/painelService";

export function AtividadesRecentes({ contaId, empresaId }: { contaId: string; empresaId?: number }) {
  const { can } = usePermissao();
  const visivel = contaId !== "" && (can("guias.ver") || can("documentos.ver"));
  const atividades = useQuery({
    queryKey: queryKeys.painel.atividadesRecentes(contaId, empresaId),
    queryFn: () => painelService.atividadesRecentes(contaId, empresaId),
    enabled: visivel,
  });

  if (!visivel) return null;

  return (
    <section aria-labelledby="titulo-atividades-recentes" className="rounded-xl border bg-card p-5">
      <h2 id="titulo-atividades-recentes" className="font-titulo text-xl font-bold">Atividades recentes</h2>
      {atividades.isPending && <Loading className="py-4" />}
      {atividades.isError && <EstadoErro erro={atividades.error} onTentarNovamente={() => void atividades.refetch()} />}
      {atividades.data?.length === 0 && <p className="mt-2 text-sm text-muted-foreground">Nenhuma guia ou documento enviado.</p>}
      {Boolean(atividades.data?.length) && (
        <ul className="mt-2 divide-y">
          {atividades.data?.map((atividade) => {
            const guia = atividade.tipo === "guia";
            const Icone = guia ? Receipt : FileText;
            const aba = guia ? "guias" : "documentos";
            return (
              <li key={`${atividade.tipo}-${atividade.id}`} className="flex items-start gap-3 py-3 text-sm">
                <Icone aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                <div className="min-w-0 flex-1">
                  <Link className="break-words font-semibold hover:underline" to={`/empresas/${atividade.empresaId}?aba=${aba}`}>
                    {atividade.titulo}
                  </Link>
                  {empresaId === undefined && <p className="text-muted-foreground">{atividade.empresaNome}</p>}
                </div>
                <time className="shrink-0 text-muted-foreground" dateTime={atividade.enviadoEm}>
                  {new Date(atividade.enviadoEm).toLocaleDateString("pt-BR")}
                </time>
              </li>
            );
          })}
        </ul>
      )}
    </section>
  );
}
