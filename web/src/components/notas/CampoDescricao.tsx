import { useState } from "react";
import { BookText } from "lucide-react";

import { CampoErro } from "@/components/shared/CampoErro";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Textarea } from "@/components/ui/textarea";
import type { TextoDescricao } from "@/types";

interface Props {
  valor: string;
  onChange: (valor: string) => void;
  textos: TextoDescricao[];
  erro?: string;
}

/**
 * Descrição do serviço com os textos salvos da empresa: botão "Textos salvos" ou
 * digitar "/" no começo para filtrar pelo título (M4).
 */
export function CampoDescricao({ valor, onChange, textos, erro }: Props) {
  const [aberto, setAberto] = useState(false);
  const comando = valor.startsWith("/") ? valor.slice(1).toLowerCase() : null;
  const filtrados = textos.filter((t) => comando === null || t.titulo.toLowerCase().includes(comando));
  const mostrarSugestoes = comando !== null && filtrados.length > 0;

  const usar = (texto: TextoDescricao) => {
    onChange(texto.texto);
    setAberto(false);
  };

  return (
    <div className="space-y-1.5">
      <div className="flex items-end justify-between gap-2">
        <Label htmlFor="descricao">O que foi feito</Label>
        {textos.length > 0 && (
          <Popover open={aberto} onOpenChange={setAberto}>
            <PopoverTrigger asChild>
              <Button type="button" variant="ghost" size="sm" className="h-8 gap-1.5 text-[13px]">
                <BookText className="h-3.5 w-3.5" aria-hidden="true" />
                Textos salvos
              </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-80 p-1">
              <ListaTextos textos={textos} onUsar={usar} />
            </PopoverContent>
          </Popover>
        )}
      </div>
      <Textarea
        id="descricao"
        rows={4}
        maxLength={2000}
        value={valor}
        onChange={(e) => onChange(e.target.value)}
        placeholder={textos.length > 0 ? "Descreva o serviço, ou digite / para usar um texto salvo" : "Descreva o serviço prestado"}
        aria-invalid={!!erro}
        aria-describedby={erro ? "erro-descricao" : undefined}
        className="text-[15px]"
      />
      {mostrarSugestoes && (
        <div className="rounded-xl border bg-popover p-1 shadow-md">
          <ListaTextos textos={filtrados} onUsar={usar} />
        </div>
      )}
      <div className="flex justify-between">
        <CampoErro id="erro-descricao" mensagem={erro} />
        <span className="ml-auto text-[12px] text-muted-foreground">{valor.length}/2000</span>
      </div>
    </div>
  );
}

function ListaTextos({ textos, onUsar }: { textos: TextoDescricao[]; onUsar: (t: TextoDescricao) => void }) {
  return (
    <ul className="max-h-64 overflow-y-auto" aria-label="Textos salvos">
      {textos.map((t) => (
        <li key={t.id}>
          <button type="button" onClick={() => onUsar(t)} className="w-full rounded-lg px-3 py-2 text-left hover:bg-muted focus-visible:bg-muted focus-visible:outline-none">
            <span className="block text-[14px] font-medium">{t.titulo}</span>
            <span className="line-clamp-2 text-[12.5px] text-muted-foreground">{t.texto}</span>
          </button>
        </li>
      ))}
    </ul>
  );
}
