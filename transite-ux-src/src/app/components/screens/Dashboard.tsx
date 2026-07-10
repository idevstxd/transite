import {
  CreditCard,
  FileText,
  Phone,
  ChevronRight,
  Clock,
} from "lucide-react";
import { Card } from "../ui/card";
import { Button } from "../ui/button";

export type DashboardState =
  | "application_incomplete"
  | "verification_required"
  | "active";

interface DashboardProps {
  state: DashboardState;
  loanAmount: number;
  onPrimary: () => void;
  onPayments: () => void;
  onLoanDetails: () => void;
}

const PHONE = "833-889-1294";

export function Dashboard({
  state,
  loanAmount,
  onPrimary,
  onPayments,
  onLoanDetails,
}: DashboardProps) {
  const status = {
    application_incomplete: {
      chip: "Application in progress",
      title: "Pick up where you left off",
      body: "You're a few steps away from checking your approval.",
      cta: "Continue Application",
      icon: <FileText className="size-5" />,
      tone: "amber" as const,
    },
    verification_required: {
      chip: "Final step required",
      title: "Complete your verification call",
      body: "You've signed your loan documents. To finalize your loan, complete a quick phone verification.",
      cta: "Call to Finalize Loan",
      icon: <Phone className="size-5" />,
      tone: "primary" as const,
    },
    active: {
      chip: "Active loan",
      title: "Your next payment",
      body: "Due in 12 days. Auto-pay is on.",
      cta: "Make a Payment",
      icon: <CreditCard className="size-5" />,
      tone: "primary" as const,
    },
  }[state];

  const tone =
    status.tone === "primary"
      ? {
          card: "border-primary/25 bg-primary/5",
          chip: "bg-primary/15 text-primary",
          btn: "bg-primary hover:bg-primary/90 text-primary-foreground [&_svg]:text-primary-foreground",
        }
      : {
          card: "border-amber-200 bg-amber-50/70",
          chip: "bg-amber-100 text-amber-800",
          btn: "bg-amber-600 hover:bg-amber-700 text-white [&_svg]:text-white",
        };

  return (
    <main className="flex-1 px-4 lg:px-8 py-5 lg:py-8 lg:max-w-2xl lg:mx-auto space-y-5 lg:space-y-6">
      <div>
        <div className="text-xs uppercase tracking-wide text-slate-500">
          Welcome back
        </div>
        <h1 className="text-slate-900">Your account</h1>
      </div>

      <Card className={`p-4 lg:p-6 space-y-3 lg:space-y-4 ${tone.card}`}>
        <div className="flex items-center gap-2">
          <span
            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs ${tone.chip}`}
          >
            {status.icon}
            {status.chip}
          </span>
        </div>
        <div>
          <h2 className="text-slate-900">{status.title}</h2>
          <p className="text-sm lg:text-base text-slate-600 mt-1">{status.body}</p>
        </div>
        {state === "verification_required" ? (
          <Button asChild className={`w-full h-12 lg:h-14 ${tone.btn}`}>
            <a href={`tel:${PHONE.replace(/-/g, "")}`}>
              <Phone className="size-4 mr-2" />
              {status.cta} · {PHONE}
            </a>
          </Button>
        ) : (
          <Button onClick={onPrimary} className={`w-full h-12 lg:h-14 ${tone.btn}`}>
            {status.cta}
          </Button>
        )}
      </Card>

      <div>
        <h3 className="text-slate-900 mb-2">Manage</h3>
        <div className="rounded-xl border border-slate-200 bg-white divide-y">
          <Row
            icon={<CreditCard className="size-5 text-slate-500" />}
            title="Payments"
            sub={
              state === "active"
                ? `Next: $${Math.round((loanAmount * 1.36) / 12)} on the 15th`
                : "View schedule and history"
            }
            onClick={onPayments}
          />
          <Row
            icon={<FileText className="size-5 text-slate-500" />}
            title="Loan details"
            sub={`$${loanAmount.toLocaleString()} · 12 months · 35.99% APR`}
            onClick={onLoanDetails}
          />
          <Row
            icon={<Clock className="size-5 text-slate-500" />}
            title="Activity"
            sub="See recent transactions"
            onClick={() => {}}
          />
        </div>
      </div>
    </main>
  );
}

function Row({
  icon,
  title,
  sub,
  onClick,
}: {
  icon: React.ReactNode;
  title: string;
  sub: string;
  onClick: () => void;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="w-full px-4 py-3 flex items-center gap-3 text-left hover:bg-slate-50 active:bg-slate-100 min-h-[64px]"
    >
      <span className="size-9 rounded-md bg-slate-100 flex items-center justify-center">
        {icon}
      </span>
      <span className="flex-1">
        <span className="block text-slate-900">{title}</span>
        <span className="block text-sm text-slate-500">{sub}</span>
      </span>
      <ChevronRight className="size-4 text-slate-400" />
    </button>
  );
}
