import { Check, ChevronsUpDown } from "lucide-react";
import { useNavigate } from "react-router-dom";

import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";
import { formatarCnpj } from "@/lib/validations";

/** Empresa em foco do cliente, no topo (razão social e CNPJ), com troca quando há mais de uma. */
export function SeletorEmpresa() {
  const { empresas, empresaAtual, escolher } = useEmpresaAtual();
  const navigate = useNavigate();

  if (!empresaAtual) return null;

  const conteudo = (
    <span className="flex min-w-0 flex-col text-left leading-tight">
      <span className="truncate text-[13px] font-semibold">{empresaAtual.nomeExibicao}</span>
      <span className="ident truncate text-[11px] text-muted-foreground">{formatarCnpj(empresaAtual.cnpj)}</span>
    </span>
  );

  if (empresas.length < 2) {
    return <div className="hidden min-w-0 max-w-[260px] rounded-xl border bg-card px-3 py-1.5 md:block">{conteudo}</div>;
  }

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <button
          type="button"
          aria-label={`Empresa: ${empresaAtual.nomeExibicao}. Trocar de empresa`}
          className="flex min-w-0 max-w-[150px] items-center gap-2 rounded-xl border bg-card px-3 py-1.5 transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:max-w-[280px]"
        >
          {conteudo}
          <ChevronsUpDown className="h-4 w-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        </button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-72">
        <DropdownMenuLabel className="rotulo-secao">Suas empresas</DropdownMenuLabel>
        {empresas.map((e) => (
          <DropdownMenuItem
            key={e.id}
            onClick={() => {
              escolher(e.id);
              navigate("/");
            }}
            className="flex items-start gap-2"
          >
            <span className="mt-0.5 w-4">{e.id === empresaAtual.id && <Check className="h-4 w-4 text-primary" aria-hidden="true" />}</span>
            <span className="min-w-0">
              <span className="block truncate font-medium">{e.nomeExibicao}</span>
              <span className="ident block text-[11px] text-muted-foreground">{formatarCnpj(e.cnpj)}</span>
            </span>
          </DropdownMenuItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
