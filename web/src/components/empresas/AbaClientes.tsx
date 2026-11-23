import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { UserPlus, Users } from "lucide-react";

import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { EmptyState } from "@/components/ui/empty-state";
import { Loading } from "@/components/ui/loading";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { queryKeys } from "@/lib/queryKeys";
import { empresaService } from "@/services/empresaService";
import { usuarioService } from "@/services/usuarioService";
import type { Empresa } from "@/types";

/** Quem enxerga a empresa no portal. A lista salva é a final (quem sai deixa de ver na hora). */
export function AbaClientes({ contaId, empresa }: { contaId: string; empresa: Empresa }) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [selecionados, setSelecionados] = useState<number[]>([]);

  useEffect(() => setSelecionados((empresa.clientes ?? []).map((c) => c.id)), [empresa.clientes]);

  const filtros = { tipo: "cliente" as const, perPage: 100 };
  const clientes = useQuery({
    queryKey: queryKeys.usuarios.lista(contaId, filtros),
    queryFn: () => usuarioService.listar(contaId, filtros),
  });

  const salvar = useMutation({
    mutationFn: () => empresaService.definirClientes(contaId, empresa.id, selecionados),
    onSuccess: async () => {
      toast({ title: "Clientes da empresa atualizados" });
      await queryClient.invalidateQueries({ queryKey: queryKeys.empresas.todos(contaId) });
    },
    onError: (e) => mostrarErro(e, { titulo: "Erro ao salvar" }),
  });

  if (clientes.isLoading) return <Loading className="py-10" />;
  if (clientes.isError) return <EstadoErro erro={clientes.error} onTentarNovamente={() => void clientes.refetch()} />;

  const lista = clientes.data?.payload ?? [];
  if (lista.length === 0) {
    return (
      <div className="space-y-4">
        <EmptyState icon={Users} title="Nenhum cliente convidado" description="Convide o sócio da empresa em Usuários e volte aqui para dar acesso a ela." />
        <Button asChild variant="outline" className="gap-2">
          <Link to="/usuarios?tipo=cliente">
            <UserPlus className="h-4 w-4" aria-hidden="true" />
            Convidar cliente
          </Link>
        </Button>
      </div>
    );
  }

  const alternar = (id: number, marcado: boolean) => setSelecionados((atual) => (marcado ? [...atual, id] : atual.filter((x) => x !== id)));

  return (
    <div className="space-y-4">
      <p className="text-[14px] text-muted-foreground">Marque quem pode emitir notas e ver os dados desta empresa.</p>
      <ul className="divide-y rounded-xl border bg-card" aria-label="Clientes do escritório">
        {lista.map((u) => (
          <li key={u.id} className="flex items-center gap-3 p-3">
            <Checkbox
              id={`cliente-${u.id}`}
              checked={selecionados.includes(u.id)}
              onCheckedChange={(v) => alternar(u.id, v === true)}
            />
            <label htmlFor={`cliente-${u.id}`} className="min-w-0 flex-1 cursor-pointer">
              <span className="block font-medium">{u.nome}</span>
              <span className="block text-[13px] text-muted-foreground">
                {u.email}
                {u.status === "convidado" && " · convite pendente"}
              </span>
            </label>
          </li>
        ))}
      </ul>
      <Button onClick={() => salvar.mutate()} disabled={salvar.isPending}>
        {salvar.isPending ? "Salvando…" : "Salvar acesso"}
      </Button>
    </div>
  );
}
