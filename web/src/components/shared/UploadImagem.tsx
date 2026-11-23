import { useRef } from "react";
import { ImageUp, Trash2 } from "lucide-react";

import { Button } from "@/components/ui/button";
import { useToast } from "@/hooks/use-toast";
import { cn } from "@/lib/utils";

const TIPOS_ACEITOS = "image/png,image/jpeg,image/webp";

interface UploadImagemProps {
  rotulo: string;
  url: string | null;
  /** Texto alternativo da prévia. */
  alt: string;
  tamanhoMaximoMb: number;
  enviando?: boolean;
  removendo?: boolean;
  /** Sem `onEnviar`, só mostra a imagem (callback opcional em vez de flag). */
  onEnviar?: (arquivo: File) => void;
  onRemover?: () => void;
  /** `capa` ocupa a largura (16:9); `logo` é uma caixa com a imagem contida. */
  formato?: "capa" | "logo";
}

export function UploadImagem({
  rotulo,
  url,
  alt,
  tamanhoMaximoMb,
  enviando = false,
  removendo = false,
  onEnviar,
  onRemover,
  formato = "logo",
}: UploadImagemProps) {
  const seletor = useRef<HTMLInputElement>(null);
  const { toast } = useToast();

  const escolher = (arquivo: File | undefined) => {
    if (!arquivo || !onEnviar) return;
    if (arquivo.size > tamanhoMaximoMb * 1024 * 1024) {
      toast({ title: "Arquivo muito grande", description: `O limite é ${tamanhoMaximoMb} MB.`, variant: "destructive" });
      return;
    }
    onEnviar(arquivo);
  };

  return (
    <div className="space-y-3">
      <div
        className={cn(
          "flex items-center justify-center overflow-hidden rounded-lg border border-dashed bg-muted/40",
          formato === "capa" ? "aspect-[16/9]" : "h-32 p-4",
        )}
      >
        {url ? (
          <img src={url} alt={alt} className={formato === "capa" ? "h-full w-full object-cover" : "max-h-full max-w-full object-contain"} />
        ) : (
          <p className="text-sm text-muted-foreground">Sem {rotulo.toLowerCase()}</p>
        )}
      </div>
      {onEnviar && (
        <>
          <input
            ref={seletor}
            type="file"
            accept={TIPOS_ACEITOS}
            className="sr-only"
            aria-label={`Selecionar arquivo: ${rotulo}`}
            onChange={(e) => {
              escolher(e.target.files?.[0]);
              e.target.value = "";
            }}
          />
          <div className="flex gap-2">
            <Button type="button" variant="outline" className="flex-1" disabled={enviando} onClick={() => seletor.current?.click()}>
              <ImageUp className="h-4 w-4" aria-hidden="true" />
              {enviando ? "Enviando…" : url ? `Trocar ${rotulo.toLowerCase()}` : `Enviar ${rotulo.toLowerCase()}`}
            </Button>
            {url && onRemover && (
              <Button type="button" variant="ghost" size="icon" aria-label={`Remover ${rotulo.toLowerCase()}`} disabled={removendo} onClick={onRemover}>
                <Trash2 className="h-4 w-4" />
              </Button>
            )}
          </div>
          <p className="text-xs text-muted-foreground">PNG, JPG ou WebP, até {tamanhoMaximoMb} MB.</p>
        </>
      )}
    </div>
  );
}
