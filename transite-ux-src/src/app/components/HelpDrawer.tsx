import { useState } from "react";
import { Phone, MessageSquare, ArrowLeft, ChevronDown, X } from "lucide-react";
import {
  Sheet,
  SheetClose,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetDescription,
} from "./ui/sheet";
import { Button } from "./ui/button";
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "./ui/collapsible";

const PHONE = "833-889-1294";

const FAQS = [
  {
    q: "Is my information secure?",
    a: "Yes. Your data is encrypted in transit and at rest, and used only to verify your identity and process your loan.",
  },
  {
    q: "Why do you need my SSN?",
    a: "We use it to verify your identity and check eligibility. It does not finalize your loan or run a hard credit pull at this stage.",
  },
  {
    q: "How long does the application take?",
    a: "About 3–5 minutes. You can pause and resume from the same device.",
  },
  {
    q: "Will applying affect my credit?",
    a: "No. Pre-qualification uses a soft inquiry that does not affect your credit score.",
  },
];

interface HelpDrawerProps {
  open: boolean;
  onOpenChange: (v: boolean) => void;
  onContact: () => void;
}

export function HelpDrawer({ open, onOpenChange, onContact }: HelpDrawerProps) {
  const [openFaq, setOpenFaq] = useState<number | null>(0);

  return (
    <Sheet open={open} onOpenChange={onOpenChange}>
      <SheetContent
        side="bottom"
        hideClose
        className="max-h-[90vh] w-full max-w-none flex flex-col overflow-hidden rounded-t-2xl p-0 gap-0"
      >
        <div className="flex min-h-0 w-full flex-1 flex-col overflow-hidden">
          {/* Flex header keeps close in document flow (no absolute jump / focus scroll). */}
          <div className="shrink-0 border-b border-slate-200 bg-background px-4 pt-4 pb-3 lg:px-6">
            <div className="flex items-start justify-between gap-3">
              <SheetHeader className="min-w-0 flex-1 space-y-2 p-0 text-left">
                <SheetTitle className="text-[length:var(--wptran-text-h2)] font-semibold text-slate-900 lg:text-[length:var(--wptran-text-h2-lg)]">
                  Need help?
                </SheetTitle>
                <SheetDescription className="text-[length:var(--wptran-text-lead)] text-slate-600 leading-relaxed">
                  We can help — and you can also keep going with your application.
                </SheetDescription>
              </SheetHeader>
              <SheetClose
                type="button"
                className="inline-flex size-10 shrink-0 items-center justify-center rounded-md text-slate-500 transition-colors hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-slate-400/50"
              >
                <X className="size-5 shrink-0" strokeWidth={2} />
                <span className="sr-only">Close</span>
              </SheetClose>
            </div>
          </div>

          <div className="min-h-0 flex-1 overflow-y-auto overscroll-y-contain touch-pan-y px-4 py-4 space-y-4 lg:px-6">
            <Button
              size="lg"
              asChild
              variant="default"
              className="w-full h-14 lg:h-16 bg-primary text-primary-foreground no-underline hover:bg-primary/90 hover:text-primary-foreground visited:text-primary-foreground active:text-primary-foreground text-[length:var(--wptran-text-body)] font-semibold [&_svg]:size-5 [&_svg]:shrink-0 [&_svg]:text-primary-foreground"
            >
              <a
                href={`tel:${PHONE.replace(/-/g, "")}`}
                className="inline-flex w-full items-center justify-center gap-2 text-inherit no-underline hover:text-inherit visited:text-inherit"
              >
                <Phone className="size-5 shrink-0" />
                <span>Call now · {PHONE}</span>
              </a>
            </Button>

            <Button
              size="lg"
              variant="default"
              className="w-full h-14 lg:h-16 bg-primary text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground text-[length:var(--wptran-text-body)] font-semibold [&_svg]:size-5 [&_svg]:shrink-0 [&_svg]:text-primary-foreground"
              onClick={() => {
                onOpenChange(false);
                onContact();
              }}
            >
              <MessageSquare className="size-5 shrink-0" />
              Send a message
            </Button>

            <div className="pt-1">
              <h3 className="text-[length:var(--wptran-text-body)] font-semibold text-slate-900 mb-2">
                Frequently asked
              </h3>
              <div className="rounded-xl border border-slate-200 bg-white overflow-hidden divide-y divide-slate-200">
                {FAQS.map((f, i) => (
                  <Collapsible
                    key={f.q}
                    open={openFaq === i}
                    onOpenChange={(v) => setOpenFaq(v ? i : null)}
                  >
                    <CollapsibleTrigger className="flex w-full items-start justify-between gap-3 px-4 py-3.5 text-left transition-colors hover:bg-slate-50/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-slate-400/40">
                      <span className="text-[length:var(--wptran-text-body)] font-semibold text-slate-900 leading-snug">
                        {f.q}
                      </span>
                      <ChevronDown
                        className={`size-5 shrink-0 text-slate-500 mt-0.5 transition-transform ${
                          openFaq === i ? "rotate-180" : ""
                        }`}
                      />
                    </CollapsibleTrigger>
                    <CollapsibleContent className="overflow-hidden">
                      <div className="px-4 pb-3.5 pt-0">
                        <p className="text-[length:var(--wptran-text-body)] text-slate-600 leading-relaxed">
                          {f.a}
                        </p>
                      </div>
                    </CollapsibleContent>
                  </Collapsible>
                ))}
              </div>
            </div>
          </div>

          <div className="shrink-0 border-t border-slate-200 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:px-6">
            <button
              type="button"
              onClick={() => onOpenChange(false)}
              className="group flex w-full items-center justify-center gap-2 rounded-md bg-transparent py-1.5 text-[length:var(--wptran-text-body)] font-medium text-slate-900 underline decoration-slate-400/70 underline-offset-4 transition-colors hover:bg-slate-50 hover:text-slate-900 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-slate-400/50"
            >
              <ArrowLeft className="size-4 shrink-0 text-slate-900 transition-transform group-hover:-translate-x-0.5" />
              Return to application
            </button>
          </div>
        </div>
      </SheetContent>
    </Sheet>
  );
}
