import type { ReactNode } from "react";

interface PageHeaderProps {
  title: string;
  subtitle?: string;
  /** Rótulo curto acima do título (ex.: "Empresa", o CNPJ): diz o que a página é. */
  eyebrow?: ReactNode;
  actions?: ReactNode;
}

export function PageHeader({ title, subtitle, eyebrow, actions }: PageHeaderProps) {
  return (
    <div className="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between lg:mb-9">
      <div className="min-w-0">
        {eyebrow && <p className="rotulo-secao mb-2">{eyebrow}</p>}
        <h1 className="font-titulo text-[28px] font-bold leading-[1.1] tracking-[-0.03em] text-foreground lg:text-[34px]">{title}</h1>
        {subtitle && <p className="mt-2 max-w-prose text-[15px] text-muted-foreground">{subtitle}</p>}
      </div>
      {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}
