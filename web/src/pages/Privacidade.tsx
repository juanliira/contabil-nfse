import { DocumentoLegal } from "@/components/legal/DocumentoLegal";
import texto from "@/legal/politica-privacidade.md?raw";

export default function Privacidade() {
  return <DocumentoLegal titulo="Política de Privacidade" texto={texto} outro={{ rotulo: "Termos de Uso", href: "/termos" }} />;
}
