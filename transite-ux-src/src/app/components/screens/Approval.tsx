import { useEffect, useState } from "react";
import { CheckCircle2, Loader2, ArrowRight } from "lucide-react";
import { Button } from "../ui/button";
import { Card } from "../ui/card";

export function Approval({
  amount,
  onContinue,
}: {
  amount: number;
  onContinue: () => void;
}) {
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    const t = setTimeout(() => setLoading(false), 1600);
    return () => clearTimeout(t);
  }, []);

  if (loading) {
    return (
      <main className="flex-1 px-4 lg:px-8 py-10 lg:py-16 flex flex-col items-center justify-center text-center space-y-4 lg:space-y-5">
        <Loader2 className="size-10 lg:size-12 text-primary animate-spin" />
        <h2 className="text-slate-900">Checking your approval…</h2>
        <p className="text-sm lg:text-base text-slate-600 max-w-md">
          We're verifying your information. This is a soft pull and won't
          affect your credit.
        </p>
      </main>
    );
  }

  return (
    <main className="flex-1 px-4 lg:px-8 py-6 lg:py-8 lg:max-w-2xl lg:mx-auto space-y-5 lg:space-y-6">
      <div className="flex items-center gap-2 text-primary">
        <CheckCircle2 className="size-5" />
        <span className="text-xs uppercase tracking-wide">You're approved</span>
      </div>
      <h1 className="text-slate-900">Great news — you qualify.</h1>

      <Card className="p-4 lg:p-6 space-y-3 lg:space-y-4 border border-primary/25 bg-primary/5">
        <div>
          <div className="text-xs uppercase text-primary tracking-wide">
            Approved amount
          </div>
          <div className="text-slate-900 text-3xl lg:text-4xl mt-1">
            ${amount.toLocaleString()}
          </div>
        </div>
        <div className="grid grid-cols-2 gap-3 lg:gap-4 text-sm lg:text-base">
          <div>
            <div className="text-slate-500">APR</div>
            <div className="text-slate-900">35.99%</div>
          </div>
          <div>
            <div className="text-slate-500">Term</div>
            <div className="text-slate-900">12 months</div>
          </div>
          <div>
            <div className="text-slate-500">Est. payment</div>
            <div className="text-slate-900">
              ${Math.round((amount * 1.36) / 12)} / mo
            </div>
          </div>
          <div>
            <div className="text-slate-500">Funding</div>
            <div className="text-slate-900">As soon as next day</div>
          </div>
        </div>
      </Card>

      <ul className="text-sm lg:text-base text-slate-600 space-y-2 list-disc pl-5">
        <li>Next, sign your loan documents electronically.</li>
        <li>Then complete a quick verification phone call.</li>
        <li>Funds deposit to your bank after verification.</li>
      </ul>

      <Button
        size="lg"
        onClick={onContinue}
        className="w-full h-12 lg:h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
      >
        Continue to eSign
        <ArrowRight className="size-4 ml-2" />
      </Button>
    </main>
  );
}
