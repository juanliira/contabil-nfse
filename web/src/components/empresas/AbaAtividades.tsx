import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { z } from "zod";
import { MoreHorizontal, Plus, Star } from "lucide-react";

import { BuscaServico } from "@/components/empresas/BuscaServico";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { queryKeys } from "@/lib/queryKeys";
import { catalogoService, formatarCodigoServico } from "@/services/catalogoService";
import { empresaService } from "@/services/empresaService";
import type { Atividade, ServicoNacional } from "@/types";

const schema = z.object({
  descricao: z.string().trim().min(3, "Descreva o serviço.").max(255),
  cnae: z
    .string()
    .optional()
    .refine((v) => !v || v.replace(/\D/g, "").length === 7, "São 7 dígitos (ex.: 6201-5/01)."),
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

  // Atividade muda as pendências da empresa: invalida o detalhe e a lista (menu lateral e contadores).
  const atualizar = () => queryClient.invalidateQueries({ queryKey: queryKeys.empresas.todos(contaId) });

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
        <EmptyState icon={Star} title="Nenhuma atividade" description="Cadastre o serviço que a empresa presta: busque pelo nome na lista nacional da NFS-e." />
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
                  Tributação nacional {formatarCodigoServico(a.codigoTributacaoNacional)} · Item {a.itemListaServico}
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
  const [codigo, setCodigo] = useState<string | null>(atividade?.codigoTributacaoNacional ?? null);
  const [nbs, setNbs] = useState<string>(atividade?.nbs ?? "");
  const [erroServico, setErroServico] = useState<string>();
  const form = useForm<Dados>({
    resolver: zodResolver(schema),
    defaultValues: { descricao: atividade?.descricao ?? "", cnae: atividade?.cnae ?? "" },
  });
  const { errors } = form.formState;

  // Detalhe do serviço escolhido: descrição oficial e os NBS do subitem.
  const servico = useQuery({
    queryKey: queryKeys.catalogo.servico(contaId, codigo ?? ""),
    queryFn: () => catalogoService.servico(contaId, codigo ?? ""),
    enabled: codigo !== null,
    staleTime: 10 * 60_000,
  });
  const nbsDoItem = servico.data?.nbs ?? [];

  const escolher = (s: ServicoNacional) => {
    setCodigo(s.codigo);
    setNbs("");
    setErroServico(undefined);
    // A descrição oficial é o ponto de partida; o escritório pode encurtar.
    if (!form.getValues("descricao")) form.setValue("descricao", s.descricao.slice(0, 255), { shouldValidate: true });
  };

  const salvar = useMutation({
    mutationFn: (d: Dados) =>
      empresaService.salvarAtividade(contaId, empresaId, { descricao: d.descricao, codigoTributacaoNacional: codigo ?? "", cnae: d.cnae || null, nbs: nbs || null }, atividade?.id),
    onSuccess: async () => {
      await onSalva();
      onFechar();
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao salvar a atividade" }),
  });

  return (
    <Dialog open onOpenChange={(aberto) => !aberto && onFechar()}>
      <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>{atividade ? "Editar atividade" : "Nova atividade"}</DialogTitle>
          <DialogDescription>Busque o serviço pelo nome na lista nacional da NFS-e. Código e item da LC 116 vêm dela.</DialogDescription>
        </DialogHeader>
        <form
          id="form-atividade"
          onSubmit={form.handleSubmit((d) => {
            if (!codigo) {
              setErroServico("Escolha o serviço na lista.");
              return;
            }
            salvar.mutate(d);
          })}
          className="space-y-4"
          noValidate
        >
          {codigo === null ? (
            <BuscaServico contaId={contaId} onEscolher={escolher} erro={erroServico} />
          ) : (
            <div className="rounded-xl border bg-muted/40 p-3">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <p className="ident text-[12px] text-muted-foreground">
                    {formatarCodigoServico(codigo)} · item {servico.data?.item ?? "…"}
                  </p>
                  <p className="mt-0.5 line-clamp-3 text-[13.5px]">{servico.data?.descricao ?? "Carregando…"}</p>
                </div>
                <Button type="button" variant="ghost" size="sm" onClick={() => setCodigo(null)}>
                  Trocar
                </Button>
              </div>
              {servico.data?.exigeObra && (
                <p className="mt-2 text-[12.5px] text-warning-texto">Serviço de construção: cada nota vai pedir o CNO ou o endereço da obra.</p>
              )}
            </div>
          )}

          <div className="space-y-1.5">
            <Label htmlFor="atividade-descricao">Descrição da atividade</Label>
            <Input id="atividade-descricao" placeholder="Desenvolvimento de software" aria-invalid={!!errors.descricao} {...form.register("descricao")} />
            {errors.descricao ? <p className="text-xs text-destructive">{errors.descricao.message}</p> : <p className="text-xs text-muted-foreground">Como a atividade aparece na tela de emissão.</p>}
          </div>

          {codigo !== null && (
            <div className="space-y-1.5">
              <Label htmlFor="atividade-nbs">NBS (opcional)</Label>
              {nbsDoItem.length > 0 ? (
                <Select value={nbs || "nenhum"} onValueChange={(v) => setNbs(v === "nenhum" ? "" : v)}>
                  <SelectTrigger id="atividade-nbs" className="h-auto min-h-10 text-left">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="nenhum">Sem NBS</SelectItem>
                    {nbsDoItem.map((n) => (
                      <SelectItem key={n.codigo} value={n.codigo}>
                        <span className="ident mr-1">{n.codigo}</span> {n.descricao}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              ) : (
                <Input id="atividade-nbs" inputMode="numeric" placeholder="9 dígitos" value={nbs} onChange={(e) => setNbs(e.target.value.replace(/\D/g, "").slice(0, 9))} />
              )}
              <p className="text-xs text-muted-foreground">Os NBS ligados a este item na tabela oficial da Receita.</p>
            </div>
          )}

          <div className="space-y-1.5">
            <Label htmlFor="atividade-cnae">CNAE (opcional)</Label>
            <Input id="atividade-cnae" placeholder="6201-5/01" aria-invalid={!!errors.cnae} {...form.register("cnae")} />
            {errors.cnae && <p className="text-xs text-destructive">{errors.cnae.message}</p>}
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
