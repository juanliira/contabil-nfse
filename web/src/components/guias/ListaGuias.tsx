import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Check, Copy, Download, MoreHorizontal, Undo2 } from "lucide-react";

import { SituacaoGuia } from "@/components/guias/SituacaoGuia";
import { ConfirmarAcaoDialog } from "@/components/shared/ConfirmarAcaoDialog";
import { Valor } from "@/components/shared/Valor";
import { Button } from "@/components/ui/button";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { formatarData, prazoRelativo } from "@/lib/datas";
import { formatarCodigoBarras } from "@/lib/guias";
import { competenciaCurta } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { guiaService } from "@/services/guiaService";
import { salvarArquivo } from "@/services/notaService";
import type { Guia } from "@/types";

interface Props {
  contaId: string;
  guias: Guia[];
  /** Na lista de todas as empresas (escritório) mostra de quem é a guia. */
  mostrarEmpresa?: boolean;
  /** Empresa fixa (aba da empresa); sem ela, cada guia traz a sua. */
  empresaId?: number;
}

/** Guias com as ações do dia a dia: baixar, copiar o código, marcar como paga (M6). */
export function ListaGuias({ contaId, guias, mostrarEmpresa = false, empresaId }: Props) {
  const queryClient = useQueryClient();
  const { can } = usePermissao();
  const podePagar = can("guias.pagar");
  const podeExcluir = can("guias.gerenciar");
  const { toast } = useToast();
  const mostrarErro = useErroApi();
  const [excluir, setExcluir] = useState<Guia | null>(null);
  const [baixando, setBaixando] = useState<number | null>(null);

  const daGuia = (g: Guia) => empresaId ?? g.empresa?.id ?? 0;
  const atualizar = () => queryClient.invalidateQueries({ queryKey: queryKeys.guias.todos(contaId) });

  const pagamento = useMutation({
    mutationFn: ({ guia, pagar }: { guia: Guia; pagar: boolean }) =>
      pagar ? guiaService.marcarPaga(contaId, daGuia(guia), guia.id) : guiaService.desfazerPagamento(contaId, daGuia(guia), guia.id),
    onSuccess: (_, { pagar }) => {
      toast({ title: pagar ? "Guia marcada como paga" : "Pagamento desfeito" });
      return atualizar();
    },
    onError: (e) => mostrarErro(e, { titulo: "Não foi possível atualizar a guia" }),
  });

  const remover = useMutation({
    mutationFn: (guia: Guia) => guiaService.excluir(contaId, daGuia(guia), guia.id),
    onSuccess: () => {
      toast({ title: "Guia excluída" });
      setExcluir(null);
      return Promise.all([atualizar(), queryClient.invalidateQueries({ queryKey: queryKeys.painel.todasAtividades(contaId) })]);
    },
    onError: (e) => mostrarErro(e, { titulo: "Não foi possível excluir" }),
  });

  const baixar = async (g: Guia) => {
    setBaixando(g.id);
    try {
      salvarArquivo(await guiaService.arquivo(contaId, daGuia(g), g.id), `${g.tipo}-${g.competencia}.pdf`);
    } catch (erro) {
      mostrarErro(erro, { titulo: "Não foi possível baixar" });
    } finally {
      setBaixando(null);
    }
  };

  const copiar = async (g: Guia) => {
    if (!g.codigoBarras) return;
    try {
      await navigator.clipboard.writeText(g.codigoBarras);
      toast({ title: "Código copiado", description: "Cole no app do banco para pagar." });
    } catch {
      toast({ title: "Não foi possível copiar", variant: "destructive" });
    }
  };

  return (
    <>
      <ul className="divide-y rounded-2xl border bg-card shadow-folha" aria-label="Guias">
        {guias.map((g) => (
          <li key={g.id} className="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4">
            <div className="min-w-0 flex-1 basis-56">
              <p className="font-medium">
                {g.tipoRotulo} · {competenciaCurta(`${g.competencia}-01`)}
              </p>
              <p className="text-[13px] text-muted-foreground">
                {mostrarEmpresa && g.empresa ? `${g.empresa.nome} · ` : ""}
                {g.situacao === "paga" && g.pagaEm ? `Paga em ${formatarData(g.pagaEm)}` : `Vence ${formatarData(g.vencimento)} (${prazoRelativo(g.vencimento)})`}
              </p>
              {g.codigoBarras && g.situacao !== "paga" && (
                <p className="ident mt-1 break-all text-[12px] text-muted-foreground">{formatarCodigoBarras(g.codigoBarras)}</p>
              )}
              {g.codigoConfere === false && g.situacao !== "paga" && (
                <p className="mt-1 text-[12px] text-warning-texto">Os dígitos de conferência não batem: confira o código no PDF antes de pagar.</p>
              )}
            </div>
            <Valor decimal={g.valor} className="text-[20px]" />
            <SituacaoGuia situacao={g.situacao} />
            <div className="flex items-center gap-1.5">
              {g.codigoBarras && g.situacao !== "paga" && (
                <Button variant="outline" size="sm" className="gap-1.5" onClick={() => void copiar(g)}>
                  <Copy className="h-3.5 w-3.5" aria-hidden="true" />
                  Copiar código
                </Button>
              )}
              <Button variant="outline" size="sm" className="gap-1.5" disabled={baixando === g.id} onClick={() => void baixar(g)} aria-label={`Baixar PDF da guia ${g.tipoRotulo} ${g.competencia}`}>
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                PDF
              </Button>
              {podePagar && g.situacao !== "paga" && (
                <Button size="sm" className="gap-1.5" disabled={pagamento.isPending} onClick={() => pagamento.mutate({ guia: g, pagar: true })}>
                  <Check className="h-3.5 w-3.5" aria-hidden="true" />
                  Marcar como paga
                </Button>
              )}
              {(podeExcluir || (podePagar && g.situacao === "paga")) && (
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon" aria-label={`Mais ações da guia ${g.tipoRotulo} ${g.competencia}`}>
                      <MoreHorizontal className="h-4 w-4" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end">
                    {podePagar && g.situacao === "paga" && (
                      <DropdownMenuItem onClick={() => pagamento.mutate({ guia: g, pagar: false })}>
                        <Undo2 className="mr-2 h-4 w-4" aria-hidden="true" />
                        Desfazer pagamento
                      </DropdownMenuItem>
                    )}
                    {podeExcluir && (
                      <DropdownMenuItem className="text-destructive focus:text-destructive" onClick={() => setExcluir(g)}>
                        Excluir guia
                      </DropdownMenuItem>
                    )}
                  </DropdownMenuContent>
                </DropdownMenu>
              )}
            </div>
          </li>
        ))}
      </ul>
      <ConfirmarAcaoDialog
        aberto={excluir !== null}
        onAbertoChange={(a) => !a && setExcluir(null)}
        titulo="Excluir a guia?"
        descricao="O PDF é apagado. Use quando a guia foi enviada por engano; para uma guia paga, prefira manter o registro."
        rotuloConfirmar="Excluir"
        destrutiva
        onConfirmar={() => excluir && remover.mutate(excluir)}
      />
    </>
  );
}
