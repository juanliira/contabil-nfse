import { useEffect, useId, useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery } from "@tanstack/react-query";
import { z } from "zod";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { Lock, User } from "lucide-react";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { AceiteTermos } from "@/components/legal/AceiteTermos";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { senhaSchema } from "@/lib/validations";
import { authService } from "@/services/authService";

const schema = z
  .object({ nome: z.string().trim().min(2, "Informe seu nome."), senha: senhaSchema,
    confirmacao: z.string(),
    aceiteTermos: z.boolean().refine((v) => v, "Para entrar na conta, aceite os Termos de Uso e a Política de Privacidade."),
  })
  .refine((d) => d.senha === d.confirmacao, { path: ["confirmacao"], message: "As senhas não conferem." });

type Dados = z.infer<typeof schema>;

export default function AceitarConvite() {
  const [params] = useSearchParams();
  const [token] = useState(() => new URLSearchParams(window.location.hash.slice(1)).get("token") ?? params.get("token") ?? "");
  const chaveConvite = useId();

  useEffect(() => {
    if (token) window.history.replaceState(window.history.state, "", window.location.pathname);
  }, [token]);
  const { entrarComUsuario } = useAuth();
  const navigate = useNavigate();
  const [erro, setErro] = useState("");

  const convite = useQuery({
    queryKey: ["convite", chaveConvite],
    gcTime: 0,
    refetchOnWindowFocus: false,
    queryFn: () => authService.validarConvite(token),
    enabled: token !== "",
    retry: false,
  });

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Dados>({
    resolver: zodResolver(schema),
    values: convite.data ? { nome: convite.data.nome, senha: "", confirmacao: "", aceiteTermos: false } : undefined,
  });

  const enviar = async (dados: Dados) => {
    setErro("");
    try {
      const usuario = await authService.aceitarConvite(token, dados.senha, dados.confirmacao, dados.nome);
      entrarComUsuario(usuario);
      navigate("/", { replace: true });
    } catch (e) {
      setErro(mensagemErroApi(e));
    }
  };

  if (!token || convite.isError) {
    return (
      <AuthLayout titulo="Convite inválido" subtitulo="O link expirou ou já foi usado. Peça um novo convite ao administrador.">
        {convite.isError && <AlertaErro mensagem={mensagemErroApi(convite.error)} />}
        <Button asChild variant="outline" className="h-11 w-full">
          <Link to="/login">Ir para o login</Link>
        </Button>
      </AuthLayout>
    );
  }

  if (convite.isLoading || !convite.data) {
    return (
      <AuthLayout titulo="Abrindo convite">
        <Loading />
      </AuthLayout>
    );
  }

  if (!convite.data.pendente) {
    return (
      <AuthLayout titulo="Convite já aceito" subtitulo="Você já faz parte desta conta. Entre com seu e-mail e senha.">
        <Button asChild className="h-11 w-full">
          <Link to="/login">Entrar</Link>
        </Button>
      </AuthLayout>
    );
  }

  return (
    <AuthLayout titulo={`Bem-vindo à ${convite.data.conta.nome}`} subtitulo={`Crie sua senha para entrar como ${convite.data.email}.`}>
      <AlertaErro mensagem={erro} />
      <form onSubmit={handleSubmit(enviar)} className="space-y-5" noValidate>
        <CampoFormulario id="nome" rotulo="Seu nome" icone={User} erro={errors.nome?.message} {...register("nome")} />
        <CampoFormulario id="senha" rotulo="Senha" type="password" icone={Lock} autoComplete="new-password" erro={errors.senha?.message} {...register("senha")} />
        <CampoFormulario id="confirmacao" rotulo="Confirmar senha" type="password" icone={Lock} autoComplete="new-password" erro={errors.confirmacao?.message} {...register("confirmacao")} />
        <AceiteTermos erro={errors.aceiteTermos?.message} {...register("aceiteTermos")} />
        <Button type="submit" className="h-11 w-full" disabled={isSubmitting}>
          {isSubmitting ? "Entrando…" : "Aceitar convite"}
        </Button>
      </form>
    </AuthLayout>
  );
}
