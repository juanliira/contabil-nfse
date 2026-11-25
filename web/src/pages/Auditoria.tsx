import { Link, useSearchParams } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { format, isToday, isYesterday, parseISO } from "date-fns";
import { ptBR } from "date-fns/locale";
import { ArrowRight, ChevronLeft, ChevronRight, History, SearchX } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useAuth } from "@/contexts/AuthContext";
import { queryKeys } from "@/lib/queryKeys";
import { auditoriaService, type FiltrosAuditoria } from "@/services/auditoriaService";
import { usuarioService } from "@/services/usuarioService";
import type { AcaoAuditoria, RegistroAuditoria, TipoRegistroAuditoria } from "@/types";

const TODOS = "todos";
const POR_PAGINA = 50;

const TIPOS: Record<TipoRegistroAuditoria, string> = {
  empresa: "Empresas",
  atividade: "Atividades",
  certificado: "Certificados",
  usuario: "Usuários",
  conta: "Escritório",
};

const ACOES: Record<AcaoAuditoria, string> = {
  created: "Criação",
  updated: "Alteração",
  deleted: "Exclusão",
  restored: "Restauração",
  papel_alterado: "Troca de papel",
  duas_etapas_ativada: "Duas etapas ativada",
  duas_etapas_desativada: "Duas etapas desativada",
  codigos_recuperacao_gerados: "Novos códigos de recuperação",
  certificado_senha_revelada: "Senha do certificado vista",
  certificado_baixado: "Certificado baixado",
  certificado_usado: "Certificado usado para assinar",
  nota_status_alterado: "Status da nota",
};

/** Usuário ainda não tem página própria: o log leva para a lista. */
const ROTA_DESTINO: Record<NonNullable<RegistroAuditoria["destino"]>["tipo"], (id: number) => string> = {
  usuario: () => "/usuarios",
  empresa: (id) => `/empresas/${id}`,
};

function rotuloDia(iso: string): string {
  const data = parseISO(iso);
  if (isToday(data)) return "Hoje";
  if (isYesterday(data)) return "Ontem";
  return format(data, "EEEE, d 'de' MMMM 'de' yyyy", { locale: ptBR });
}

function Registro({ r }: { r: RegistroAuditoria }) {
  const autor = r.usuario?.nome ?? "Sistema";
  const descricao = r.registroDescricao ?? `#${r.registroId}`;
  const alvo = r.destino ? (
    <Link to={ROTA_DESTINO[r.destino.tipo](r.destino.id)} className="font-medium text-foreground hover:text-primary hover:underline">
      {descricao}
    </Link>
  ) : (
    <span className="font-medium text-foreground">{descricao}</span>
  );

  return (
    <li className="flex gap-3 px-4 py-3">
      <AvatarIniciais nome={autor} tamanho="sm" className="mt-0.5" />
      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-baseline justify-between gap-x-3">
          <p className="text-[14px] text-muted-foreground">
            <span className="font-medium text-foreground">{autor}</span> {r.acaoRotulo.toLowerCase()} · {r.tipoRotulo} {alvo}
          </p>
          <time dateTime={r.criadoEm} className="num shrink-0 text-[12px] text-muted-foreground">
            {format(parseISO(r.criadoEm), "HH:mm")}
          </time>
        </div>
        {r.alteracoes.length > 0 && (
          <dl className="mt-1.5 space-y-0.5 text-[13px]">
            {r.alteracoes.map((a) => (
              <div key={a.campo} className="flex flex-wrap items-baseline gap-x-1.5">
                <dt className="text-muted-foreground">{a.rotulo}:</dt>
                <dd className="flex min-w-0 flex-wrap items-baseline gap-x-1.5 break-words">
                  {r.acao === "created" ? (
                    <span>{a.para}</span>
                  ) : (
                    <>
                      <span className={a.de ? "text-muted-foreground line-through decoration-muted-foreground/50" : "italic text-muted-foreground"}>
                        {a.de ?? "vazio"}
                      </span>
                      <ArrowRight className="h-3 w-3 shrink-0 self-center text-muted-foreground" aria-label="para" />
                      <span className={a.para ? "" : "italic text-muted-foreground"}>{a.para ?? "vazio"}</span>
                    </>
                  )}
                </dd>
              </div>
            ))}
          </dl>
        )}
      </div>
    </li>
  );
}

