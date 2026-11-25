import { useState } from "react";

import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";

const MOTIVOS: [string, string][] = [
  ["1", "Erro na emissão"],
  ["2", "Serviço não prestado"],
  ["9", "Outros"],
];

interface Props {
  aberto: boolean;
  cancelando: boolean;
  onConfirmar: (codigoMotivo: string, motivo: string) => void;
  onFechar: () => void;
}

/** Motivo e justificativa do cancelamento (leiaute e101101). A Sefin decide o prazo. */
export function CancelarNotaDialog({ aberto, cancelando, onConfirmar, onFechar }: Props) {
  const [codigo, setCodigo] = useState("1");
  const [motivo, setMotivo] = useState("");
  const curto = motivo.trim().length < 15;

  return (
    <Dialog open={aberto} onOpenChange={(a) => !a && onFechar()}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>Cancelar a nota</DialogTitle>
          <DialogDescription>O cancelamento vai para a Receita e não pode ser desfeito. Para corrigir valor ou descrição, prefira substituir a nota.</DialogDescription>
        </DialogHeader>
        <div className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="cancelar-motivo-codigo">Motivo</Label>
            <Select value={codigo} onValueChange={setCodigo}>
              <SelectTrigger id="cancelar-motivo-codigo" className="h-11">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {MOTIVOS.map(([c, r]) => (
                  <SelectItem key={c} value={c}>
                    {r}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="cancelar-justificativa">Justificativa</Label>
            <Textarea id="cancelar-justificativa" rows={3} maxLength={255} value={motivo} onChange={(e) => setMotivo(e.target.value)} />
            <p className="text-[12px] text-muted-foreground">De 15 a 255 caracteres ({motivo.trim().length}).</p>
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={onFechar} disabled={cancelando}>
            Voltar
          </Button>
          <Button variant="destructive" disabled={curto || cancelando} onClick={() => onConfirmar(codigo, motivo.trim())}>
            {cancelando ? "Cancelando na Receita…" : "Cancelar a nota"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
