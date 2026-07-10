import { ShieldCheck } from "lucide-react";

interface StatusHeaderProps {
  status: string;
  subtitle?: string;
}

export function StatusHeader({ status, subtitle }: StatusHeaderProps) {
  return (
    <header className="sticky top-0 z-30 bg-white border-b border-slate-200">
      <div className="px-4 lg:px-8 py-3 lg:py-4 max-w-4xl lg:mx-auto flex items-center gap-3">
        <div className="size-8 lg:size-10 rounded-md bg-primary text-primary-foreground flex items-center justify-center">
          <ShieldCheck className="size-4 lg:size-5" />
        </div>
        <div className="flex flex-col leading-tight">
          <span className="text-[11px] lg:text-xs uppercase tracking-wider text-slate-500">
            Application Status
          </span>
          <span className="text-slate-900 lg:text-lg">{status}</span>
        </div>
      </div>
      {subtitle && (
        <div className="px-4 lg:px-8 pb-2 lg:pb-3 max-w-4xl lg:mx-auto text-sm lg:text-base text-slate-600">{subtitle}</div>
      )}
    </header>
  );
}
