import { createRoot } from "react-dom/client";
// Fonte hospedada no próprio site: o Google Fonts receberia o IP de cada visitante (LGPD).
import "@fontsource-variable/inter";
import App from "./App.tsx";
import "./index.css";

createRoot(document.getElementById("root")!).render(<App />);
