import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Link } from "react-router-dom";
import { Mail } from "lucide-react";

import { AlertaErro, AlertaSucesso, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { Button } from "@/components/ui/button";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { emailSchema } from "@/lib/validations";
import { authService } from "@/services/authService";

const schema = z.object({ email: emailSchema });

export default function RecuperarSenha() {
  const [erro, setErro] = useState("");
  const [sucesso, setSucesso] = useState("");
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<z.infer<typeof schema>>({ resolver: zodResolver(schema) });

  const enviar = async ({ email }: z.infer<typeof schema>) => {
    setErro("");
    try {
      setSucesso(await authService.solicitarRedefinicaoSenha(email));
    } catch (e) {
      setErro(mensagemErroApi(e));
    }
  };

  return (
    <AuthLayout titulo="Esqueci minha senha" subtitulo="Enviaremos um link para você criar uma nova senha.">
      <AlertaErro mensagem={erro} />
      <AlertaSucesso mensagem={sucesso} />
      {!sucesso && (
        <form onSubmit={handleSubmit(enviar)} className="space-y-5" noValidate>
          <CampoFormulario id="email" rotulo="E-mail" type="email" icone={Mail} erro={errors.email?.message} {...register("email")} />
          <Button type="submit" className="h-11 w-full" disabled={isSubmitting}>
            {isSubmitting ? "Enviando…" : "Enviar link"}
          </Button>
        </form>
      )}
      <p className="mt-7 text-center text-[12px]">
        <Link to="/login" className="font-semibold text-primary hover:underline">
          Voltar para o login
        </Link>
      </p>
    </AuthLayout>
  );
}
