import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { z } from "zod";
import { MoreHorizontal, Plus, Star } from "lucide-react";

import { EstadoErro } from "@/components/shared/EstadoErro";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { queryKeys } from "@/lib/queryKeys";
import { empresaService } from "@/services/empresaService";
import type { Atividade } from "@/types";

const schema = z.object({
  descricao: z.string().trim().min(3, "Descreva o serviço.").max(255),
  codigoTributacaoNacional: z.string().refine((v) => v.replace(/\D/g, "").length === 6, "São 6 dígitos (ex.: 01.04.01)."),
  itemListaServico: z.string().refine((v) => /^\d{1,2}\.?\d{2}$/.test(v.trim()), "Ex.: 01.04"),
  cnae: z
    .string()
    .optional()
    .refine((v) => !v || v.replace(/\D/g, "").length === 7, "São 7 dígitos (ex.: 6201-5/01)."),
  nbs: z
    .string()
    .optional()
    .refine((v) => !v || v.replace(/\D/g, "").length === 9, "São 9 dígitos."),
});

type Dados = z.infer<typeof schema>;

interface Props {
  contaId: string;
  empresaId: number;
  podeEditar: boolean;
}

/** Serviços da empresa com a tributação resolvida pelo escritório. A padrão vem marcada na emissão. */
export function AbaAtividades({ contaId, empresaId, podeEditar }: Props) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [editando, setEditando] = useState<Atividade | "nova" | null>(null);

  const lista = useQuery({
    queryKey: queryKeys.empresas.atividades(contaId, empresaId),
    queryFn: () => empresaService.listarAtividades(contaId, empresaId),
  });

  // Atividade muda as pendências da empresa: invalida o detalhe junto.
  const atualizar = () => queryClient.invalidateQueries({ queryKey: queryKeys.empresas.detalhe(contaId, empresaId) });

  const remover = useMutation({
    mutationFn: (id: number) => empresaService.removerAtividade(contaId, empresaId, id),
    onSuccess: () => {
      toast({ title: "Atividade removida" });
      return atualizar();
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao remover" }),
  });

  const padrao = useMutation({
    mutationFn: (id: number) => empresaService.tornarPadrao(contaId, empresaId, id),
    onSuccess: atualizar,
    onError: (e) => mostrarErro(e, { titulo: "Erro ao definir a padrão" }),
  });

  if (lista.isLoading) return <Loading className="py-10" />;
  if (lista.isError) return <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />;

  return (
    <div className="space-y-4">
      {podeEditar && (
        <Button onClick={() => setEditando("nova")} className="gap-2">
          <Plus className="h-4 w-4" aria-hidden="true" />
          Nova atividade
        </Button>
      )}

      {lista.data?.length === 0 ? (
        <EmptyState icon={Star} title="Nenhuma atividade" description="Cadastre o serviço que a empresa presta, com o código de tributação nacional." />
      ) : (
        <ul className="divide-y rounded-xl border bg-card" aria-label="Atividades">
          {lista.data?.map((a) => (
            <li key={a.id} className="flex items-start gap-3 p-4">
              <div className="min-w-0 flex-1">
                <p className="font-semibold">
                  {a.descricao}
                  {a.padrao && (
                    <Badge variant="info" className="ml-2 align-middle">
                      Padrão
                    </Badge>
                  )}
                </p>
                <p className="num mt-0.5 text-[13px] text-muted-foreground">
                  Tributação nacional {a.codigoTributacaoNacional} · Item {a.itemListaServico}
                  {a.cnae && ` · CNAE ${a.cnae}`}
                  {a.nbs && ` · NBS ${a.nbs}`}
                </p>
              </div>
              {podeEditar && (
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon" aria-label={`Ações para ${a.descricao}`}>
                      <MoreHorizontal className="h-4 w-4" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end">
                    <DropdownMenuItem onClick={() => setEditando(a)}>Editar</DropdownMenuItem>
                    {!a.padrao && <DropdownMenuItem onClick={() => padrao.mutate(a.id)}>Tornar padrão</DropdownMenuItem>}
                    <DropdownMenuItem className="text-destructive focus:text-destructive" onClick={() => remover.mutate(a.id)}>
                      Remover
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              )}
            </li>
          ))}
        </ul>
      )}

      {editando && (
        <AtividadeDialog
          contaId={contaId}
          empresaId={empresaId}
          atividade={editando === "nova" ? undefined : editando}
          onFechar={() => setEditando(null)}
          onSalva={atualizar}
        />
      )}
    </div>
  );
}

interface DialogProps {
  contaId: string;
  empresaId: number;
  atividade?: Atividade;
  onFechar: () => void;
  onSalva: () => Promise<unknown>;
}

function AtividadeDialog({ contaId, empresaId, atividade, onFechar, onSalva }: DialogProps) {
  const mostrarErro = useErroApi();
  const form = useForm<Dados>({
    resolver: zodResolver(schema),
    defaultValues: {
      descricao: atividade?.descricao ?? "",
      codigoTributacaoNacional: atividade?.codigoTributacaoNacional ?? "",
      itemListaServico: atividade?.itemListaServico ?? "",
      cnae: atividade?.cnae ?? "",
      nbs: atividade?.nbs ?? "",
    },
  });
  const { errors } = form.formState;

  const salvar = useMutation({
    mutationFn: (d: Dados) => empresaService.salvarAtividade(contaId, empresaId, { ...d, cnae: d.cnae || null, nbs: d.nbs || null }, atividade?.id),
    onSuccess: async () => {
      await onSalva();
      onFechar();
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao salvar a atividade" }),
  });

  const campo = (id: keyof Dados, rotulo: string, extra?: { placeholder?: string; dica?: string }) => (
    <div className="space-y-1.5">
      <Label htmlFor={`atividade-${id}`}>{rotulo}</Label>
      <Input id={`atividade-${id}`} placeholder={extra?.placeholder} aria-invalid={!!errors[id]} {...form.register(id)} />
      {errors[id] ? <p className="text-xs text-destructive">{errors[id]?.message}</p> : extra?.dica && <p className="text-xs text-muted-foreground">{extra.dica}</p>}
    </div>
  );

  return (
    <Dialog open onOpenChange={(aberto) => !aberto && onFechar()}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{atividade ? "Editar atividade" : "Nova atividade"}</DialogTitle>
          <DialogDescription>Os códigos vêm do cadastro da empresa e da tabela da NFS-e nacional.</DialogDescription>
        </DialogHeader>
        <form id="form-atividade" onSubmit={form.handleSubmit((d) => salvar.mutate(d))} className="space-y-4" noValidate>
          {campo("descricao", "Descrição do serviço", { placeholder: "Desenvolvimento de software" })}
          <div className="grid gap-4 sm:grid-cols-2">
            {campo("codigoTributacaoNacional", "Código de tributação nacional", { placeholder: "01.04.01" })}
            {campo("itemListaServico", "Item da lista (LC 116)", { placeholder: "01.04" })}
            {campo("cnae", "CNAE (opcional)", { placeholder: "6201-5/01" })}
            {campo("nbs", "NBS (opcional)", { placeholder: "115022000" })}
          </div>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={onFechar}>
            Cancelar
          </Button>
          <Button type="submit" form="form-atividade" disabled={salvar.isPending}>
            {salvar.isPending ? "Salvando…" : "Salvar"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
