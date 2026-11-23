import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { z } from "zod";
import { FileText, Plus } from "lucide-react";

import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Textarea } from "@/components/ui/textarea";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { queryKeys } from "@/lib/queryKeys";
import { empresaService } from "@/services/empresaService";
import type { TextoDescricao } from "@/types";

const schema = z.object({
  titulo: z.string().trim().min(2, "Dê um nome curto.").max(80),
  texto: z.string().trim().min(3, "Escreva o texto.").max(2000),
});

type Dados = z.infer<typeof schema>;

interface Props {
  contaId: string;
  empresaId: number;
  podeEditar: boolean;
}

/** Descrições prontas para a nota, com variáveis trocadas na emissão. */
export function AbaTextos({ contaId, empresaId, podeEditar }: Props) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [editando, setEditando] = useState<TextoDescricao | "novo" | null>(null);
  const chave = queryKeys.empresas.textos(contaId, empresaId);

  const lista = useQuery({ queryKey: chave, queryFn: () => empresaService.listarTextos(contaId, empresaId) });

  const remover = useMutation({
    mutationFn: (id: number) => empresaService.removerTexto(contaId, empresaId, id),
    onSuccess: () => {
      toast({ title: "Texto removido" });
      return queryClient.invalidateQueries({ queryKey: chave });
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao remover" }),
  });

  if (lista.isLoading) return <Loading className="py-10" />;
  if (lista.isError) return <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />;

  const variaveis = lista.data?.variaveis ?? [];

  return (
    <div className="space-y-4">
      {podeEditar && (
        <Button onClick={() => setEditando("novo")} className="gap-2">
          <Plus className="h-4 w-4" aria-hidden="true" />
          Novo texto
        </Button>
      )}

      {lista.data?.textos.length === 0 ? (
        <EmptyState icon={FileText} title="Nenhum texto salvo" description="Salve as descrições que se repetem, como a do serviço mensal." />
      ) : (
        <ul className="divide-y rounded-xl border bg-card" aria-label="Textos de descrição">
          {lista.data?.textos.map((t) => (
            <li key={t.id} className="flex items-start gap-3 p-4">
              <div className="min-w-0 flex-1">
                <p className="font-semibold">{t.titulo}</p>
                <p className="mt-0.5 whitespace-pre-line text-[14px] text-muted-foreground">{t.texto}</p>
              </div>
              {podeEditar && (
                <div className="flex shrink-0 gap-1">
                  <Button variant="ghost" size="sm" onClick={() => setEditando(t)}>
                    Editar
                  </Button>
                  <Button variant="ghost" size="sm" className="text-destructive" onClick={() => remover.mutate(t.id)}>
                    Remover
                  </Button>
                </div>
              )}
            </li>
          ))}
        </ul>
      )}

      {editando && (
        <TextoDialog
          contaId={contaId}
          empresaId={empresaId}
          texto={editando === "novo" ? undefined : editando}
          variaveis={variaveis}
          onFechar={() => setEditando(null)}
          onSalvo={() => queryClient.invalidateQueries({ queryKey: chave })}
        />
      )}
    </div>
  );
}

interface DialogProps {
  contaId: string;
  empresaId: number;
  texto?: TextoDescricao;
  variaveis: string[];
  onFechar: () => void;
  onSalvo: () => Promise<unknown>;
}

function TextoDialog({ contaId, empresaId, texto, variaveis, onFechar, onSalvo }: DialogProps) {
  const mostrarErro = useErroApi();
  const form = useForm<Dados>({ resolver: zodResolver(schema), defaultValues: { titulo: texto?.titulo ?? "", texto: texto?.texto ?? "" } });
  const { errors } = form.formState;

  const salvar = useMutation({
    mutationFn: (d: Dados) => empresaService.salvarTexto(contaId, empresaId, d, texto?.id),
    onSuccess: async () => {
      await onSalvo();
      onFechar();
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao salvar o texto" }),
  });

  const inserir = (variavel: string) => form.setValue("texto", `${form.getValues("texto")}${variavel}`, { shouldDirty: true });

  return (
    <Dialog open onOpenChange={(aberto) => !aberto && onFechar()}>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>{texto ? "Editar texto" : "Novo texto"}</DialogTitle>
          <DialogDescription>As variáveis viram o mês e o ano na hora de emitir a nota.</DialogDescription>
        </DialogHeader>
        <form id="form-texto" onSubmit={form.handleSubmit((d) => salvar.mutate(d))} className="space-y-4" noValidate>
          <div className="space-y-1.5">
            <Label htmlFor="texto-titulo">Título</Label>
            <Input id="texto-titulo" placeholder="Serviço mensal" aria-invalid={!!errors.titulo} {...form.register("titulo")} />
            {errors.titulo && <p className="text-xs text-destructive">{errors.titulo.message}</p>}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="texto-texto">Texto</Label>
            <Textarea id="texto-texto" rows={4} aria-invalid={!!errors.texto} {...form.register("texto")} />
            {errors.texto && <p className="text-xs text-destructive">{errors.texto.message}</p>}
            <div className="flex flex-wrap gap-1.5 pt-1">
              {variaveis.map((v) => (
                <Button key={v} type="button" variant="outline" size="sm" className="num h-7 px-2 text-[12px]" onClick={() => inserir(v)}>
                  {v}
                </Button>
              ))}
            </div>
          </div>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={onFechar}>
            Cancelar
          </Button>
          <Button type="submit" form="form-texto" disabled={salvar.isPending}>
            {salvar.isPending ? "Salvando…" : "Salvar"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
