import { Link, useLocation } from "react-router-dom";
import { ChevronsUpDown } from "lucide-react";

import { MenuConta } from "@/components/layout/MenuConta";
import { itemAtivo, NAVEGACAO, TODOS_OS_ITENS, type ItemNavegacao } from "@/components/layout/navegacao";
import { useVisiveis } from "@/components/layout/useVisiveis";
import { MarcaSelo } from "@/components/marca/Logo";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { NOME_PRODUTO } from "@/config/marca";
import { rotuloPapel } from "@/constants/papeis";
import { useAuth } from "@/contexts/AuthContext";
import { usePermissao } from "@/hooks/usePermissao";
import { cn } from "@/lib/utils";

interface Contador {
  valor: number;
  rotulo: string;
  /** Pendência para resolver (vermelho, como notificação) ou só informação. */
  tom: "alerta" | "neutro";
}

/** Contadores do menu. Hoje só a segurança pendente; as próximas etapas somam notas e guias. */
function useContadores(): Partial<Record<ItemNavegacao["href"], Contador>> {
  const { precisaConfigurarDuasEtapas } = useAuth();
  return precisaConfigurarDuasEtapas ? { "/seguranca": { valor: 1, rotulo: "Ative a verificação em duas etapas", tom: "alerta" } } : {};
}

function LinkNavegacao({ item, contador }: { item: ItemNavegacao; contador?: Contador }) {
  const { pathname } = useLocation();
  const ativo = itemAtivo(item.href, pathname);

  return (
    <Link
      to={item.href}
      aria-current={ativo ? "page" : undefined}
      className={cn(
        "relative flex items-center gap-2.5 rounded-lg px-3 py-2 text-[14px] font-medium transition-colors",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
        ativo
          ? "bg-sidebar-accent text-sidebar-accent-foreground shadow-suave"
          : "text-sidebar-foreground hover:bg-foreground/[0.04] hover:text-foreground",
      )}
    >
      {/* Marca do item ativo: um filete de tinta ultramar. */}
      {ativo && <span aria-hidden="true" className="absolute inset-y-2 left-0 w-[3px] rounded-full bg-primary" />}
      <item.icone className={cn("h-[18px] w-[18px] shrink-0", ativo ? "text-primary" : "opacity-70")} aria-hidden="true" />
      <span className="flex-1">{item.nome}</span>
      {contador && (
        <span
          className={cn(
            "num font-mono text-[11px] font-medium",
            contador.tom === "alerta"
              ? "flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-warning px-1 text-warning-foreground"
              : "rounded-md border bg-card px-1.5 text-foreground",
          )}
          title={contador.rotulo}
        >
          {contador.valor}
          <span className="sr-only"> ({contador.rotulo})</span>
        </span>
      )}
    </Link>
  );
}

export function AppSidebar() {
  const { usuario, conta } = useAuth();
  const { papel } = usePermissao();
  const contadores = useContadores();
  const visiveis = useVisiveis(TODOS_OS_ITENS);
  const grupos = NAVEGACAO.map((g) => ({ ...g, itens: g.itens.filter((i) => visiveis.includes(i)) })).filter((g) => g.itens.length > 0);

  return (
    <aside className="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-r bg-sidebar lg:flex">
      <div className="flex h-[72px] shrink-0 items-center gap-3 px-5">
        <MarcaSelo />
        <div className="min-w-0">
          <p className="font-titulo text-[17px] font-bold leading-none tracking-tight">{NOME_PRODUTO}</p>
          <p className="mt-1.5 truncate text-[12px] leading-none text-muted-foreground">{conta?.nome}</p>
        </div>
      </div>

      <nav aria-label="Navegação principal" className="rolagem-fina flex-1 space-y-6 overflow-y-auto px-3 py-3">
        {grupos.map((grupo) => (
          <div key={grupo.titulo}>
            <p className="rotulo-secao mb-2 px-3">{grupo.titulo}</p>
            <ul className="space-y-0.5" role="list">
              {grupo.itens.map((item) => (
                <li key={item.href}>
                  <LinkNavegacao item={item} contador={contadores[item.href]} />
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>

      <div className="p-3">
        <MenuConta lado="top" alinhamento="start">
          <button
            type="button"
            aria-label="Menu da conta"
            className="flex w-full items-center gap-2.5 rounded-xl border bg-card p-2.5 text-left shadow-suave transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <AvatarIniciais nome={usuario?.nome ?? "Usuário"} />
            <span className="min-w-0 flex-1">
              <span className="block truncate text-[13px] font-semibold">{usuario?.nome}</span>
              <span className="block truncate text-[12px] text-muted-foreground">{papel ? rotuloPapel(papel) : usuario?.email}</span>
            </span>
            <ChevronsUpDown className="h-4 w-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          </button>
        </MenuConta>
      </div>
    </aside>
  );
}

/** Barra inferior do celular: telas do dia a dia; o resto fica no menu do avatar. */
export function BarraInferior() {
  const { pathname } = useLocation();
  const itens = useVisiveis(TODOS_OS_ITENS.filter((i) => i.noCelular)).slice(0, 4);

  return (
    <nav
      aria-label="Navegação principal"
      className="fixed inset-x-0 bottom-0 z-30 border-t bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden"
    >
      <ul className="grid" style={{ gridTemplateColumns: `repeat(${itens.length}, minmax(0, 1fr))` }} role="list">
        {itens.map((item) => {
          const ativo = itemAtivo(item.href, pathname);
          return (
            <li key={item.href}>
              <Link
                to={item.href}
                aria-current={ativo ? "page" : undefined}
                className={cn("flex flex-col items-center gap-1 py-2.5 text-[11px] font-semibold", ativo ? "text-primary" : "text-muted-foreground")}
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
