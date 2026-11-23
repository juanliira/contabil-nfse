import type { ReactNode } from "react";

import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import { cn } from "@/lib/utils";

interface ConfirmarAcaoDialogProps {
  aberto: boolean;
  onAbertoChange: (aberto: boolean) => void;
  titulo: string;
  descricao: ReactNode;
  rotuloConfirmar: string;
  onConfirmar: () => void;
  destrutiva?: boolean;
}

/** Confirmação para operações destrutivas ou difíceis de desfazer. */
export function ConfirmarAcaoDialog({
  aberto,
  onAbertoChange,
  titulo,
  descricao,
  rotuloConfirmar,
  onConfirmar,
  destrutiva = false,
}: ConfirmarAcaoDialogProps) {
  return (
    <AlertDialog open={aberto} onOpenChange={onAbertoChange}>
      <AlertDialogContent>
        <AlertDialogHeader>
          <AlertDialogTitle>{titulo}</AlertDialogTitle>
          <AlertDialogDescription>{descricao}</AlertDialogDescription>
        </AlertDialogHeader>
        <AlertDialogFooter>
          <AlertDialogCancel>Cancelar</AlertDialogCancel>
          <AlertDialogAction
            className={cn(destrutiva && "bg-destructive text-destructive-foreground hover:bg-destructive/90")}
            onClick={onConfirmar}
          >
            {rotuloConfirmar}
          </AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  );
}
