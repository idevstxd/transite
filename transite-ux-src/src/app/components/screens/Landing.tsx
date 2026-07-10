import { useState } from "react";
import { ShieldCheck, Clock, Lock, ArrowRight } from "lucide-react";
import { Button } from "../ui/button";
import { Input } from "../ui/input";
import { Label } from "../ui/label";

export function Landing({
  onApply,
  onSignIn,
}: {
  onApply: () => void;
  onSignIn: () => void;
}) {
  const [email, setEmail] = useState("");
  const [loanAmount, setLoanAmount] = useState("1500");

  const isValid = email.includes("@") && parseInt(loanAmount) >= 500;

  return (
    <main className="flex-1 px-4 lg:px-0 py-6 lg:py-12">
      <div className="lg:max-w-xl lg:mx-auto space-y-6 lg:space-y-8">
        <section className="space-y-3 lg:space-y-4">
          <span className="inline-flex items-center gap-2 rounded-full bg-primary/5 text-primary px-3 py-1 text-xs uppercase tracking-wide">
            <ShieldCheck className="size-3.5" />
            Soft credit check · No score impact
          </span>
          <h1 className="text-slate-900">
            Apply for an ABC Lending installment loan
          </h1>
          <p className="text-slate-600">
            Get a decision in minutes. Funds as soon as the next business day when
            approved.
          </p>
        </section>

        <div className="grid grid-cols-3 gap-2 lg:gap-4 text-center">
          <Stat icon={<Clock className="size-4" />} title="3–5 min" sub="To apply" />
          <Stat icon={<ShieldCheck className="size-4" />} title="Soft pull" sub="No score impact" />
          <Stat icon={<Lock className="size-4" />} title="Encrypted" sub="Bank-grade" />
        </div>

        <div className="space-y-4 lg:space-y-5">
          <div className="space-y-2">
            <Label htmlFor="email">Email address</Label>
            <Input
              id="email"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="your@email.com"
              className="h-12"
              autoComplete="email"
            />
          </div>

          <div className="space-y-2">
            <Label htmlFor="amount">Loan amount</Label>
            <div className="relative">
              <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-600">$</span>
              <Input
                id="amount"
                type="number"
                value={loanAmount}
                onChange={(e) => setLoanAmount(e.target.value)}
                className="h-12 pl-7"
                min="500"
                max="5000"
                step="100"
              />
            </div>
            <p className="text-xs text-slate-500">Amount between $500 and $5,000</p>
          </div>
        </div>

        <Button
          size="lg"
          onClick={onApply}
          disabled={!isValid}
          className="w-full h-12 lg:h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground disabled:bg-slate-300 disabled:cursor-not-allowed disabled:text-slate-500 disabled:[&_svg]:text-slate-500"
        >
          Start my application
          <ArrowRight className="size-4 ml-2" />
        </Button>

        <button
          type="button"
          onClick={onSignIn}
          className="block w-full text-center text-sm text-primary underline underline-offset-4"
        >
          Already have an account? Sign in.
        </button>

        <p className="text-xs text-slate-500 leading-relaxed text-center">
          ABC Lending is a sovereign enterprise of a federally-recognized
          American Indian Tribe. Loans are governed by Tribal law.
        </p>
      </div>
    </main>
  );
}

function Stat({
  icon,
  title,
  sub,
}: {
  icon: React.ReactNode;
  title: string;
  sub: string;
}) {
  return (
    <div className="rounded-lg border border-slate-200 bg-white p-3 lg:p-4">
      <div className="flex items-center justify-center text-primary mb-1">
        {icon}
      </div>
      <div className="text-slate-900 text-sm lg:text-base">{title}</div>
      <div className="text-xs text-slate-500">{sub}</div>
    </div>
  );
}
