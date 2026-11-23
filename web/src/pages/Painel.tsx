import { Link } from "react-router-dom";
import { Building2, FileText, Receipt, Settings, ShieldCheck, UserPlus } from "lucide-react";

import { MainLayout } from "@/components/layout/MainLayout";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { rotuloPapel } from "@/constants/papeis";
import { useAuth } from "@/contexts/AuthContext";
import { usePermissao } from "@/hooks/usePermissao";
import { primeiroNome, saudacao } from "@/lib/formatos";

/**
 * Painel provisório da Etapa 1. Os números (notas do mês, guias, certificado)
 * chegam nas Etapas 4 e 6 (ESPECIFICACAO M8).
 */
export default function Painel() {
  const { usuario, conta } = useAuth();
  const { can, papel } = usePermissao();
  const doEscritorio = usuario?.tipo === "escritorio";

  return (
    <MainLayout>
      <div className="mb-8">
        <h1 className="text-[26px] font-semibold tracking-tight">
          {saudacao()}, {primeiroNome(usuario?.nome ?? "")}
        </h1>
        <p className="mt-1 text-[15px] text-muted-foreground">
          {conta?.nome} · {rotuloPapel(papel)}
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        {can("empresas.ver") && (
          <AtalhoCard
            icone={Building2}
            titulo={doEscritorio ? "Empresas" : "Minha empresa"}
            texto={
              doEscritorio
                ? "Cadastre as empresas pelo CNPJ, configure as atividades e acompanhe o que falta para cada uma emitir."
                : "Confira os dados da sua empresa, o certificado digital e salve os textos que você usa nas notas."
            }
            href="/empresas"
            acao="Abrir"
          />
        )}
        {doEscritorio && can("clientes.gerenciar") && (
          <AtalhoCard
            icone={UserPlus}
            titulo="Convide seus clientes"
            texto="Cada cliente recebe um link por e-mail para criar a senha e acessar o portal."
            href="/usuarios?tipo=cliente"
            acao="Ir para Usuários"
          />
        )}
        {doEscritorio && can("conta.gerenciar") && (
          <AtalhoCard
            icone={Settings}
            titulo="Dados do escritório"
            texto="Nome, CNPJ, contato e o logo que aparece no portal dos seus clientes."
            href="/conta"
            acao="Revisar dados"
          />
        )}
        <AtalhoCard
          icone={ShieldCheck}
          titulo="Segurança da conta"
          texto={
            usuario?.duasEtapas.ativa
              ? "A verificação em duas etapas está ativa."
              : "Ative a verificação em duas etapas para proteger o acesso às notas da sua empresa."
          }
          href="/seguranca"
          acao="Abrir"
        />
        <Card className="border-dashed">
          <CardHeader>
            <CardTitle className="flex items-center gap-2 text-[16px]">
              <FileText className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
              Em breve
            </CardTitle>
            <CardDescription>
              A emissão de NFS-e, as guias de imposto e os documentos chegam nas próximas etapas.
            </CardDescription>
          </CardHeader>
          <CardContent className="flex gap-2 text-muted-foreground">
            <Receipt className="h-4 w-4" aria-hidden="true" />
            <span className="text-[13px]">Notas fiscais · Guias · Documentos</span>
          </CardContent>
        </Card>
      </div>
    </MainLayout>
  );
}

interface AtalhoCardProps {
  icone: typeof UserPlus;
  titulo: string;
  texto: string;
  href: string;
  acao: string;
}

function AtalhoCard({ icone: Icone, titulo, texto, href, acao }: AtalhoCardProps) {
  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-[16px]">
          <Icone className="h-5 w-5 text-primary" aria-hidden="true" />
          {titulo}
        </CardTitle>
        <CardDescription>{texto}</CardDescription>
      </CardHeader>
      <CardContent>
        <Link to={href} className="text-[14px] font-semibold text-primary hover:underline">
          {acao}
        </Link>
      </CardContent>
    </Card>
  );
}
