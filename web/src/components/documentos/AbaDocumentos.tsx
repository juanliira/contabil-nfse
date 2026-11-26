import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Download, FolderOpen, Plus, Trash2 } from "lucide-react";

import { ConfirmarAcaoDialog } from "@/components/shared/ConfirmarAcaoDialog";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { formatarData } from "@/lib/datas";
import { CATEGORIAS } from "@/lib/guias";
import { competenciaCurta } from "@/lib/notas";
import { queryKeys } from "@/lib/queryKeys";
import { documentoService, type FiltrosDocumentos } from "@/services/documentoService";
import { salvarArquivo } from "@/services/notaService";
import type { CategoriaDocumento, DocumentoEmpresa } from "@/types";

interface Props {
  contaId: string;
  empresaId: number;
  /** Só uma categoria (a página de pró-labore). */
  categoria?: CategoriaDocumento;
}

/** Documentos da empresa e recibos de pró-labore (M7): o escritório sobe, todos veem e baixam. */
export function AbaDocumentos({ contaId, empresaId, categoria }: Props) {
  const { can } = usePermissao();
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [novo, setNovo] = useState(false);
  const [excluir, setExcluir] = useState<DocumentoEmpresa | null>(null);
  const filtros: FiltrosDocumentos = categoria ? { categoria } : {};

  const lista = useQuery({
    queryKey: queryKeys.documentos.lista(contaId, empresaId, filtros),
    queryFn: () => documentoService.listar(contaId, empresaId, filtros),
  });

  const remover = useMutation({
    mutationFn: (d: DocumentoEmpresa) => documentoService.excluir(contaId, empresaId, d.id),
    onSuccess: () => {
      setExcluir(null);
      toast({ title: "Documento excluído" });
      void queryClient.invalidateQueries({ queryKey: queryKeys.painel.todasAtividades(contaId) });
      return queryClient.invalidateQueries({ queryKey: queryKeys.documentos.todos(contaId, empresaId) });
    },
    onError: (e) => mostrarErro(e, { titulo: "Não foi possível excluir" }),
  });

  const baixar = async (d: DocumentoEmpresa) => {
    try {
      const extensao = d.tipoArquivo === "application/pdf" ? "pdf" : d.tipoArquivo === "image/png" ? "png" : "jpg";
      salvarArquivo(await documentoService.arquivo(contaId, empresaId, d.id), `${d.categoria}${d.competencia ? `-${d.competencia}` : ""}-${d.id}.${extensao}`);
    } catch (erro) {
      mostrarErro(erro, { titulo: "Não foi possível baixar" });
    }
  };

  if (lista.isLoading) return <Loading className="py-10" />;
  if (lista.isError) return <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />;

  return (
    <div className="space-y-4">
      {can("documentos.gerenciar") && (
        <Button className="gap-2" onClick={() => setNovo(true)}>
          <Plus className="h-4 w-4" aria-hidden="true" />
          {categoria === "pro_labore" ? "Novo recibo" : "Novo documento"}
        </Button>
      )}
      {lista.data?.length === 0 ? (
        <EmptyState
          icon={FolderOpen}
          title={categoria === "pro_labore" ? "Nenhum recibo de pró-labore" : "Nenhum documento"}
          description="Quando o escritório enviar, os arquivos aparecem aqui para baixar."
        />
      ) : (
        <ul className="divide-y rounded-2xl border bg-card shadow-folha" aria-label={categoria === "pro_labore" ? "Recibos de pró-labore" : "Documentos"}>
          {lista.data?.map((d) => (
            <li key={d.id} className="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
              <div className="min-w-0 flex-1 basis-56">
                <p className="truncate font-medium">{d.nome}</p>
                <p className="text-[13px] text-muted-foreground">
                  {d.categoriaRotulo}
                  {d.competencia ? ` · ${competenciaCurta(`${d.competencia}-01`)}` : ""} · enviado em {formatarData(d.criadoEm)}
                </p>
              </div>
              <Button variant="outline" size="sm" className="gap-1.5" onClick={() => void baixar(d)} aria-label={`Baixar ${d.nome}`}>
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                Baixar
              </Button>
              {can("documentos.gerenciar") && (
                <Button variant="ghost" size="icon" onClick={() => setExcluir(d)} aria-label={`Excluir ${d.nome}`}>
                  <Trash2 className="h-4 w-4" aria-hidden="true" />
                </Button>
              )}
            </li>
          ))}
        </ul>
      )}
      {novo && <NovoDocumentoDialog contaId={contaId} empresaId={empresaId} categoriaFixa={categoria} onFechar={() => setNovo(false)} />}
      <ConfirmarAcaoDialog
        aberto={excluir !== null}
        onAbertoChange={(a) => !a && setExcluir(null)}
        titulo="Excluir o documento?"
        descricao="O arquivo é apagado e o cliente deixa de vê-lo."
        rotuloConfirmar="Excluir"
        destrutiva
        onConfirmar={() => excluir && remover.mutate(excluir)}
      />
    </div>
  );
}

