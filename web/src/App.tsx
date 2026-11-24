import { Suspense } from "react";
import { BrowserRouter, useRoutes } from "react-router-dom";
import { QueryClientProvider } from "@tanstack/react-query";

import { ErrorBoundary } from "@/components/ErrorBoundary";
import { Loading } from "@/components/ui/loading";
import { Toaster } from "@/components/ui/toaster";
import { TooltipProvider } from "@/components/ui/tooltip";
import { queryClient } from "@/config/queryClient";
import { routes } from "@/config/routes";
import { AuthProvider } from "@/contexts/AuthContext";
import { EmpresaAtualProvider } from "@/contexts/EmpresaAtualContext";
import { ThemeProvider } from "@/contexts/ThemeContext";

function Rotas() {
  return useRoutes(routes);
}

export default function App() {
  return (
    <ThemeProvider>
      <QueryClientProvider client={queryClient}>
        <TooltipProvider>
          <BrowserRouter future={{ v7_startTransition: true, v7_relativeSplatPath: true }}>
            <AuthProvider>
              <EmpresaAtualProvider>
              <ErrorBoundary>
                <Suspense
                  fallback={
                    <div className="flex min-h-screen items-center justify-center">
                      <Loading />
                    </div>
                  }
                >
                  <Rotas />
                </Suspense>
              </ErrorBoundary>
              </EmpresaAtualProvider>
            </AuthProvider>
          </BrowserRouter>
          <Toaster />
        </TooltipProvider>
      </QueryClientProvider>
    </ThemeProvider>
  );
}
