import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { authService } from "@/services/authService";

const schema = z.object({
  senha: z.string().min(1, "Informe a senha."),
  codigo: z.string().trim().max(20).optional(),
});

type Dados = z.infer<typeof schema>;

interface ReautenticarDialogProps {
  aberto: boolean;
  onConfirmado: () => void;
  onCancelar: () => void;
}

export function ReautenticarDialog({ aberto, onConfirmado, onCancelar }: ReautenticarDialogProps) {
  const { usuario } = useAuth();
  const pedeCodigo = (usuario?.duasEtapas.ativa ?? false) && !usuario?.duasEtapas.suspensa;
  const [erro, setErro] = useState("");
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<Dados>({ resolver: zodResolver(schema) });

  const confirmar = async (dados: Dados) => {
    setErro("");
    try {
      await authService.reautenticar(dados.senha, dados.codigo);
      reset();
      onConfirmado();
    } catch (e) {
      setErro(mensagemErroApi(e, "Senha ou código incorretos."));
    }
  };

  return (
    <Dialog
      open={aberto}
      onOpenChange={(abrir) => {
        if (!abrir) {
          reset();
          setErro("");
          onCancelar();
        }
      }}
    >
      <DialogContent className="sm:max-w-sm">
        <DialogHeader>
          <DialogTitle>Confirme que é você</DialogTitle>
          <DialogDescription>
            {pedeCodigo ? "Digite sua senha e o código do aplicativo autenticador." : "Digite sua senha para continuar."}
          </DialogDescription>
        </DialogHeader>
        <AlertaErro mensagem={erro} />
        <form id="form-reautenticar" onSubmit={handleSubmit(confirmar)} className="space-y-4" noValidate>
          <CampoFormulario
            id="reautenticar-senha"
            rotulo="Senha"
            type="password"
            autoComplete="current-password"
            autoFocus
            erro={errors.senha?.message}
            {...register("senha")}
          />
          {pedeCodigo && (
            <CampoFormulario
              id="reautenticar-codigo"
              rotulo="Código"
              inputMode="numeric"
              autoComplete="one-time-code"
              placeholder="000000"
              erro={errors.codigo?.message}
              {...register("codigo")}
            />
          )}
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={onCancelar}>
            Cancelar
          </Button>
          <Button type="submit" form="form-reautenticar" disabled={isSubmitting}>
            {isSubmitting ? "Confirmando…" : "Confirmar"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