function NovoDocumentoDialog({ contaId, empresaId, categoriaFixa, onFechar }: { contaId: string; empresaId: number; categoriaFixa?: CategoriaDocumento; onFechar: () => void }) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const [categoria, setCategoria] = useState<CategoriaDocumento>(categoriaFixa ?? "outros");
  const [nome, setNome] = useState(categoriaFixa === "pro_labore" ? "Recibo de pró-labore" : "");
  const [competencia, setCompetencia] = useState("");
  const [arquivo, setArquivo] = useState<File | null>(null);
  const [erro, setErro] = useState("");
  const exigeCompetencia = categoria === "pro_labore";

  const enviar = useMutation({
    mutationFn: () => {
      if (!nome.trim() || !arquivo || (exigeCompetencia && !competencia)) throw new Error("CAMPOS");
      return documentoService.criar(contaId, empresaId, { categoria, nome: nome.trim(), competencia: competencia || undefined, arquivo });
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: queryKeys.painel.todasAtividades(contaId) });
      await queryClient.invalidateQueries({ queryKey: queryKeys.documentos.todos(contaId, empresaId) });
      toast({ title: "Documento enviado" });
      onFechar();
    },
    onError: (e) => {
      if (e instanceof Error && e.message === "CAMPOS") {
        setErro(exigeCompetencia ? "Preencha nome, competência e o arquivo." : "Preencha nome e o arquivo.");
        return;
      }
      mostrarErro(e, { titulo: "Não foi possível enviar" });
    },
  });

  return (
    <Dialog open onOpenChange={(a) => !a && onFechar()}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{categoriaFixa === "pro_labore" ? "Novo recibo de pró-labore" : "Novo documento"}</DialogTitle>
          <DialogDescription>PDF, JPEG ou PNG, até 10 MB.</DialogDescription>
        </DialogHeader>
        <form
          id="form-documento"
          className="space-y-4"
          noValidate
          onSubmit={(e) => {
            e.preventDefault();
            setErro("");
            enviar.mutate();
          }}
        >
          {!categoriaFixa && (
            <div className="space-y-1.5">
              <Label htmlFor="doc-categoria">Categoria</Label>
              <Select value={categoria} onValueChange={(v) => setCategoria(v as CategoriaDocumento)}>
                <SelectTrigger id="doc-categoria" className="h-10">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {CATEGORIAS.map((c) => (
                    <SelectItem key={c.valor} value={c.valor}>
                      {c.rotulo}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          )}
          <div className="space-y-1.5">
            <Label htmlFor="doc-nome">Nome</Label>
            <Input id="doc-nome" maxLength={150} value={nome} onChange={(e) => setNome(e.target.value)} className="h-10" />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="doc-competencia">
              Competência {!exigeCompetencia && <span className="font-normal text-muted-foreground">(opcional)</span>}
            </Label>
            <Input id="doc-competencia" type="month" value={competencia} onChange={(e) => setCompetencia(e.target.value)} className="h-10" />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="doc-arquivo">Arquivo</Label>
            <Input id="doc-arquivo" type="file" accept="application/pdf,image/jpeg,image/png" onChange={(e) => setArquivo(e.target.files?.[0] ?? null)} className="h-10" />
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
          <Button type="submit" form="form-documento" disabled={enviar.isPending}>
            {enviar.isPending ? "Enviando…" : "Enviar"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
