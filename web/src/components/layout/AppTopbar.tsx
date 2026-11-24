import { Link, useLocation } from "react-router-dom";
import { ChevronRight, FlaskConical, Moon, Sun } from "lucide-react";

import { MenuConta } from "@/components/layout/MenuConta";
import { SeletorEmpresa } from "@/components/layout/SeletorEmpresa";
import { itemDaPagina } from "@/components/layout/navegacao";
import { MarcaSelo } from "@/components/marca/Logo";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/contexts/AuthContext";
import { useTheme } from "@/hooks/use-theme";

export function AppTopbar() {
  const { usuario, conta } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const { pathname } = useLocation();
  const pagina = itemDaPagina(pathname, usuario?.tipo);
  const emDetalhe = pagina && pagina.href !== "/" && pathname !== pagina.href;

  return (
    <header className="sticky top-0 z-20 border-b bg-background/85 backdrop-blur-md">
      <div className="flex h-[60px] items-center gap-3 px-4 sm:px-6 lg:px-10">
        <Link to="/" className="lg:hidden" aria-label="Ir para o painel">
          <MarcaSelo />
        </Link>

        {/* Onde estou: "Usuários" ou "Usuários › Detalhe". */}
        {pagina && (
          <nav aria-label="Caminho" className="hidden items-center gap-1.5 text-[13px] sm:flex">
            <Link
              to={pagina.href}
              className="inline-flex items-center gap-1.5 rounded-lg border bg-card px-2.5 py-1 font-medium shadow-suave hover:bg-muted/60"
            >
              <pagina.icone className="h-3.5 w-3.5 text-muted-foreground" aria-hidden="true" />
              {pagina.nome}
            </Link>
            {emDetalhe && (
              <>
                <ChevronRight className="h-3.5 w-3.5 text-muted-foreground" aria-hidden="true" />
                <span className="text-muted-foreground" aria-current="page">
                  Detalhe
                </span>
              </>
            )}
          </nav>
        )}

        {conta?.demo && (
          <span
            className="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-warning/30 bg-warning/10 px-2 py-1 text-[12px] font-medium text-warning-texto"
            title="Dados fictícios para demonstração. Não são de clientes reais."
          >
            <FlaskConical className="h-3.5 w-3.5" aria-hidden="true" />
            <span className="hidden sm:inline">Conta de demonstração</span>
            <span className="sm:hidden">Demo</span>
          </span>
        )}

        <div className="ml-auto flex min-w-0 items-center gap-1.5">
          <SeletorEmpresa />
          <Button variant="ghost" size="icon" className="hidden sm:inline-flex" aria-label={theme === "dark" ? "Usar tema claro" : "Usar tema escuro"} onClick={toggleTheme}>
            {theme === "dark" ? <Sun className="h-[18px] w-[18px]" /> : <Moon className="h-[18px] w-[18px]" />}
          </Button>
          {/* No desktop o menu da conta fica no cartão do usuário, no menu lateral. */}
          <div className="lg:hidden">
            <MenuConta comTelas>
              <button
                type="button"
                className="ml-1 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                aria-label="Menu da conta"
              >
                <AvatarIniciais nome={usuario?.nome ?? "Usuário"} />
              </button>
            </MenuConta>
          </div>
        </div>
      </div>
    </header>
  );
}
