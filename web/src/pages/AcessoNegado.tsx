import { Link } from "react-router-dom";
import { ShieldAlert } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { Button } from "@/components/ui/button";

export default function AcessoNegado() {
  return (
    <MainLayout>
      <div className="flex flex-col items-center gap-4 py-20 text-center">
        <ShieldAlert className="h-12 w-12 text-muted-foreground" aria-hidden="true" />
        <h2 className="text-xl font-semibold">Você não tem acesso a esta tela</h2>
        <p className="max-w-sm text-sm text-muted-foreground">Se precisar, peça ao administrador da conta para liberar.</p>
        <Button asChild variant="outline">
          <Link to="/">Voltar para Meu dia</Link>
        </Button>
      </div>
    </MainLayout>
  );
}
