import { Check } from "lucide-react";
import { ReactNode, KeyboardEvent } from "react";

interface TappableRowProps {
  selected: boolean;
  onToggle: () => void;
  title: string;
  description?: ReactNode;
  variant?: "checkbox" | "radio";
  trailing?: ReactNode;
}

export function TappableRow({
  selected,
  onToggle,
  title,
  description,
  variant = "checkbox",
  trailing,
}: TappableRowProps) {
  const handleKey = (e: KeyboardEvent<HTMLDivElement>) => {
    if (e.key === " " || e.key === "Enter") {
      e.preventDefault();
      onToggle();
    }
  };

  return (
    <div
      role={variant === "radio" ? "radio" : "checkbox"}
      tabIndex={0}
      aria-checked={selected}
      onClick={onToggle}
      onKeyDown={handleKey}
      className={`w-full text-left rounded-xl border p-3 lg:p-4 min-h-[64px] lg:min-h-[72px] flex items-start gap-2 transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary/40 ${
        selected
          ? "border-primary bg-primary/10"
          : "border-slate-200 bg-white hover:border-slate-300 active:bg-slate-50"
      }`}
    >
      <span
        className={`mt-0.5 size-5 shrink-0 ${
          variant === "radio" ? "rounded-full" : "rounded-md"
        } border-2 flex items-center justify-center ${
          selected
            ? "border-primary bg-primary text-primary-foreground"
            : "border-slate-300 bg-white"
        }`}
        aria-hidden
      >
        {selected &&
          (variant === "radio" ? (
            <span className="size-2 rounded-full bg-white" />
          ) : (
            <Check className="size-3.5" />
          ))}
      </span>
      <span className="flex-1 min-w-0">
        <span className="block text-[length:var(--wptran-text-body)] font-medium leading-snug text-slate-900">
          {title}
        </span>
        {description && (
          <span
            className="block text-[length:var(--wptran-text-meta)] leading-normal text-slate-600 mt-1.5"
            onClick={(e) => e.stopPropagation()}
          >
            {description}
          </span>
        )}
      </span>
      {trailing}
    </div>
  );
}
