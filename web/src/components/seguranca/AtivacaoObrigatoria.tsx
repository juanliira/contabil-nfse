import { ShieldCheck } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";

const PASSOS = [
  {
    titulo: "Instale um aplicativo autenticador no celular",
    detalhe: "Google Authenticator, Microsoft Authenticator, 1Password ou Authy. Se já tiver um, pule este passo.",
  },
  {
    titulo: "Leia o QR code que vai aparecer",
    detalhe: "O aplicativo passa a mostrar um código de 6 dígitos que muda a cada 30 segundos.",
  },
  {
    titulo: "Digite o código e guarde os códigos de recuperação",
    detalhe: "Eles servem para entrar se você trocar ou perder o celular.",
  },
];

interface AtivacaoObrigatoriaProps {
  onComecar: () => void;
  ocupado: boolean;
}

/**
 * Primeiro acesso de quem é do escritório (D8): em vez de um aviso de bloqueio, um
 * passo guiado. A regra continua na API; aqui só explicamos o porquê e o caminho.
 */
export function AtivacaoObrigatoria({ onComecar, ocupado }: AtivacaoObrigatoriaProps) {
  return (
    <Card className="hachura-suave max-w-2xl">
      <CardContent className="space-y-6 p-6 sm:p-8">
        <div className="flex items-start gap-4">
          <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-destaque/15 text-destaque-texto">
            <ShieldCheck className="h-6 w-6" aria-hidden="true" />
          </span>
          <div className="space-y-1.5">
            <h2 className="text-[19px] font-semibold tracking-tight">Falta um passo para usar o sistema</h2>
            <p className="text-[14px] text-muted-foreground">
              Quem é do escritório emite notas e acessa o certificado digital dos clientes. Por isso, além da senha, o login pede um
              código do seu celular. Você configura uma vez só, em cerca de 1 minuto.
            </p>
          </div>
        </div>

        <ol className="space-y-4" aria-label="Como ativar">
          {PASSOS.map((passo, indice) => (
            <li key={passo.titulo} className="flex gap-3">
              <span
                className="num flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-[13px] font-semibold"
                aria-hidden="true"
              >
                {indice + 1}
              </span>
              <div>
                <p className="text-[14px] font-medium">{passo.titulo}</p>
                <p className="text-[13px] text-muted-foreground">{passo.detalhe}</p>
              </div>
            </li>
          ))}
        </ol>

        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
          <Button size="lg" onClick={onComecar} disabled={ocupado}>
            Começar agora
          </Button>
          <p className="text-[13px] text-muted-foreground">Depois, o login pede a senha e o código do aplicativo.</p>
        </div>
      </CardContent>
    </Card>
  );
}
