import { ReactNode } from "react";
import { Button } from "./ui/button";

interface StickyCTAProps {
  label: string;
  onClick: () => void;
  disabled?: boolean;
  disabledHint?: string;
  helper?: ReactNode;
}

export function StickyCTA({
  label,
  onClick,
  disabled,
  disabledHint,
  helper,
}: StickyCTAProps) {
  return (
    <div className="sticky bottom-0 z-30 bg-white border-t border-slate-200 px-4 lg:px-8 pt-3 lg:pt-4 pb-[max(env(safe-area-inset-bottom),12px)]">
      <div className="max-w-5xl 2xl:max-w-6xl lg:mx-auto">
        {disabled && disabledHint && (
          <p className="text-[length:var(--wptran-text-body)] text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-3 py-2.5 mb-2">
            {disabledHint}
          </p>
        )}
        <Button
          size="lg"
          onClick={onClick}
          disabled={disabled}
          className="w-full h-14 lg:h-16 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground disabled:bg-slate-200 disabled:text-slate-500"
        >
          {label}
        </Button>
        {helper && (
          <div className="mt-2 text-center text-[length:var(--wptran-text-meta)] text-slate-500">
            {helper}
          </div>
        )}
      </div>
    </div>
  );
}
