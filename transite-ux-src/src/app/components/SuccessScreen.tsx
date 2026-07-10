import { useEffect, useRef, useState } from "react";
import confetti from "canvas-confetti";
import { Phone, ChevronDown, LifeBuoy } from "lucide-react";
import { Button } from "./ui/button";
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "./ui/collapsible";
import { PasswordModule } from "./PasswordModule";

const PHONE = "833-889-1294";

export function SuccessScreen({
  callPreference,
}: {
  callPreference: "now" | "callback" | null;
}) {
  const fired = useRef(false);
  const [called, setCalled] = useState(false);

  useEffect(() => {
    if (fired.current) return;
    fired.current = true;
    confetti({
      particleCount: 80,
      spread: 70,
      origin: { y: 0.25 },
      disableForReducedMotion: true,
    });
  }, []);

  return (
    <div className="flex flex-col">
      <main className="px-4 lg:px-8 pt-5 lg:pt-6 pb-6 lg:pb-8 space-y-5 lg:space-y-6 max-w-2xl lg:mx-auto">
        <div className="inline-flex items-center gap-2 rounded-full bg-amber-100 text-amber-800 px-3 py-1 text-xs uppercase tracking-wide w-fit">
          <span className="size-1.5 rounded-full bg-amber-600 animate-pulse" />
          Final Step Required
        </div>

        <div className="space-y-2">
          <h1 className="text-slate-900">Complete your verification call</h1>
          <p className="text-slate-600">
            You've signed your loan documents. To finalize your loan, complete a
            quick phone verification.
          </p>
        </div>

        <div className="rounded-2xl border border-primary/25 bg-primary/5 p-4 space-y-3">
          <Button
            asChild
            size="lg"
            onClick={() => setCalled(true)}
            className="w-full h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
          >
            <a href={`tel:${PHONE.replace(/-/g, "")}`}>
              <Phone className="size-5 mr-2" />
              Call to Finalize Loan
            </a>
          </Button>
          <a
            href={`tel:${PHONE.replace(/-/g, "")}`}
            className="block text-center text-primary underline underline-offset-4"
          >
            {PHONE}
          </a>
          <p className="text-center text-sm text-slate-600">
            Most calls take only a few minutes. Have your phone available.
          </p>
        </div>

        {callPreference === "callback" && (
          <div className="rounded-xl border border-slate-200 bg-white p-4">
            <div className="text-slate-900">Prefer a callback?</div>
            <p className="text-sm text-slate-600 mt-1">
              You asked us to call you. We'll try to reach you between 8 a.m.
              and 9 p.m. local time. Calling now is still the fastest way to
              finalize.
            </p>
          </div>
        )}

        <PasswordModule />

        <Collapsible className="rounded-xl border border-slate-200 bg-white">
          <CollapsibleTrigger className="w-full flex items-center justify-between p-4 text-left">
            <span className="text-sm text-slate-700">Legal disclosures</span>
            <ChevronDown className="size-4 text-slate-500" />
          </CollapsibleTrigger>
          <CollapsibleContent className="px-4 pb-4 text-xs text-slate-500 leading-relaxed space-y-2">
            <p>
              Same-Day Funding is available on business days when pre-approved,
              eSignature of the loan agreement and completion of the
              confirmation call, if a call is required, have occurred by 11:45
              a.m. Eastern Time and a customer takes ACH as payment method.
            </p>
            <p>
              ABC Lending is wholly owned by a federally recognized sovereign
              American Indian Tribe and is regulated by the Tribe, not by state
              regulators or state law.
            </p>
          </CollapsibleContent>
        </Collapsible>

        <a
          href="#support"
          className="flex items-center justify-center gap-2 text-sm text-slate-600 hover:text-slate-900"
        >
          <LifeBuoy className="size-4" />
          Need help? Contact support
        </a>

        {called && (
          <div className="rounded-md bg-slate-50 border border-slate-200 px-3 py-2 text-sm text-slate-700 text-center">
            Call started. Stay on the line until verification completes.
          </div>
        )}
      </main>
    </div>
  );
}
