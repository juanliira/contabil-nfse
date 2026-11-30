import { useState } from "react";
import { useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { MoreHorizontal, Search, ShieldCheck, UserPlus } from "lucide-react";

import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { ConvidarUsuarioDialog } from "@/components/usuarios/ConvidarUsuarioDialog";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Loading } from "@/components/ui/loading";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { rotuloPapel } from "@/constants/papeis";
import { useAuth } from "@/contexts/AuthContext";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { usuarioService, type DadosAtualizacaoUsuario } from "@/services/usuarioService";
import type { StatusUsuario, TipoUsuario, Usuario } from "@/types";

const ROTULO_STATUS: Record<StatusUsuario, { texto: string; variante: "sucesso" | "alerta" | "outline" }> = {
  ativo: { texto: "Ativo", variante: "sucesso" },
  convidado: { texto: "Convite pendente", variante: "alerta" },
  inativo: { texto: "Inativo", variante: "outline" },
};

/** Quem gerencia cada lado (ESPECIFICACAO §4): equipe só o Dono; clientes, Dono e Equipe. */
const PERMISSAO_DO_LADO = { escritorio: "equipe.gerenciar", cliente: "clientes.gerenciar" } as const;

export default function Usuarios() {
  const { conta, usuario: eu } = useAuth();
  const contaId = conta?.externalId ?? "";
  const { can } = usePermissao();
  const [params, setParams] = useSearchParams();
  // A aba fica na URL para o link do painel abrir direto em Clientes.
  const podeVerEquipe = can("equipe.gerenciar");
  const lado: TipoUsuario = podeVerEquipe && params.get("tipo") === "escritorio" ? "escritorio" : "cliente";
  const [busca, setBusca] = useState("");
  const [convidando, setConvidando] = useState(false);
  const [desativando, setDesativando] = useState<Usuario | null>(null);
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();

  const filtros = { busca: busca.trim() || undefined, tipo: lado, perPage: 100 };
  const lista = useQuery({
    queryKey: queryKeys.usuarios.lista(contaId, filtros),
    queryFn: () => usuarioService.listar(contaId, filtros),
    enabled: contaId !== "",
  });

  const atualizar = useMutation({
    mutationFn: ({ id, dados }: { id: number; dados: DadosAtualizacaoUsuario }) => usuarioService.atualizar(contaId, id, dados),
    onSuccess: () => {
      toast({ title: "Usuário atualizado" });
      return queryClient.invalidateQueries({ queryKey: queryKeys.usuarios.todos(contaId) });
    },
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao atualizar usuário" }),
  });

  const reenviar = useMutation({
    mutationFn: (id: number) => usuarioService.reenviarConvite(contaId, id),
    onSuccess: () => toast({ title: "Convite reenviado" }),
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao reenviar convite" }),
  });

  // Dono e o próprio usuário não têm ações: a API recusaria de qualquer forma.
  const podeGerenciarLado = can(PERMISSAO_DO_LADO[lado]);
  const temAcoes = (u: Usuario) => u.papel !== "dono" && u.id !== eu?.id && podeGerenciarLado;

  return (
    <MainLayout>
      <PageHeader
        title="Usuários"
        subtitle="Quem acessa o escritório e o portal dos clientes."
        actions={
          podeGerenciarLado && (
            <Button onClick={() => setConvidando(true)} className="gap-2">
              <UserPlus className="h-4 w-4" aria-hidden="true" />
              {lado === "cliente" ? "Convidar cliente" : "Convidar para a equipe"}
            </Button>
          )
        }
      />

      <Tabs value={lado} onValueChange={(v) => setParams({ tipo: v }, { replace: true })} className="mb-4">
        <TabsList>
          <TabsTrigger value="cliente" aria-controls={undefined}>
            Clientes
          </TabsTrigger>
          {podeVerEquipe && (
            <TabsTrigger value="escritorio" aria-controls={undefined}>
              Equipe do escritório
            </TabsTrigger>
          )}
        </TabsList>
      </Tabs>

      <div className="relative mb-4 max-w-sm">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
        <Input placeholder="Buscar por nome ou e-mail" value={busca} onChange={(e) => setBusca(e.target.value)} className="h-10 bg-card pl-9" aria-label="Buscar usuários" />
      </div>

      {lista.isLoading && <Loading className="py-12" />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.data && lista.data.payload.length === 0 && (
        <EmptyState
          icon={Search}
          title={busca ? "Ninguém encontrado" : lado === "cliente" ? "Nenhum cliente ainda" : "Ninguém na equipe ainda"}
          description={busca ? "Ajuste a busca." : "Use o botão Convidar para enviar o primeiro acesso."}
        />
      )}
      {lista.data && lista.data.payload.length > 0 && (
        <div className="overflow-x-auto rounded-xl border bg-card">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Nome</TableHead>
                <TableHead className="hidden sm:table-cell">Papel</TableHead>
                <TableHead className="hidden md:table-cell">Duas etapas</TableHead>
                <TableHead>Status</TableHead>
                <TableHead className="w-12">
                  <span className="sr-only">Ações</span>
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {lista.data.payload.map((u) => (
                <TableRow key={u.id}>
                  <TableCell>
                    <div className="flex items-center gap-3">
                      <AvatarIniciais nome={u.nome} />
                      <div className="min-w-0">
                        <p className="font-semibold text-foreground">
                          {u.nome}
                          {u.id === eu?.id && <span className="ml-1 text-xs font-normal text-muted-foreground">(você)</span>}
                        </p>
                        <p className="text-[13px] text-muted-foreground">{u.email}</p>
                        <p className="text-[13px] text-muted-foreground sm:hidden">{rotuloPapel(u.papel)}</p>
                      </div>
                    </div>
                  </TableCell>
                  <TableCell className="hidden sm:table-cell">{rotuloPapel(u.papel)}</TableCell>
                  <TableCell className="hidden md:table-cell">
                    {u.duasEtapasAtiva ? (
                      <span className="inline-flex items-center gap-1 text-[13px] text-success-texto">
                        <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                        Ativa
                      </span>
                    ) : (
                      <span className="text-[13px] text-muted-foreground">Não</span>
                    )}
                  </TableCell>
                  <TableCell>
                    <Badge variant={ROTULO_STATUS[u.status].variante}>{ROTULO_STATUS[u.status].texto}</Badge>
                  </TableCell>
                  <TableCell>
                    {temAcoes(u) && (
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="ghost" size="icon" aria-label={`Ações para ${u.nome}`}>
                            <MoreHorizontal className="h-4 w-4" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                          {u.status === "convidado" && (
                            <DropdownMenuItem onClick={() => reenviar.mutate(u.id)}>Reenviar convite</DropdownMenuItem>
                          )}
                          {u.status === "ativo" && (
                            <DropdownMenuItem className="text-destructive focus:text-destructive" onClick={() => setDesativando(u)}>
                              Desativar acesso
                            </DropdownMenuItem>
                          )}
                          {u.status === "inativo" && (
                            <DropdownMenuItem onClick={() => atualizar.mutate({ id: u.id, dados: { status: "ativo" } })}>
                              Reativar acesso
                            </DropdownMenuItem>
                          )}
                        </DropdownMenuContent>
                      </DropdownMenu>
                    )}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}

      {contaId && (
        <ConvidarUsuarioDialog
          contaId={contaId}
          papel={lado === "cliente" ? "cliente" : "equipe"}
          aberto={convidando}
          onAbertoChange={setConvidando}
        />
      )}

      <AlertDialog open={desativando !== null} onOpenChange={(aberto) => !aberto && setDesativando(null)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Desativar o acesso de {desativando?.nome}?</AlertDialogTitle>
            <AlertDialogDescription>
              A pessoa perde o acesso na hora, inclusive nas sessões abertas. Dá para reativar depois.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancelar</AlertDialogCancel>
            <AlertDialogAction
              className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
              onClick={() => desativando && atualizar.mutate({ id: desativando.id, dados: { status: "inativo" } })}
            >
              Desativar acesso
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </MainLayout>
  );
}
