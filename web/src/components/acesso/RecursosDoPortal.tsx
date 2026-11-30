import { useState } from "react";
import { ArrowDownToLine, ChartNoAxesColumnIncreasing, Check, ChevronLeft, ChevronRight, FileText, ReceiptText } from "lucide-react";

import { Logo } from "@/components/marca/Logo";
import { cn } from "@/lib/utils";

const recursos = [
  {
    nome: "Notas fiscais", icone: FileText, titulo: "Emita suas notas fiscais.",
    descricao: "Informe o tomador, o valor e o serviço. Acompanhe a autorização e baixe o PDF e o XML pelo portal.",
    previa: <Nota />,
  },
  {
    nome: "Impostos", icone: ReceiptText, titulo: "Acompanhe seus impostos.",
    descricao: "Veja o que está a vencer, baixe as guias e sinalize os pagamentos para o escritório.",
    previa: <Impostos />,
  },
  {
    nome: "Painel da empresa", icone: ChartNoAxesColumnIncreasing, titulo: "Veja como sua empresa vai.",
    descricao: "Consulte o faturamento, as notas autorizadas e os próximos vencimentos em um só painel.",
    previa: <Empresa />,
  },
];

function Nota() {
  return (
    <div className="space-y-4">
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-xs text-slate-400">Nota de serviço</p>
          <p className="mt-1 font-medium">Desenvolvimento de software</p>
        </div>
        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-400/10 px-2.5 py-1 text-[11px] font-medium text-emerald-300">
          <Check className="h-3 w-3" /> Autorizada
        </span>
      </div>
      <div className="flex items-end justify-between gap-3 rounded-xl border border-white/10 bg-white/[0.035] p-4">
        <div>
          <p className="text-xs text-slate-400">Valor do serviço</p>
          <p className="num mt-1 text-2xl font-semibold tracking-tight">R$ 5.000,00</p>
        </div>
        <span className="flex items-center gap-1.5 rounded-md border border-white/15 px-2.5 py-1.5 text-xs text-slate-200"><ArrowDownToLine className="h-3 w-3" /> PDF</span>
      </div>
    </div>
  );
}

function Impostos() {
  return (
    <div className="divide-y divide-white/10 rounded-xl border border-white/10 bg-white/[0.035] px-3.5">
      <div className="flex items-center justify-between gap-3 py-3.5">
        <div><p className="text-sm font-medium">DAS · Novembro</p><p className="mt-1 text-xs text-slate-400">Vence em 20/12</p></div>
        <p className="num text-sm text-amber-200">R$ 320,00</p>
      </div>
      <div className="flex items-center justify-between gap-3 py-3.5">
        <div><p className="text-sm font-medium">DAS · Outubro</p><p className="mt-1 text-xs text-slate-400">Competência anterior</p></div>
        <span className="inline-flex items-center gap-1 text-xs text-emerald-300"><Check className="h-3.5 w-3.5" /> Paga</span>
      </div>
    </div>
  );
}

function Empresa() {
  return (
    <div className="flex items-end gap-5 rounded-xl border border-white/10 bg-white/[0.035] p-4">
      <div className="shrink-0 self-start">
        <p className="text-xs text-slate-400">Faturamento do mês</p>
        <p className="num mt-2 text-2xl font-semibold tracking-tight">R$ 23 mil</p>
      </div>
      <div className="flex h-[82px] flex-1 items-end gap-1.5 xl:gap-2">
        {[36, 48, 43, 66, 60, 94].map((altura, index) => (
          <div key={altura} className={cn("flex-1 rounded-t-md", index === 5 ? "bg-blue-400" : "bg-blue-300/25")} style={{ height: altura + "%" }} />
        ))}
      </div>
    </div>
  );
}

export function RecursosDoPortal() {
  const [indice, setIndice] = useState(0);
  const recurso = recursos[indice];
  const Icone = recurso.icone;
  const alternar = (passo: number) => setIndice((atual) => (atual + passo + recursos.length) % recursos.length);
  const seta = "flex h-9 w-9 items-center justify-center rounded-full border border-white/20 text-slate-100 transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300";

  return (
    <aside className="m-3 hidden min-h-[570px] w-[51%] flex-col overflow-hidden rounded-[28px] border border-white/10 bg-[#0b1425] bg-[radial-gradient(ellipse_at_56%_36%,#213968_0%,#101e37_41%,#0b1425_77%)] text-slate-100 lg:flex xl:m-4">
      <div className="relative flex h-full flex-1 flex-col justify-between gap-9 p-8 xl:p-11">
        <Logo claro />

        <div aria-hidden="true" className="relative mx-auto flex w-full max-w-[424px] items-center py-4">
          <div className="pointer-events-none absolute -inset-x-7 -inset-y-3 rounded-[42px] border border-blue-200/10 bg-[radial-gradient(circle,#93c5fd26_1px,transparent_1px)] bg-[size:18px_18px] [mask-image:radial-gradient(ellipse,#000_38%,transparent_82%)]" />
          <div className="relative w-full overflow-hidden rounded-[22px] border border-blue-200/25 bg-[#111e34] shadow-[0_24px_60px_-22px_#050916]">
            <div className="h-1 bg-gradient-to-r from-blue-400 via-indigo-300 to-cyan-300" />
            <div className="p-5 xl:p-6">
              <div className="mb-5 flex items-center gap-2.5 text-sm font-semibold">
                <span className="grid h-8 w-8 place-items-center rounded-lg bg-blue-400/15 text-blue-200"><Icone className="h-4 w-4" /></span>
                {recurso.nome}
              </div>
              <div className="min-h-[130px]">{recurso.previa}</div>
            </div>
          </div>
        </div>

        <section aria-label="Recursos do portal" className="mx-auto w-full max-w-[424px]">
          <div aria-live="polite" aria-atomic="true">
            <h2 className="text-[30px] font-semibold leading-[1.08] tracking-[-0.045em] xl:text-[38px]">{recurso.titulo}</h2>
            <p className="mt-3 min-h-12 text-sm leading-6 text-slate-300">{recurso.descricao}</p>
          </div>
          <div className="mt-4 flex items-center justify-between border-t border-white/15 pt-4">
            <div className="flex items-center" role="group" aria-label="Escolher recurso">
              {recursos.map(({ nome }, posicao) => (
                <button
                  key={nome}
                  type="button"
                  aria-label={nome}
                  aria-current={posicao === indice || undefined}
                  onClick={() => setIndice(posicao)}
                  className="grid h-9 min-w-9 place-items-center rounded-full px-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
                >
                  <span className={cn("h-1.5 rounded-full", posicao === indice ? "w-6 bg-blue-300" : "w-2 bg-slate-400 hover:bg-slate-200")} />
                </button>
              ))}
            </div>
            <div className="flex gap-2">
              <button type="button" className={seta} onClick={() => alternar(-1)} aria-label="Recurso anterior"><ChevronLeft className="h-4 w-4" /></button>
              <button type="button" className={seta} onClick={() => alternar(1)} aria-label="Próximo recurso"><ChevronRight className="h-4 w-4" /></button>
            </div>
          </div>
        </section>
      </div>
    </aside>
  );
}
