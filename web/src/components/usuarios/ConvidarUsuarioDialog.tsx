import { useEffect } from "react";
import { useForm, Controller } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { z } from "zod";

import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { DESCRICOES_PAPEL } from "@/constants/papeis";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { queryKeys } from "@/lib/queryKeys";
import { emailSchema, formatarTelefone, telefoneOpcionalSchema } from "@/lib/validations";
import { usuarioService } from "@/services/usuarioService";

const schema = z.object({
  nome: z.string().trim().min(2, "Informe o nome."),
  email: emailSchema,
  telefone: telefoneOpcionalSchema,
});

type Dados = z.infer<typeof schema>;

interface Props {
  contaId: string;
  /** Quem entra: alguém da equipe do escritório ou o sócio de um cliente. */
  papel: "equipe" | "cliente";
  aberto: boolean;
  onAbertoChange: (aberto: boolean) => void;
}

const TEXTOS = {
  equipe: { titulo: "Convidar para a equipe do escritório", botao: "Convidar para a equipe" },
  cliente: { titulo: "Convidar cliente", botao: "Convidar cliente" },
} as const;

export function ConvidarUsuarioDialog({ contaId, papel, aberto, onAbertoChange }: Props) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const form = useForm<Dados>({ resolver: zodResolver(schema) });
  const { errors } = form.formState;

  useEffect(() => {
    if (aberto) form.reset({ nome: "", email: "", telefone: "" });
  }, [aberto, form]);

  const convidar = useMutation({
    mutationFn: (dados: Dados) => usuarioService.convidar(contaId, { ...dados, papel, telefone: dados.telefone || undefined }),
    onSuccess: async (usuario) => {
      await queryClient.invalidateQueries({ queryKey: queryKeys.usuarios.todos(contaId) });
      toast({ title: "Convite enviado", description: `${usuario.nome} vai receber o link por e-mail.` });
      onAbertoChange(false);
    },
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao convidar" }),
  });

  return (
    <Dialog open={aberto} onOpenChange={onAbertoChange}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{TEXTOS[papel].titulo}</DialogTitle>
          <DialogDescription>
            {DESCRICOES_PAPEL[papel]} A pessoa recebe um link por e-mail para criar a senha.
          </DialogDescription>
        </DialogHeader>
        <form id="form-convite" onSubmit={form.handleSubmit((d) => convidar.mutate(d))} className="space-y-4" noValidate>
          <div className="space-y-1.5">
            <Label htmlFor="convite-nome">Nome</Label>
            <Input id="convite-nome" aria-invalid={!!errors.nome} {...form.register("nome")} />
            {errors.nome && <p className="text-xs text-destructive">{errors.nome.message}</p>}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="convite-email">E-mail</Label>
            <Input id="convite-email" type="email" aria-invalid={!!errors.email} {...form.register("email")} />
            {errors.email && <p className="text-xs text-destructive">{errors.email.message}</p>}
          </div>
          <Controller
            control={form.control}
            name="telefone"
            render={({ field }) => (
              <div className="space-y-1.5">
                <Label htmlFor="convite-telefone">WhatsApp (opcional)</Label>
                <Input
                  id="convite-telefone"
                  inputMode="tel"
                  placeholder="(11) 99999-9999"
                  value={field.value ?? ""}
                  onChange={(e) => field.onChange(formatarTelefone(e.target.value))}
                  onBlur={field.onBlur}
                />
                {errors.telefone && <p className="text-xs text-destructive">{errors.telefone.message}</p>}
              </div>
            )}
          />
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onAbertoChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="form-convite" disabled={convidar.isPending}>
            {convidar.isPending ? "Enviando…" : "Enviar convite"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
