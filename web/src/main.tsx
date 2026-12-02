import { createRoot } from "react-dom/client";
// Fontes hospedadas no próprio site: o Google Fonts receberia o IP de cada visitante (LGPD).
import "@fontsource-variable/inter";
import App from "./App.tsx";
import { instalarRecargaAposPublicacao } from "./lib/recargaAposPublicacao";
import "./index.css";

instalarRecargaAposPublicacao();

createRoot(document.getElementById("root")!).render(<App />);
