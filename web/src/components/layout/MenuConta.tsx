import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { FileText, LogOut, Moon, ShieldCheck, Sun } from "lucide-react";

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { useVisiveis } from "@/components/layout/useVisiveis";
import { NAVEGACAO } from "@/components/layout/navegacao";
import { rotuloPapel } from "@/constants/papeis";
import { useAuth } from "@/contexts/AuthContext";
import { useTheme } from "@/hooks/use-theme";
import { usePermissao } from "@/hooks/usePermissao";

interface MenuContaProps {
  /** O botão que abre o menu (avatar no celular, cartão do usuário no menu lateral). */
  children: ReactNode;
  lado?: "top" | "bottom" | "right";
  alinhamento?: "start" | "end";
  /** No celular, as telas que não cabem na barra inferior entram aqui. */
  comTelas?: boolean;
}

export function MenuConta({ children, lado = "bottom", alinhamento = "end", comTelas = false }: MenuContaProps) {
  const { usuario, logout } = useAuth();
  const { papel } = usePermissao();
  const { theme, toggleTheme } = useTheme();
  const telasExtras = useVisiveis(NAVEGACAO.slice(1).flatMap((g) => g.itens));

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>{children}</DropdownMenuTrigger>
      <DropdownMenuContent side={lado} align={alinhamento} className="w-64 p-1.5">
        <DropdownMenuLabel className="px-2 py-2">
          <p className="text-[14px] font-semibold">{usuario?.nome}</p>
          <p className="mt-0.5 text-[12px] font-normal text-muted-foreground">{usuario?.email}</p>
          {papel && <p className="mt-0.5 text-[12px] font-normal text-muted-foreground">{rotuloPapel(papel)}</p>}
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        {comTelas && telasExtras.length > 0 && (
          <>
            {telasExtras.map((i) => (
              <DropdownMenuItem key={i.href} asChild>
                <Link to={i.href}>
                  <i.icone className="mr-2 h-4 w-4" />
                  {i.nome}
                </Link>
              </DropdownMenuItem>
            ))}
            <DropdownMenuSeparator />
          </>
        )}
        {/* No celular o botão de tema sai do topo (falta espaço) e fica aqui. */}
        <DropdownMenuItem onSelect={toggleTheme} className="sm:hidden">
          {theme === "dark" ? <Sun className="mr-2 h-4 w-4" /> : <Moon className="mr-2 h-4 w-4" />}
          {theme === "dark" ? "Usar tema claro" : "Usar tema escuro"}
        </DropdownMenuItem>
        <DropdownMenuItem asChild>
          <Link to="/termos" target="_blank">
            <FileText className="mr-2 h-4 w-4" />
            Termos de Uso
          </Link>
        </DropdownMenuItem>
        <DropdownMenuItem asChild>
          <Link to="/privacidade" target="_blank">
            <ShieldCheck className="mr-2 h-4 w-4" />
            Política de Privacidade
          </Link>
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem onClick={() => void logout()} className="text-destructive focus:bg-destructive/10 focus:text-destructive">
          <LogOut className="mr-2 h-4 w-4" />
          Sair
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
