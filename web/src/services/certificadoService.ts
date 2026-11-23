import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import type { Certificado, RespostaApi } from "@/types";

const base = (contaId: string, empresaId: number) => `/api/conta/${contaId}/empresas/${empresaId}/certificado`;

/**
 * Certificado A1. `revelarSenha` e `baixar` exigem reautenticação: chame dentro de
 * `useReautenticacao().executar(...)`. Nada daqui vai para o cache do TanStack Query.
 */
class CertificadoService {
  async enviar(contaId: string, empresaId: number, arquivo: File, senha: string): Promise<Certificado> {
    try {
      const corpo = new FormData();
      corpo.append("arquivo", arquivo);
      corpo.append("senha", senha);
      const { data } = await api.post<RespostaApi<Certificado>>(base(contaId, empresaId), corpo, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível enviar o certificado.");
    }
  }

  async revelarSenha(contaId: string, empresaId: number): Promise<string> {
    try {
      const { data } = await api.post<RespostaApi<{ senha: string }>>(`${base(contaId, empresaId)}/revelar-senha`);
      return data.payload.senha;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível mostrar a senha.");
    }
  }

  async baixar(contaId: string, empresaId: number): Promise<Blob> {
    try {
      const { data } = await api.get<Blob>(`${base(contaId, empresaId)}/arquivo`, { responseType: "blob" });
      return data;
    } catch (erro) {
      // Em erro com responseType blob, o corpo JSON chega como Blob: converte para a mensagem da API.
      const resposta = (erro as { response?: { data?: unknown } }).response;
      if (resposta?.data instanceof Blob) {
        try {
          resposta.data = JSON.parse(await resposta.data.text());
        } catch {
          // Corpo não era JSON: segue com a mensagem padrão.
        }
      }
      throw toApiError(erro, "Não foi possível baixar o certificado.");
    }
  }
}

export const certificadoService = new CertificadoService();
