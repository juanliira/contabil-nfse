import { api } from "@/lib/api";
import { toApiError } from "@/lib/apiError";
import { limparCnpj } from "@/lib/validations";
import type { AmbienteEmissao, AnexoSimples, Atividade, DadosCnpj, Empresa, EmpresaLista, Endereco, RespostaApi, RespostaListaApi, TextoDescricao } from "@/types";

export interface FiltrosEmpresas {
  busca?: string;
  ativa?: boolean;
  page?: number;
  perPage?: number;
}

export interface DadosEmpresa {
  cnpj: string;
  razaoSocial: string;
  nomeFantasia?: string | null;
  inscricaoMunicipal?: string | null;
  municipioIbge?: string | null;
  municipioNome?: string | null;
  uf?: string | null;
  endereco?: Partial<Endereco> | null;
  anexoSimples?: AnexoSimples | null;
  receitaInicial12m?: string;
  serieDps?: string;
  ambienteEmissao?: AmbienteEmissao;
  emailsPadrao?: string[];
}

export interface DadosAtividade {
  codigoTributacaoNacional: string;
  /** Opcional: a API tira o item do próprio código (catálogo oficial). */
  itemListaServico?: string;
  cnae?: string | null;
  nbs?: string | null;
  descricao: string;
}

export interface DadosTexto {
  titulo: string;
  texto: string;
}

const base = (contaId: string) => `/api/conta/${contaId}/empresas`;

class EmpresaService {
  async listar(contaId: string, filtros: FiltrosEmpresas = {}): Promise<RespostaListaApi<EmpresaLista>> {
    try {
      const { data } = await api.get<RespostaListaApi<EmpresaLista>>(base(contaId), {
        params: { ...filtros, ativa: filtros.ativa === undefined ? undefined : filtros.ativa ? 1 : 0 },
      });
      return data;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar as empresas.");
    }
  }

  async buscar(contaId: string, id: number): Promise<Empresa> {
    try {
      const { data } = await api.get<RespostaApi<Empresa>>(`${base(contaId)}/${id}`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar a empresa.");
    }
  }

  async consultarCnpj(contaId: string, cnpj: string): Promise<DadosCnpj> {
    try {
      const { data } = await api.get<RespostaApi<DadosCnpj>>(`${base(contaId)}/consulta-cnpj/${limparCnpj(cnpj)}`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível consultar o CNPJ.");
    }
  }

  async criar(contaId: string, dados: DadosEmpresa): Promise<Empresa> {
    try {
      const { data } = await api.post<RespostaApi<Empresa>>(base(contaId), dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível cadastrar a empresa.");
    }
  }

  async atualizar(contaId: string, id: number, dados: DadosEmpresa): Promise<Empresa> {
    try {
      const { data } = await api.put<RespostaApi<Empresa>>(`${base(contaId)}/${id}`, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar a empresa.");
    }
  }

  async definirAtiva(contaId: string, id: number, ativa: boolean): Promise<Empresa> {
    try {
      const { data } = await api.patch<RespostaApi<Empresa>>(`${base(contaId)}/${id}/ativa`, { ativa });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível alterar a empresa.");
    }
  }

  async definirClientes(contaId: string, id: number, usuarioIds: number[]): Promise<Empresa> {
    try {
      const { data } = await api.put<RespostaApi<Empresa>>(`${base(contaId)}/${id}/clientes`, { usuarioIds });
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar os clientes da empresa.");
    }
  }

  async listarAtividades(contaId: string, id: number): Promise<Atividade[]> {
    try {
      const { data } = await api.get<RespostaApi<Atividade[]>>(`${base(contaId)}/${id}/atividades`);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar as atividades.");
    }
  }

  async salvarAtividade(contaId: string, id: number, dados: DadosAtividade, atividadeId?: number): Promise<Atividade> {
    try {
      const url = `${base(contaId)}/${id}/atividades${atividadeId ? `/${atividadeId}` : ""}`;
      const { data } = atividadeId ? await api.put<RespostaApi<Atividade>>(url, dados) : await api.post<RespostaApi<Atividade>>(url, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar a atividade.");
    }
  }

  async removerAtividade(contaId: string, id: number, atividadeId: number): Promise<void> {
    try {
      await api.delete(`${base(contaId)}/${id}/atividades/${atividadeId}`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível remover a atividade.");
    }
  }

  async tornarPadrao(contaId: string, id: number, atividadeId: number): Promise<void> {
    try {
      await api.post(`${base(contaId)}/${id}/atividades/${atividadeId}/padrao`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível definir a atividade padrão.");
    }
  }

  async listarTextos(contaId: string, id: number): Promise<{ textos: TextoDescricao[]; variaveis: string[] }> {
    try {
      const { data } = await api.get<RespostaApi<TextoDescricao[]> & { variaveis: string[] }>(`${base(contaId)}/${id}/textos`);
      return { textos: data.payload, variaveis: data.variaveis };
    } catch (erro) {
      throw toApiError(erro, "Não foi possível carregar os textos.");
    }
  }

  async salvarTexto(contaId: string, id: number, dados: DadosTexto, textoId?: number): Promise<TextoDescricao> {
    try {
      const url = `${base(contaId)}/${id}/textos${textoId ? `/${textoId}` : ""}`;
      const { data } = textoId ? await api.put<RespostaApi<TextoDescricao>>(url, dados) : await api.post<RespostaApi<TextoDescricao>>(url, dados);
      return data.payload;
    } catch (erro) {
      throw toApiError(erro, "Não foi possível salvar o texto.");
    }
  }

  async removerTexto(contaId: string, id: number, textoId: number): Promise<void> {
    try {
      await api.delete(`${base(contaId)}/${id}/textos/${textoId}`);
    } catch (erro) {
      throw toApiError(erro, "Não foi possível remover o texto.");
    }
  }
}

export const empresaService = new EmpresaService();
