import type { ReactNode } from "react";

import { AppSidebar, BarraInferior, TrilhoIcones } from "@/components/layout/AppSidebar";
import { AppTopbar } from "@/components/layout/AppTopbar";
import { cn } from "@/lib/utils";

interface MainLayoutProps {
  children: ReactNode;
  /**
   * `pagina` (padrão): conteúdo centralizado com largura máxima.
   * `largo`: usa toda a largura (tabelas, painel).
   */
  variante?: "pagina" | "largo";
}

/**
 * D19: no desktop, o app fica numa moldura com borda fina sobre o fundo mais escuro;
 * trilho de ícones, menu e conteúdo lado a lado. `overflow-clip` (e não `hidden`)
 * para o menu continuar fixo ao rolar. No celular, tela cheia com a barra inferior.
 */
export function MainLayout({ children, variante = "pagina" }: MainLayoutProps) {
  return (
    <div className="min-h-screen bg-shell lg:p-3">
      <div className="flex min-h-screen overflow-clip bg-background lg:min-h-[calc(100vh-1.5rem)] lg:rounded-[22px] lg:border">
        <TrilhoIcones />
        <AppSidebar />
        <div className="flex min-w-0 flex-1 flex-col">
          <AppTopbar />
          <main
            className={cn(
              "animate-surgir flex-1 pb-24 lg:pb-10",
              variante === "pagina" && "mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-7",
              variante === "largo" && "w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-7",
            )}
          >
            {children}
          </main>
        </div>
      </div>
      <BarraInferior />
    </div>
  );
}
