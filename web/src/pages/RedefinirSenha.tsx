import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Link, useSearchParams } from "react-router-dom";
import { Lock } from "lucide-react";

import { AlertaErro, AlertaSucesso, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { Button } from "@/components/ui/button";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { senhaSchema } from "@/lib/validations";
import { authService } from "@/services/authService";

const schema = z
  .object({ senha: senhaSchema, confirmacao: z.string() })
  .refine((d) => d.senha === d.confirmacao, { path: ["confirmacao"], message: "As senhas não conferem." });

export default function RedefinirSenha() {
  const [params] = useSearchParams();
  const token = params.get("token") ?? "";
  const [erro, setErro] = useState(token ? "" : "Link inválido. Peça um novo link de redefinição.");
  const [concluido, setConcluido] = useState(false);
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<z.infer<typeof schema>>({ resolver: zodResolver(schema) });

  const enviar = async (dados: z.infer<typeof schema>) => {
    setErro("");
    try {
      await authService.redefinirSenha(token, dados.senha, dados.confirmacao);
      setConcluido(true);
    } catch (e) {
      setErro(mensagemErroApi(e));
    }
  };

  return (
    <AuthLayout titulo="Criar nova senha">
      <AlertaErro mensagem={erro} />
      {concluido ? (
        <>
          <AlertaSucesso mensagem="Senha alterada. Entre com a nova senha." />
          <Button asChild className="h-11 w-full">
            <Link to="/login">Entrar</Link>
          </Button>
        </>
      ) : (
        token && (
          <form onSubmit={handleSubmit(enviar)} className="space-y-5" noValidate>
            <CampoFormulario id="senha" rotulo="Nova senha" type="password" icone={Lock} autoComplete="new-password" erro={errors.senha?.message} {...register("senha")} />
            <CampoFormulario id="confirmacao" rotulo="Confirmar senha" type="password" icone={Lock} autoComplete="new-password" erro={errors.confirmacao?.message} {...register("confirmacao")} />
            <Button type="submit" className="h-11 w-full" disabled={isSubmitting}>
              {isSubmitting ? "Salvando…" : "Salvar nova senha"}
            </Button>
          </form>
        )
      )}
      {!concluido && (
        <p className="mt-7 text-center text-[12px]">
          <Link to="/recuperar-senha" className="font-semibold text-primary hover:underline">
            Pedir um novo link
          </Link>
        </p>
      )}
    </AuthLayout>
  );
}
