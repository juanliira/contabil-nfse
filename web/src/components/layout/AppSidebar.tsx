import { Link, useLocation, useNavigate } from "react-router-dom";
import { KeyRound, Plus } from "lucide-react";

import { MenuConta } from "@/components/layout/MenuConta";
import {
  itemAtivo,
  NAVEGACAO,
  TODOS_OS_ITENS,
  type ItemNavegacao,
} from "@/components/layout/navegacao";
import {
  useContadoresMenu,
  type Contador,
} from "@/components/layout/useContadoresMenu";
import { useVisiveis } from "@/components/layout/useVisiveis";
import { MarcaSelo } from "@/components/marca/Logo";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { usePermissao } from "@/hooks/usePermissao";
import { cn } from "@/lib/utils";
import type { EmpresaLista } from "@/types";

/** Empresas mostradas no menu; o resto fica na tela de Empresas. */
const EMPRESAS_NO_MENU = 8;
/** Certificado que vence dentro disto aparece no cartão de alerta do menu. */
const DIAS_ALERTA_CERTIFICADO = 30;

function SeloContador({ contador }: { contador: Contador }) {
  return (
    <span
      className={cn(
        "num rounded-full px-1.5 text-[11px] font-semibold leading-[18px]",
        contador.tom === "alerta"
          ? "bg-warning/15 text-warning-texto"
          : "text-muted-foreground",
      )}
      title={contador.rotulo}
    >
      {contador.valor}
      <span className="sr-only"> ({contador.rotulo})</span>
    </span>
  );
}

/** Trilho de ícones (D19): atalhos para as telas principais, a marca e a conta. */
export function TrilhoIcones() {
  const { pathname } = useLocation();
  const { usuario } = useAuth();
  const principais = useVisiveis(NAVEGACAO[0].itens);
  const seguranca = useVisiveis(
    TODOS_OS_ITENS.filter((i) => i.href === "/seguranca"),
  );

  const atalho = (item: ItemNavegacao) => {
    const ativo = itemAtivo(item.href, pathname);
    return (
      <Link
        key={`${item.href}-${item.nome}`}
        to={item.href}
        aria-label={item.nome}
        title={item.nome}
        aria-current={ativo ? "page" : undefined}
        className={cn(
          "flex h-10 w-10 items-center justify-center rounded-[10px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
          ativo
            ? "bg-accent text-foreground"
            : "text-muted-foreground hover:bg-accent/60 hover:text-foreground",
        )}
      >
        <item.icone className="h-[18px] w-[18px]" aria-hidden="true" />
      </Link>
    );
  };

  return (
    // A borda fica no invólucro (altura da página); o conteúdo acompanha a rolagem.
    <div className="hidden w-16 shrink-0 border-r lg:block">
      <nav
        aria-label="Atalhos"
        className="sticky top-0 flex h-[calc(100vh-1.5rem)] flex-col items-center gap-2 py-4"
      >
        <Link
          to="/"
          aria-label="Ir para o painel"
          className="mb-3 rounded-[11px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          <MarcaSelo />
        </Link>
        {principais.map(atalho)}
        <div className="flex-1" />
        {seguranca.map(atalho)}
        <MenuConta lado="right" alinhamento="end">
          <button
            type="button"
            aria-label="Menu da conta"
            className="mt-1 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <AvatarIniciais nome={usuario?.nome ?? "Usuário"} />
          </button>
        </MenuConta>
      </nav>
    </div>
  );
}

function LinkNavegacao({
  item,
  contador,
}: {
  item: ItemNavegacao;
  contador?: Contador;
}) {
  const { pathname } = useLocation();
  const ativo = itemAtivo(item.href, pathname);

  return (
    <Link
      to={item.href}
      aria-current={ativo ? "page" : undefined}
      className={cn(
        "flex h-9 items-center gap-2.5 rounded-[10px] px-3 text-[14px] transition-colors",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
        ativo
          ? "bg-accent font-medium text-foreground"
          : "text-muted-foreground hover:bg-accent/60 hover:text-foreground",
      )}
    >
      <item.icone
        className={cn(
          "h-[17px] w-[17px] shrink-0",
          ativo ? "text-foreground" : "opacity-80",
        )}
        aria-hidden="true"
      />
      <span className="flex-1 truncate">{item.nome}</span>
      {contador && <SeloContador contador={contador} />}
    </Link>
  );
}

