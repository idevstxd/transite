import { Check } from "lucide-react";
import { Button } from "./ui/button";
import { cn } from "./ui/utils";

interface StepperProgressProps {
  steps: string[];
  currentIndex: number;
  /** "band" = full-width gray header strip (standalone). "integrated" = same canvas as page (WordPress embed). */
  variant?: "band" | "integrated";
  helpAction?: {
    onClick: () => void;
    label?: string;
  };
}

export function StepperProgress({
  steps,
  currentIndex,
  variant = "band",
  helpAction,
}: StepperProgressProps) {
  const completed = currentIndex;
  const total = steps.length;
  const pct = Math.round((completed / total) * 100);
  const integrated = variant === "integrated";

  return (
    <div
      className={cn(
        "px-4 lg:px-8",
        integrated
          ? "pt-5 pb-6 bg-transparent border-b border-slate-100"
          : "py-3 lg:py-5 bg-slate-50 border-b border-slate-200",
      )}
    >
      <div className="max-w-5xl 2xl:max-w-6xl lg:mx-auto">
        <div className="flex items-center justify-between mb-2 gap-3">
          <span
            className={cn(
              "text-slate-700",
              integrated
                ? "text-[length:var(--wptran-text-lead)]"
                : "text-[length:var(--wptran-text-body)]",
            )}
          >
            Step {Math.min(currentIndex + 1, total)} of {total}:{" "}
            <span className="text-slate-900 font-medium">{steps[currentIndex]}</span>
          </span>
          <div className="flex items-center gap-2 shrink-0">
            <span className="text-slate-500 text-[length:var(--wptran-text-meta)]">
              {completed}/{total} complete
            </span>
            {helpAction && (
              <Button
                type="button"
                variant="default"
                size="sm"
                onClick={helpAction.onClick}
              >
                {helpAction.label ?? "Help"}
              </Button>
            )}
          </div>
        </div>
        <div
          className={cn(
            "mb-1 w-full bg-slate-200 rounded-full overflow-hidden",
            integrated ? "h-3" : "h-2.5",
          )}
        >
          <div
            className="h-full bg-primary transition-all duration-300"
            style={{ width: `${pct}%` }}
            role="progressbar"
            aria-valuenow={pct}
          />
        </div>
        <ol className="mt-5 flex items-center gap-1 overflow-x-auto pb-1">
          {steps.map((s, i) => {
            const done = i < currentIndex;
            const active = i === currentIndex;
            return (
              <li
                key={s}
                className={cn(
                  "flex items-center gap-1 rounded-full whitespace-nowrap px-3 py-1.5 text-[length:var(--wptran-text-body)]",
                  done
                    ? "bg-primary/10 text-primary"
                    : active
                      ? "bg-slate-900 text-white"
                      : "text-slate-500",
                )}
              >
                {done ? <Check className="size-3.5" /> : <span>{i + 1}.</span>}
                {s}
              </li>
            );
          })}
        </ol>
      </div>
    </div>
  );
}
