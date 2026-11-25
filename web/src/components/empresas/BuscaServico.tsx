import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Search } from "lucide-react";

import { Input } from "@/components/ui/input";
import { useDebounce } from "@/hooks/useDebounce";
import { queryKeys } from "@/lib/queryKeys";
import { cn } from "@/lib/utils";
import { catalogoService, formatarCodigoServico } from "@/services/catalogoService";
import type { ServicoNacional } from "@/types";

interface Props {
  contaId: string;
  onEscolher: (servico: ServicoNacional) => void;
  erro?: string;
}

/**
 * Busca na lista nacional de serviços da NFS-e por palavras ou código
 * (Etapa 4B): ninguém precisa saber o código de cor.
 */
export function BuscaServico({ contaId, onEscolher, erro }: Props) {
  const [termo, setTermo] = useState("");
  const [destaque, setDestaque] = useState(0);
  const atrasado = useDebounce(termo.trim(), 250);

  const resultados = useQuery({
    queryKey: queryKeys.catalogo.busca(contaId, atrasado),
    queryFn: () => catalogoService.buscar(contaId, atrasado),
    enabled: atrasado.length >= 2,
    staleTime: 5 * 60_000,
  });
  const lista = resultados.data ?? [];
  const aberta = atrasado.length >= 2;

  const escolher = (s: ServicoNacional) => {
    onEscolher(s);
    setTermo("");
  };

  return (
    <div className="space-y-1.5">
      <label htmlFor="busca-servico" className="text-sm font-medium">
        Serviço (lista nacional da NFS-e)
      </label>
      <div className="relative">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <Input
          id="busca-servico"
          role="combobox"
          aria-expanded={aberta}
          aria-controls="resultados-servico"
          aria-autocomplete="list"
          aria-invalid={!!erro}
          placeholder="Ex.: desenvolvimento de software, obra, consultoria ou 01.04"
          value={termo}
          onChange={(e) => {
            setTermo(e.target.value);
            setDestaque(0);
          }}
          onKeyDown={(e) => {
            if (e.key === "ArrowDown") {
              e.preventDefault();
              setDestaque((d) => Math.min(d + 1, lista.length - 1));
            } else if (e.key === "ArrowUp") {
              e.preventDefault();
              setDestaque((d) => Math.max(d - 1, 0));
            } else if (e.key === "Enter" && lista[destaque]) {
              e.preventDefault();
              escolher(lista[destaque]);
            }
          }}
          className="h-11 pl-9"
        />
      </div>
      {aberta && (
        <ul id="resultados-servico" role="listbox" aria-label="Serviços encontrados" className="max-h-64 overflow-y-auto rounded-xl border bg-popover p-1 shadow-md">
          {resultados.isLoading && <li className="px-3 py-2 text-[13px] text-muted-foreground">Buscando…</li>}
          {resultados.data && lista.length === 0 && <li className="px-3 py-2 text-[13px] text-muted-foreground">Nenhum serviço com essas palavras. Tente outras ou o código.</li>}
          {lista.map((s, i) => (
            <li key={s.codigo} role="option" aria-selected={i === destaque}>
              <button
                type="button"
                onClick={() => escolher(s)}
                onMouseEnter={() => setDestaque(i)}
                className={cn("w-full rounded-lg px-3 py-2 text-left", i === destaque && "bg-muted")}
              >
                <span className="ident block text-[12px] text-muted-foreground">
                  {formatarCodigoServico(s.codigo)} · item {s.item}
                </span>
                <span className="line-clamp-2 text-[13.5px]">{s.descricao}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
      {erro && <p className="text-xs text-destructive">{erro}</p>}
    </div>
  );
}
