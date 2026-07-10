import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
} from "./ui/sheet";
import { DashboardState } from "./screens/Dashboard";

type Route =
  | "landing"
  | "signin"
  | "application"
  | "approval"
  | "dashboard"
  | "esign"
  | "success"
  | "contact";

interface NavigationMenuProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  currentRoute: Route;
  onNavigate: (route: Route) => void;
  onDashStateChange: (state: DashboardState) => void;
}

export function NavigationMenu({
  open,
  onOpenChange,
  currentRoute,
  onNavigate,
  onDashStateChange,
}: NavigationMenuProps) {
  const items: { r: Route; label: string }[] = [
    { r: "landing", label: "Landing" },
    { r: "application", label: "Apply" },
    { r: "approval", label: "Approval" },
    { r: "esign", label: "eSign" },
    { r: "success", label: "Verify" },
    { r: "dashboard", label: "Dash" },
    { r: "signin", label: "Sign in" },
    { r: "contact", label: "Contact" },
  ];

  return (
    <Sheet open={open} onOpenChange={onOpenChange}>
      <SheetContent side="right" className="bg-white">
        <SheetHeader>
          <SheetTitle className="text-slate-900">Prototype Navigator</SheetTitle>
        </SheetHeader>
        <div className="flex flex-col gap-2 px-4">
          <div className="text-xs uppercase tracking-wider text-slate-500 mb-1">
            Routes
          </div>
          <div className="flex flex-col gap-1">
            {items.map((it) => (
              <button
                key={it.r}
                onClick={() => {
                  onNavigate(it.r);
                  onOpenChange(false);
                }}
                className={`text-left px-3 py-2 rounded-md text-sm ${
                  currentRoute === it.r
                    ? "bg-slate-900 text-white"
                    : "bg-slate-50 text-slate-700 hover:bg-slate-100"
                }`}
              >
                {it.label}
              </button>
            ))}
          </div>

          <div className="text-xs uppercase tracking-wider text-slate-500 mb-1 mt-4">
            Dashboard States
          </div>
          <div className="flex flex-col gap-1">
            <button
              onClick={() => {
                onDashStateChange("application_incomplete");
                onOpenChange(false);
              }}
              className="text-left px-3 py-2 rounded-md text-sm bg-slate-50 text-slate-700 hover:bg-slate-100"
            >
              Incomplete
            </button>
            <button
              onClick={() => {
                onDashStateChange("verification_required");
                onOpenChange(false);
              }}
              className="text-left px-3 py-2 rounded-md text-sm bg-slate-50 text-slate-700 hover:bg-slate-100"
            >
              Verify
            </button>
            <button
              onClick={() => {
                onDashStateChange("active");
                onOpenChange(false);
              }}
              className="text-left px-3 py-2 rounded-md text-sm bg-slate-50 text-slate-700 hover:bg-slate-100"
            >
              Active
            </button>
          </div>
        </div>
      </SheetContent>
    </Sheet>
  );
}
