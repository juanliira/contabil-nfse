import { useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Link, Navigate, useNavigate } from "react-router-dom";
import { Building2, FileDigit, Lock, Mail, Phone, User } from "lucide-react";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { AceiteTermos } from "@/components/legal/AceiteTermos";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { cnpjOpcionalSchema, emailSchema, formatarCnpj, formatarTelefone, senhaSchema, telefoneOpcionalSchema } from "@/lib/validations";

const schema = z
  .object({
    nomeConta: z.string().trim().min(2, "Informe o nome do escritório."),
    cnpj: cnpjOpcionalSchema,
    nome: z.string().trim().min(2, "Informe seu nome."),
    email: emailSchema,
    telefone: telefoneOpcionalSchema,
    senha: senhaSchema,
    confirmacao: z.string(),
    aceiteTermos: z.boolean().refine((v) => v, "Para criar a conta, aceite os Termos de Uso e a Política de Privacidade."),
  })
  .refine((d) => d.senha === d.confirmacao, { path: ["confirmacao"], message: "As senhas não conferem." });

type Dados = z.infer<typeof schema>;

/**
 * Cadastro público do escritório de contabilidade. Clientes do escritório não
 * se cadastram aqui: entram por convite.
 */
export default function Cadastro() {
  const { cadastrar, isAuthenticated, isLoading } = useAuth();
  const navigate = useNavigate();
  const [erro, setErro] = useState("");

  const {
    register,
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Dados>({
    resolver: zodResolver(schema),
    mode: "onBlur",
    defaultValues: { aceiteTermos: false },
  });

  if (!isLoading && isAuthenticated) {
    return <Navigate to="/" replace />;
  }

  const enviar = async (dados: Dados) => {
    setErro("");
    try {
      await cadastrar({
        nomeConta: dados.nomeConta,
        cnpj: dados.cnpj || undefined,
        nome: dados.nome,
        email: dados.email,
        telefone: dados.telefone || undefined,
        senha: dados.senha,
        senha_confirmation: dados.confirmacao,
        aceiteTermos: true,
      });
      navigate("/verificar-email", { replace: true });
    } catch (e) {
      setErro(mensagemErroApi(e, "Não foi possível criar a conta."));
    }
  };

  return (
    <AuthLayout titulo="Criar conta do escritório" subtitulo="Cadastre seu escritório e convide seus clientes para emitir notas pelo portal.">
      <AlertaErro mensagem={erro} />
      <form onSubmit={handleSubmit(enviar)} className="space-y-5" noValidate>
        <CampoFormulario
          id="nomeConta"
          rotulo="Nome do escritório"
          icone={Building2}
          placeholder="Silva Contabilidade"
          erro={errors.nomeConta?.message}
          {...register("nomeConta")}
        />
        <Controller
          control={control}
          name="cnpj"
          render={({ field }) => (
            <CampoFormulario
              id="cnpj"
              rotulo="CNPJ do escritório (opcional)"
              icone={FileDigit}
              inputMode="text"
                    autoCapitalize="characters"
              placeholder="00.000.000/0000-00"
              erro={errors.cnpj?.message}
              value={field.value ?? ""}
              onChange={(e) => field.onChange(formatarCnpj(e.target.value))}
              onBlur={field.onBlur}
            />
          )}
        />
        <CampoFormulario id="nome" rotulo="Seu nome" icone={User} autoComplete="name" erro={errors.nome?.message} {...register("nome")} />
        <CampoFormulario
          id="email"
          rotulo="E-mail"
          type="email"
          icone={Mail}
          autoComplete="email"
          erro={errors.email?.message}
          {...register("email")}
        />
        <Controller
          control={control}
          name="telefone"
          render={({ field }) => (
            <CampoFormulario
              id="telefone"
              rotulo="Telefone (opcional)"
              icone={Phone}
              inputMode="tel"
              placeholder="(11) 99999-9999"
              erro={errors.telefone?.message}
              value={field.value ?? ""}
              onChange={(e) => field.onChange(formatarTelefone(e.target.value))}
              onBlur={field.onBlur}
            />
          )}
        />
        <CampoFormulario
          id="senha"
          rotulo="Senha"
          type="password"
          icone={Lock}
          autoComplete="new-password"
          erro={errors.senha?.message}
          {...register("senha")}
        />
        <CampoFormulario
          id="confirmacao"
          rotulo="Confirmar senha"
          type="password"
          icone={Lock}
          autoComplete="new-password"
          erro={errors.confirmacao?.message}
          {...register("confirmacao")}
        />
        <AceiteTermos erro={errors.aceiteTermos?.message} {...register("aceiteTermos")} />
        <Button type="submit" className="h-11 w-full text-[14px] font-semibold" disabled={isSubmitting}>
          {isSubmitting ? "Criando conta…" : "Criar conta"}
        </Button>
      </form>
      <p className="mt-7 text-center text-[12px] text-muted-foreground">
        Já tem conta?{" "}
        <Link to="/login" className="font-semibold text-primary hover:underline">
          Entrar
        </Link>
      </p>
    </AuthLayout>
  );
}
