import { AbaDocumentos } from "@/components/documentos/AbaDocumentos";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { useAuth } from "@/contexts/AuthContext";
import { useEmpresaAtual } from "@/contexts/EmpresaAtualContext";

/** T16: recibos de pró-labore da empresa em foco, por competência. */
export default function ProLabore() {
  const { conta } = useAuth();
  const { empresaAtual } = useEmpresaAtual();

  return (
    <MainLayout>
      <PageHeader eyebrow={empresaAtual?.nomeExibicao} title="Pró-labore" subtitle="Os recibos de pró-labore que o escritório enviou, mês a mês." />
      {empresaAtual && conta && <AbaDocumentos contaId={conta.externalId} empresaId={empresaAtual.id} categoria="pro_labore" />}
    </MainLayout>
  );
}
