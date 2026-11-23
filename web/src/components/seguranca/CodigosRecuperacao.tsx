import { Copy, Download } from "lucide-react";

import { Button } from "@/components/ui/button";
import { NOME_PRODUTO } from "@/config/marca";
import { useToast } from "@/hooks/use-toast";

/** Mostra os códigos uma única vez: a API não guarda o texto, só o HMAC. */
export function CodigosRecuperacao({ codigos }: { codigos: string[] }) {
  const { toast } = useToast();
  const texto = codigos.join("\n");

  const copiar = async () => {
    try {
      await navigator.clipboard.writeText(texto);
      toast({ title: "Códigos copiados" });
    } catch {
      toast({ title: "Não foi possível copiar", description: "Selecione os códigos e copie à mão.", variant: "destructive" });
    }
  };

  const baixar = () => {
    const arquivo = new Blob([`Códigos de recuperação · ${NOME_PRODUTO}\nCada código vale uma vez.\n\n${texto}\n`], { type: "text/plain" });
    const url = URL.createObjectURL(arquivo);
    const link = document.createElement("a");
    link.href = url;
    link.download = "codigos-de-recuperacao.txt";
    link.click();
    URL.revokeObjectURL(url);
  };

  return (
    <div className="space-y-3 rounded-xl border border-warning/30 bg-warning/5 p-4">
      <p className="text-[14px] font-semibold">Guarde estes códigos agora</p>
      <p className="text-[13px] text-muted-foreground">
        Se perder o celular, cada código permite entrar uma vez. Eles não aparecem de novo.
      </p>
      <ul aria-label="Códigos de recuperação" className="num grid grid-cols-2 gap-2 rounded-lg border bg-card p-3 font-mono text-[14px]">
        {codigos.map((c) => (
          <li key={c}>{c}</li>
        ))}
      </ul>
      <div className="flex flex-wrap gap-2">
        <Button type="button" variant="outline" size="sm" className="gap-1.5" onClick={() => void copiar()}>
          <Copy className="h-4 w-4" aria-hidden="true" />
          Copiar
        </Button>
        <Button type="button" variant="outline" size="sm" className="gap-1.5" onClick={baixar}>
          <Download className="h-4 w-4" aria-hidden="true" />
          Baixar .txt
        </Button>
      </div>
    </div>
  );
}