function certificadoMaisProximo(empresas: EmpresaLista[]): EmpresaLista | null {
  const vencendo = empresas.filter(
    (e) =>
      e.ativa &&
      e.certificado !== null &&
      !e.certificado.vencido &&
      e.certificado.diasParaVencer <= DIAS_ALERTA_CERTIFICADO,
  );
  return (
    vencendo.sort(
      (a, b) =>
        (a.certificado?.diasParaVencer ?? 0) -
        (b.certificado?.diasParaVencer ?? 0),
    )[0] ?? null
  );
}

function ListaEmpresas() {
  const { usuario } = useAuth();
  const { empresas, empresaAtual, escolher } = useEmpresaAtual();
  const { pathname } = useLocation();
  const navigate = useNavigate();
  const doEscritorio = usuario?.tipo === "escritorio";
  const ativas = empresas.filter((e) => e.ativa);
  if (ativas.length === 0 || (!doEscritorio && ativas.length < 2)) return null;

  return (
    <div>
      <p className="rotulo-secao mb-1.5 flex items-center justify-between px-3">
        <span>{doEscritorio ? "Empresas" : "Suas empresas"}</span>
        <span className="num">{ativas.length}</span>
      </p>
      <ul className="space-y-0.5" role="list">
        {ativas.slice(0, EMPRESAS_NO_MENU).map((e) => {
          const ativa = doEscritorio
            ? pathname === `/empresas/${e.id}`
            : e.id === empresaAtual?.id;
          const conteudo = (
            <>
              <AvatarIniciais
                nome={e.nomeExibicao}
                tamanho="sm"
                className="h-6 w-6 rounded-[7px] text-[10px]"
              />
              <span className="min-w-0 flex-1 truncate">{e.nomeExibicao}</span>
              {e.pendencias.length > 0 && (
                <SeloContador
                  contador={{
                    valor: e.pendencias.length,
                    rotulo:
                      e.pendencias.length === 1
                        ? "1 pendência"
                        : `${e.pendencias.length} pendências`,
                    tom: "alerta",
                  }}
                />
              )}
            </>
          );
          const classes = cn(
            "flex min-h-9 w-full items-center gap-2.5 rounded-[10px] px-3 text-left text-[13.5px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
            ativa
              ? "bg-accent text-foreground"
              : "text-foreground/90 hover:bg-accent/60",
          );
          return (
            <li key={e.id}>
              {doEscritorio ? (
                <Link
                  to={`/empresas/${e.id}`}
                  aria-current={ativa ? "page" : undefined}
                  className={classes}
                >
                  {conteudo}
                </Link>
              ) : (
                <button
                  type="button"
                  aria-pressed={ativa}
                  className={classes}
                  onClick={() => {
                    escolher(e.id);
                    navigate("/");
                  }}
                >
                  {conteudo}
                </button>
              )}
            </li>
          );
        })}
      </ul>
      {doEscritorio && ativas.length > EMPRESAS_NO_MENU && (
        <Link
          to="/empresas"
          className="mt-1 block px-3 text-[13px] font-medium text-muted-foreground hover:text-foreground"
        >
          Ver todas ({ativas.length})
        </Link>
      )}
    </div>
  );
}

function AlertaCertificado() {
  const { usuario } = useAuth();
  const { empresas } = useEmpresaAtual();
  const empresa = certificadoMaisProximo(empresas);
  if (!empresa?.certificado) return null;
  const dias = empresa.certificado.diasParaVencer;
  const doEscritorio = usuario?.tipo === "escritorio";

  return (
    <div className="rounded-2xl border bg-card p-3.5">
      <p className="flex items-center gap-2 text-[13px] font-semibold">
        <KeyRound className="h-4 w-4 text-warning" aria-hidden="true" />
        Certificado vence{" "}
        {dias === 0 ? "hoje" : `em ${dias} ${dias === 1 ? "dia" : "dias"}`}
      </p>
      <p className="mt-1 truncate text-[12px] text-muted-foreground">
        {empresa.nomeExibicao}
      </p>
      <div
        className="mt-3 h-1.5 overflow-hidden rounded-full bg-trilho"
        aria-hidden="true"
      >
        <div
          className="h-full rounded-full bg-warning"
          style={{
            width: `${Math.max(8, 100 - (dias / DIAS_ALERTA_CERTIFICADO) * 100)}%`,
          }}
        />
      </div>
      <Link
        to={`/empresas/${empresa.id}?aba=certificado`}
        className="mt-2.5 inline-block text-[12.5px] font-semibold hover:underline"
      >
        {doEscritorio ? "Ver o certificado" : "Ver detalhes"}
      </Link>
    </div>
  );
}

