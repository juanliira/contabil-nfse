import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";

import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { TIPOS_GUIA } from "@/lib/guias";
import { paraDecimal } from "@/lib/moeda";
import { queryKeys } from "@/lib/queryKeys";
import { guiaService } from "@/services/guiaService";
import type { EmpresaLista, TipoGuia } from "@/types";

interface Props {
  contaId: string;
  /** Empresa fixa (aba da empresa); sem ela, escolhe na lista. */
  empresaId?: number;
  empresas: EmpresaLista[];
  onFechar: () => void;
}

function mesAnterior(): string {
  const d = new Date();
  d.setDate(1);
  d.setMonth(d.getMonth() - 1);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}`;
}

/** O escritório sobe a guia (M6): PDF obrigatório; o código de barras facilita o pagamento. */
export function NovaGuiaDialog({ contaId, empresaId, empresas, onFechar }: Props) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [empresa, setEmpresa] = useState<number | undefined>(empresaId ?? (empresas.length === 1 ? empresas[0].id : undefined));
  const [tipo, setTipo] = useState<TipoGuia>("das");
  const [competencia, setCompetencia] = useState(mesAnterior());
  const [vencimento, setVencimento] = useState("");
  const [valorTexto, setValorTexto] = useState("");
  const [codigo, setCodigo] = useState("");
  const [arquivo, setArquivo] = useState<File | null>(null);
  const [erro, setErro] = useState("");

  const enviar = useMutation({
    mutationFn: () => {
      const valor = paraDecimal(valorTexto);
      if (!empresa || !vencimento || !arquivo || valor === null || valor === "0.00") {
        throw new Error("CAMPOS");
      }
      return guiaService.criar(contaId, empresa, { tipo, competencia, vencimento, valor, codigoBarras: codigo.replace(/\D/g, "") || undefined, arquivo });
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: queryKeys.painel.todasAtividades(contaId) });
      await queryClient.invalidateQueries({ queryKey: queryKeys.guias.todos(contaId) });
      toast({ title: "Guia enviada", description: "O cliente já vê no painel." });
      onFechar();
    },
    onError: (e) => {
      if (e instanceof Error && e.message === "CAMPOS") {
        setErro("Preencha empresa, vencimento, valor e o PDF da guia.");
        return;
      }
      mostrarErro(e, { titulo: "Não foi possível enviar a guia" });
    },
  });

  const digitos = codigo.replace(/\D/g, "").length;

  return (
    <Dialog open onOpenChange={(a) => !a && onFechar()}>
      <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Nova guia</DialogTitle>
          <DialogDescription>O cliente vê a guia no painel, copia o código e marca como paga.</DialogDescription>
        </DialogHeader>
        <form
          id="form-guia"
          className="space-y-4"
          noValidate
          onSubmit={(e) => {
            e.preventDefault();
            setErro("");
            enviar.mutate();
          }}
        >
          {empresaId === undefined && (
            <div className="space-y-1.5">
              <Label htmlFor="guia-empresa">Empresa</Label>
              <Select value={empresa ? String(empresa) : undefined} onValueChange={(v) => setEmpresa(Number(v))}>
                <SelectTrigger id="guia-empresa" className="h-10">
                  <SelectValue placeholder="Escolha a empresa" />
                </SelectTrigger>
                <SelectContent>
                  {empresas.map((e) => (
                    <SelectItem key={e.id} value={String(e.id)}>
                      {e.nomeExibicao}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          )}
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="guia-tipo">Tipo</Label>
              <Select value={tipo} onValueChange={(v) => setTipo(v as TipoGuia)}>
                <SelectTrigger id="guia-tipo" className="h-10">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {TIPOS_GUIA.map((t) => (
                    <SelectItem key={t.valor} value={t.valor}>
                      {t.rotulo}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="guia-competencia">Competência</Label>
              <Input id="guia-competencia" type="month" value={competencia} onChange={(e) => setCompetencia(e.target.value)} className="h-10" />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="guia-vencimento">Vencimento</Label>
              <Input id="guia-vencimento" type="date" value={vencimento} onChange={(e) => setVencimento(e.target.value)} className="h-10" />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="guia-valor">Valor</Label>
              <Input id="guia-valor" inputMode="decimal" placeholder="0,00" value={valorTexto} onChange={(e) => setValorTexto(e.target.value.replace(/[^\d.,]/g, ""))} className="num h-10" />
            </div>
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="guia-codigo">
              Código de barras ou linha digitável <span className="font-normal text-muted-foreground">(opcional)</span>
            </Label>
            <Input id="guia-codigo" inputMode="numeric" value={codigo} onChange={(e) => setCodigo(e.target.value)} className="ident h-10" />
            <p className="text-xs text-muted-foreground">Cole como está no PDF. {digitos > 0 ? `${digitos} dígitos (44, 47 ou 48).` : "É o que o cliente copia para pagar no banco."}</p>
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="guia-arquivo">PDF da guia</Label>
            <Input id="guia-arquivo" type="file" accept="application/pdf,.pdf" onChange={(e) => setArquivo(e.target.files?.[0] ?? null)} className="h-10" />
          </div>
          {erro && (
            <p role="alert" className="text-sm text-destructive">
              {erro}
            </p>
          )}
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={onFechar}>
            Cancelar
          </Button>
          <Button type="submit" form="form-guia" disabled={enviar.isPending}>
            {enviar.isPending ? "Enviando…" : "Enviar guia"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
