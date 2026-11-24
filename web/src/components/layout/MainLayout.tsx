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
 * Menu lateral fixo sobre o fundo "papel"; as páginas ocupam o resto, com as
 * folhas (cartões) brancas por cima. No celular, tela cheia com a barra inferior.
 */
export function MainLayout({ children, variante = "pagina" }: MainLayoutProps) {
  return (
    <div className="flex min-h-screen bg-background">
      <AppSidebar />
      <div className="flex min-w-0 flex-1 flex-col">
        <AppTopbar />
        <main
          className={cn(
            "animate-surgir flex-1 pb-24 lg:pb-12",
            variante === "pagina" && "mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-8",
            variante === "largo" && "w-full px-4 py-6 sm:px-6 lg:px-10 lg:py-8",
          )}
        >
          {children}
        </main>
      </div>
      <BarraInferior />
    </div>
  );
}
