import { ReactNode } from "react";
import { HelpCircle, Menu } from "lucide-react";
import { Button } from "./ui/button";

interface AppShellProps {
  children: ReactNode;
  onHelp?: () => void;
  onMenu?: () => void;
  /** When true (e.g. WordPress /apply): no inner app header bar; rely on site chrome */
  embedded?: boolean;
}

export function AppShell({ children, onHelp, onMenu, embedded }: AppShellProps) {
  if (embedded) {
    return (
      <div className="w-full min-h-0 bg-transparent">
        <div className="mx-auto w-full max-w-5xl 2xl:max-w-6xl min-h-0 flex flex-col relative text-[length:var(--wptran-text-body)]">
          {children}
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-svh w-full bg-slate-100">
      <div className="mx-auto max-w-md lg:max-w-4xl min-h-svh bg-white shadow-sm flex flex-col relative">
        <header className="sticky top-0 z-40 bg-white border-b border-slate-200">
          <div className="px-4 lg:px-8 h-14 lg:h-16 flex items-center justify-between">
            <div className="flex items-center gap-2">
              <span className="text-slate-900 tracking-tight text-base lg:text-lg font-medium">ABC Lending</span>
            </div>
            <div className="flex items-center gap-1">
              {onHelp && (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={onHelp}
                  className="text-slate-600"
                >
                  <HelpCircle className="size-4 mr-1" />
                  Help
                </Button>
              )}
              {onMenu && (
                <Button variant="ghost" size="icon" onClick={onMenu}>
                  <Menu className="size-5" />
                </Button>
              )}
            </div>
          </div>
        </header>
        {children}
      </div>
    </div>
  );
}
