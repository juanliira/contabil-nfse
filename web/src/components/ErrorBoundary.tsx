import { Component, type ErrorInfo, type ReactNode } from "react";
import { AlertTriangle, RotateCcw } from "lucide-react";
import { Button } from "@/components/ui/button";
import { ehErroDeVersao } from "@/lib/recargaAposPublicacao";

interface Props {
  children: ReactNode;
}

interface State {
  error: Error | null;
}

/**
 * Captura erros de render em qualquer tela e mostra um fallback amigável em vez
 * de uma tela branca (o app não tinha nenhum error boundary).
 */
export class ErrorBoundary extends Component<Props, State> {
  state: State = { error: null };

  static getDerivedStateFromError(error: Error): State {
    return { error };
  }

  componentDidCatch(error: Error, info: ErrorInfo) {
    // Mantém o erro no console para diagnóstico.
    console.error("ErrorBoundary capturou um erro:", error, info.componentStack);
  }

  handleReset = () => {
    this.setState({ error: null });
  };

  render() {
    const { error } = this.state;
    if (!error) return this.props.children;
    const versaoNova = ehErroDeVersao(error);

    return (
      <div className="flex min-h-screen items-center justify-center bg-background p-6">
        <div className="w-full max-w-md rounded-2xl border border-border/60 bg-card p-8 text-center shadow-sm">
          <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-destructive/10">
            <AlertTriangle className="h-7 w-7 text-destructive" />
          </div>
          <h1 className="text-lg font-bold tracking-tight text-foreground">
            {versaoNova ? "O sistema foi atualizado" : "Algo deu errado"}
          </h1>
          <p className="mt-1.5 text-sm text-muted-foreground">
            {versaoNova
              ? "Recarregue a página para usar a versão nova. Se continuar, confira sua conexão."
              : "Ocorreu um erro inesperado ao exibir esta tela. Tente novamente."}
          </p>
          {error.message && !versaoNova && (
            <pre className="mt-4 max-h-32 overflow-auto rounded-lg bg-muted/60 px-3 py-2 text-left text-[11px] leading-relaxed text-muted-foreground">
              {error.message}
            </pre>
          )}
          <div className="mt-6 flex items-center justify-center gap-2">
            <Button variant="outline" size="sm" onClick={this.handleReset}>
              <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
              Tentar novamente
            </Button>
            <Button size="sm" onClick={() => window.location.reload()}>
              Recarregar página
            </Button>
          </div>
        </div>
      </div>
    );
  }
}
