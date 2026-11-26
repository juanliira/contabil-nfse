import { useState, type FormEvent } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { FilePlus2, FlaskConical, Moon, Search, Sun } from "lucide-react";

import { MenuConta } from "@/components/layout/MenuConta";
import { SeletorEmpresa } from "@/components/layout/SeletorEmpresa";
import { itemDaPagina } from "@/components/layout/navegacao";
import { MarcaSelo } from "@/components/marca/Logo";
import { AvatarIniciais } from "@/components/shared/AvatarIniciais";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { useTheme } from "@/hooks/use-theme";
import { usePermissao } from "@/hooks/usePermissao";

/** Busca do escritório: leva à lista de empresas já filtrada (nome ou CNPJ). */
function BuscaEmpresas() {
  const [termo, setTermo] = useState("");
  const navigate = useNavigate();
  const buscar = (e: FormEvent) => {
    e.preventDefault();
    const t = termo.trim();
    navigate(t ? `/empresas?busca=${encodeURIComponent(t)}` : "/empresas");
  };

  return (
    <form role="search" onSubmit={buscar} className="hidden min-w-0 flex-1 justify-center md:flex">
      <label className="flex h-10 w-full max-w-[520px] items-center gap-2.5 rounded-xl border bg-card px-3 text-muted-foreground focus-within:ring-2 focus-within:ring-ring">
        <Search className="h-4 w-4 shrink-0" aria-hidden="true" />
        <span className="sr-only">Buscar empresa</span>
        <input
          value={termo}
          onChange={(e) => setTermo(e.target.value)}
          placeholder="Buscar empresa por nome ou CNPJ"
          className="min-w-0 flex-1 bg-transparent text-[14px] text-foreground outline-none placeholder:text-muted-foreground"
        />
      </label>
    </form>
  );
}

/** Barra superior (D19): caminho, busca, tema e a ação principal. */
export function AppTopbar() {
  const { usuario, conta } = useAuth();
  const { can } = usePermissao();
  const { theme, toggleTheme } = useTheme();
  const { pathname } = useLocation();
  const pagina = itemDaPagina(pathname, usuario?.tipo);
  const emDetalhe = pagina && pagina.href !== "/" && pathname !== pagina.href;
  const doEscritorio = usuario?.tipo === "escritorio";
  const { empresaAtual } = useEmpresaAtual();
  // Cliente com a empresa em configuração não tem o que emitir: o botão some (a pendência está no painel).
  const naEmissao = pathname === "/notas/emitir";
  const mostraEmitir = !naEmissao && can("notas.emitir") && (doEscritorio || empresaAtual?.podeEmitir === true);

  return (
    <header className="sticky top-0 z-20 border-b bg-background/90 backdrop-blur-md">
      <div className="flex h-[64px] items-center gap-3 px-4 sm:px-6">
        <Link to="/" className="lg:hidden" aria-label="Ir para o painel">
          <MarcaSelo />
        </Link>

        {/* Onde estou: "Escritório / Empresas / Detalhe". */}
        <nav aria-label="Caminho" className="hidden min-w-0 items-center gap-1.5 text-[14px] sm:flex">
          <span className="truncate text-muted-foreground">{conta?.nome}</span>
          {pagina && (
            <>
              <span className="text-muted-foreground" aria-hidden="true">/</span>
              {emDetalhe ? (
                <Link to={pagina.href} className="font-medium text-muted-foreground hover:text-foreground">
                  {pagina.nome}
                </Link>
              ) : (
                <span className="font-semibold" aria-current="page">{pagina.nome}</span>
              )}
              {emDetalhe && (
                <>
                  <span className="text-muted-foreground" aria-hidden="true">/</span>
                  <span className="font-semibold" aria-current="page">{naEmissao ? "Emitir nota" : "Detalhe"}</span>
                </>
              )}
            </>
          )}
        </nav>

        {doEscritorio ? <BuscaEmpresas /> : <div className="flex-1" />}

        <div className="ml-auto flex min-w-0 items-center gap-2">
          {conta?.demo && (
            <span
              className="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-warning/15 px-2.5 py-1 text-[12px] font-medium text-warning-texto"
              title="Dados fictícios para demonstração. Não são de clientes reais."
            >
              <FlaskConical className="h-3.5 w-3.5" aria-hidden="true" />
              <span className="hidden sm:inline">Demonstração</span>
              <span className="sm:hidden">Demo</span>
            </span>
          )}
          {!doEscritorio && <SeletorEmpresa />}
          <Button variant="outline" size="icon" className="hidden h-10 w-10 sm:inline-flex" aria-label={theme === "dark" ? "Usar tema claro" : "Usar tema escuro"} onClick={toggleTheme}>
            {theme === "dark" ? <Sun className="h-[17px] w-[17px]" /> : <Moon className="h-[17px] w-[17px]" />}
          </Button>
          {mostraEmitir && (
            <Button asChild className="hidden h-10 gap-2 sm:inline-flex">
              <Link to="/notas/emitir">
                <FilePlus2 className="h-4 w-4" aria-hidden="true" />
                Emitir nota
              </Link>
            </Button>
          )}
          {/* No desktop o menu da conta fica no trilho de ícones. */}
          <div className="lg:hidden">
            <MenuConta comTelas>
              <button type="button" className="ml-1 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Menu da conta">
                <AvatarIniciais nome={usuario?.nome ?? "Usuário"} />
              </button>
            </MenuConta>
          </div>
        </div>
      </div>
    </header>
  );
}
