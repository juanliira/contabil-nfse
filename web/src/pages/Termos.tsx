import { DocumentoLegal } from "@/components/legal/DocumentoLegal";
import texto from "@/legal/termos-de-uso.md?raw";

export default function Termos() {
  return <DocumentoLegal titulo="Termos de Uso" texto={texto} outro={{ rotulo: "Política de Privacidade", href: "/privacidade" }} />;
}