/** Log de auditoria da conta (ESPECIFICACAO §4.5). Só Dono e Admin. */
export default function Auditoria() {
  const { conta } = useAuth();
  const contaId = conta?.externalId ?? "";
  const [params, setParams] = useSearchParams();

  const filtros: FiltrosAuditoria = {
    tipo: (params.get("tipo") as TipoRegistroAuditoria | null) ?? undefined,
    acao: (params.get("acao") as AcaoAuditoria | null) ?? undefined,
    usuarioId: params.get("usuario") ? Number(params.get("usuario")) : undefined,
    de: params.get("de") ?? undefined,
    ate: params.get("ate") ?? undefined,
    page: Number(params.get("pagina") ?? 1),
    perPage: POR_PAGINA,
  };

  const mudar = (chave: string, valor: string | null) =>
    setParams(
      (atual) => {
        const novo = new URLSearchParams(atual);
        if (valor) novo.set(chave, valor);
        else novo.delete(chave);
        // Filtro novo volta para a primeira página.
        if (chave !== "pagina") novo.delete("pagina");
        return novo;
      },
      { replace: chave !== "pagina" },
    );

  const usuarios = useQuery({
    queryKey: queryKeys.usuarios.lista(contaId, { perPage: 100 }),
    queryFn: () => usuarioService.listar(contaId, { perPage: 100 }),
    enabled: contaId !== "",
  });
  const lista = useQuery({
    queryKey: queryKeys.auditoria(contaId, filtros),
    queryFn: () => auditoriaService.listar(contaId, filtros),
    enabled: contaId !== "",
    placeholderData: (anterior) => anterior,
  });

  const registros = lista.data?.payload ?? [];
  const meta = lista.data?.metadata;
  const filtrando = Boolean(filtros.tipo || filtros.acao || filtros.usuarioId || filtros.de || filtros.ate);

  // Agrupa por dia (na ordem em que a API devolve: mais recente primeiro).
  const dias: { chave: string; rotulo: string; itens: RegistroAuditoria[] }[] = [];
  for (const r of registros) {
    const chave = format(parseISO(r.criadoEm), "yyyy-MM-dd");
    const ultimo = dias.at(-1);
    if (ultimo?.chave === chave) ultimo.itens.push(r);
    else dias.push({ chave, rotulo: rotuloDia(r.criadoEm), itens: [r] });
  }

  return (
    <MainLayout variante="largo">
      <PageHeader title="Auditoria" subtitle="Quem alterou o quê: empresas, certificados, usuários, papéis e segurança." />

      <section aria-label="Filtros" className="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div className="space-y-1.5">
          <Label htmlFor="aud-tipo">Registro</Label>
          <Select value={filtros.tipo ?? TODOS} onValueChange={(v) => mudar("tipo", v === TODOS ? null : v)}>
            <SelectTrigger id="aud-tipo" className="bg-card">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value={TODOS}>Todos</SelectItem>
              {Object.entries(TIPOS).map(([valor, rotulo]) => (
                <SelectItem key={valor} value={valor}>
                  {rotulo}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="aud-acao">Ação</Label>
          <Select value={filtros.acao ?? TODOS} onValueChange={(v) => mudar("acao", v === TODOS ? null : v)}>
            <SelectTrigger id="aud-acao" className="bg-card">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value={TODOS}>Todas</SelectItem>
              {Object.entries(ACOES).map(([valor, rotulo]) => (
                <SelectItem key={valor} value={valor}>
                  {rotulo}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="aud-usuario">Usuário</Label>
          <Select value={filtros.usuarioId ? String(filtros.usuarioId) : TODOS} onValueChange={(v) => mudar("usuario", v === TODOS ? null : v)}>
            <SelectTrigger id="aud-usuario" className="bg-card">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value={TODOS}>Todos</SelectItem>
              {usuarios.data?.payload.map((u) => (
                <SelectItem key={u.id} value={String(u.id)}>
                  {u.nome}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="aud-de">De</Label>
          <Input
            id="aud-de"
            type="date"
            className="num bg-card"
            value={filtros.de ?? ""}
            max={filtros.ate}
            onChange={(e) => mudar("de", e.target.value || null)}
          />
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="aud-ate">Até</Label>
          <Input
            id="aud-ate"
            type="date"
            className="num bg-card"
            value={filtros.ate ?? ""}
            min={filtros.de}
            onChange={(e) => mudar("ate", e.target.value || null)}
          />
        </div>
      </section>

      {lista.isLoading && <Loading className="py-16" />}
      {lista.isError && <EstadoErro erro={lista.error} onTentarNovamente={() => void lista.refetch()} />}
      {lista.isSuccess &&
        registros.length === 0 &&
        (filtrando ? (
          <EmptyState icon={SearchX} title="Nenhum registro encontrado" description="Ajuste os filtros ou o período." />
        ) : (
          <EmptyState icon={History} title="Nada registrado ainda" description="As alterações feitas na conta aparecem aqui." />
        ))}

      {dias.length > 0 && (
        <div className="space-y-5">
          {dias.map(({ chave, rotulo, itens }) => (
            <section key={chave} aria-label={rotulo}>
              <h2 className="mb-2 text-[13px] font-medium text-muted-foreground first-letter:uppercase">{rotulo}</h2>
              <ul role="list" className="divide-y rounded-xl border bg-card">
                {itens.map((r) => (
                  <Registro key={r.id} r={r} />
                ))}
              </ul>
            </section>
          ))}
        </div>
      )}

      {meta && meta.totalPaginas > 1 && (
        <nav aria-label="Paginação" className="mt-5 flex items-center justify-between gap-3">
          <Button variant="outline" size="sm" disabled={!meta.temPaginaAnterior} onClick={() => mudar("pagina", String(meta.paginaAtual - 1))}>
            <ChevronLeft className="h-4 w-4" aria-hidden="true" />
            Mais recentes
          </Button>
          <p className="num text-sm text-muted-foreground">
            Página {meta.paginaAtual} de {meta.totalPaginas}
          </p>
          <Button variant="outline" size="sm" disabled={!meta.temProximaPagina} onClick={() => mudar("pagina", String(meta.paginaAtual + 1))}>
            Mais antigos
            <ChevronRight className="h-4 w-4" aria-hidden="true" />
          </Button>
        </nav>
      )}
    </MainLayout>
  );
}
