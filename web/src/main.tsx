import { createRoot } from "react-dom/client";
// Fontes hospedadas no próprio site: o Google Fonts receberia o IP de cada visitante (LGPD).
import "@fontsource-variable/schibsted-grotesk";
import "@fontsource-variable/instrument-sans";
import "@fontsource/ibm-plex-mono/400.css";
import "@fontsource/ibm-plex-mono/500.css";
import App from "./App.tsx";
import "./index.css";

createRoot(document.getElementById("root")!).render(<App />);