/** Menu lateral (D19): ação principal, telas com contadores e a lista de empresas. */
export function AppSidebar() {
  const { conta, usuario } = useAuth();
  const { can } = usePermissao();
  const contadores = useContadoresMenu();
  const visiveis = useVisiveis(TODOS_OS_ITENS);
  const grupos = NAVEGACAO.map((g) => ({
    ...g,
    itens: g.itens.filter((i) => visiveis.includes(i)),
  })).filter((g) => g.itens.length > 0);
  const doEscritorio = usuario?.tipo === "escritorio";
  const acao = doEscritorio
    ? can("empresas.gerenciar") && {
        href: "/empresas?nova=1",
        rotulo: "Nova empresa",
      }
    : can("notas.emitir") && { href: "/notas/emitir", rotulo: "Emitir nota" };

  return (
    <div className="hidden w-[248px] shrink-0 border-r lg:block">
      <aside
        aria-label="Menu"
        className="sticky top-0 flex h-[calc(100vh-1.5rem)] flex-col"
      >
        <div className="px-4 pb-3 pt-5">
          <p className="truncate text-[15px] font-semibold">{conta?.nome}</p>
          <p className="mt-0.5 text-[12px] text-muted-foreground">
            {doEscritorio ? "Escritório de contabilidade" : "Portal do cliente"}
          </p>
        </div>
        {acao && (
          <div className="px-3 pb-2">
            <Link
              to={acao.href}
              className="flex h-10 items-center gap-2 rounded-[10px] border px-3 text-[14px] font-medium transition-colors hover:bg-accent/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
              <Plus className="h-4 w-4" aria-hidden="true" />
              {acao.rotulo}
            </Link>
          </div>
        )}

        <nav
          aria-label="Navegação principal"
          className="rolagem-fina flex-1 space-y-5 overflow-y-auto px-3 py-2"
        >
          {grupos.map((grupo) => (
            <div key={grupo.titulo}>
              <p className="rotulo-secao mb-1.5 px-3">{grupo.titulo}</p>
              <ul className="space-y-0.5" role="list">
                {grupo.itens.map((item) => (
                  <li key={`${item.href}-${item.nome}`}>
                    <LinkNavegacao
                      item={item}
                      contador={contadores[item.href]}
                    />
                  </li>
                ))}
              </ul>
            </div>
          ))}
          <ListaEmpresas />
        </nav>

        <div className="p-3">
          <AlertaCertificado />
        </div>
      </aside>
    </div>
  );
}

/** Barra inferior do celular: telas do dia a dia; o resto fica no menu do avatar. */
export function BarraInferior() {
  const { pathname } = useLocation();
  const itens = useVisiveis(TODOS_OS_ITENS.filter((i) => i.noCelular)).slice(
    0,
    4,
  );

  return (
    <nav
      aria-label="Navegação principal"
      className="fixed inset-x-0 bottom-0 z-30 border-t bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden"
    >
      <ul
        className="grid"
        style={{
          gridTemplateColumns: `repeat(${itens.length}, minmax(0, 1fr))`,
        }}
        role="list"
      >
        {itens.map((item) => {
          const ativo = itemAtivo(item.href, pathname);
          return (
            <li key={`${item.href}-${item.nome}`}>
              <Link
                to={item.href}
                aria-current={ativo ? "page" : undefined}
                className={cn(
                  "flex flex-col items-center gap-1 py-2.5 text-[11px] font-semibold",
                  ativo ? "text-foreground" : "text-muted-foreground",
                )}
              >
                <item.icone className="h-5 w-5" aria-hidden="true" />
                {item.nome}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
