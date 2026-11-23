import type { ReactNode } from "react";

import { AppSidebar, BarraInferior } from "@/components/layout/AppSidebar";
import { AppTopbar } from "@/components/layout/AppTopbar";
import { cn } from "@/lib/utils";

interface MainLayoutProps {
  children: ReactNode;
  /**
   * `pagina` (padrão): conteúdo centralizado com largura máxima.
   * `largo`: usa toda a largura (tabelas, quadro de captação).
   */
  variante?: "pagina" | "largo";
}

/**
 * No desktop, o app fica numa moldura arredondada sobre um fundo cinza (como Finwold
 * e Veriq): menu lateral à esquerda e as páginas numa área com borda própria.
 * No celular, ocupa a tela toda com a barra inferior.
 */
export function MainLayout({ children, variante = "pagina" }: MainLayoutProps) {
  return (
    <div className="min-h-screen bg-shell lg:bg-background lg:p-2.5">
      <div className="flex min-h-screen lg:min-h-[calc(100vh-1.25rem)] lg:rounded-2xl lg:border lg:bg-shell">
        <AppSidebar />
        <div className="flex min-w-0 flex-1 flex-col lg:my-2.5 lg:mr-2.5 lg:rounded-2xl lg:border lg:bg-shell lg:shadow-suave">
          <AppTopbar />
          <main
            className={cn(
              "flex-1 pb-24 lg:pb-0",
              variante === "pagina" && "mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8",
              variante === "largo" && "w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8",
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
