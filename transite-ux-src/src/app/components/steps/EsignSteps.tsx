import { useState } from "react";
import { TappableRow } from "../TappableRow";
import { LegalDrawer } from "../LegalDrawer";
import { Input } from "../ui/input";
import { Label } from "../ui/label";
import { Card } from "../ui/card";
import { CheckCircle2, FileText, Phone, CreditCard, Shield, PenLine } from "lucide-react";

export interface EsignState {
  consentEsign: boolean;
  consentTcpa: boolean;
  paymentMethod: "ach" | "debit" | null;
  callPreference: "now" | "callback" | null;
  militaryStatus: "yes" | "no" | null;
  agreementRead: boolean;
  signature: string;
  loanAuth: boolean;
}

export const initialEsignState: EsignState = {
  consentEsign: false,
  consentTcpa: false,
  paymentMethod: null,
  callPreference: null,
  militaryStatus: null,
  agreementRead: false,
  signature: "",
  loanAuth: false,
};

interface StepProps {
  state: EsignState;
  set: (patch: Partial<EsignState>) => void;
}

export const STEP_TITLES = [
  "Consent",
  "Payment",
  "Call Pref",
  "Military",
  "Agreement",
  "Signature",
  "Review",
];

export function ConsentStep({ state, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <FileText className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Electronic consent</h2>
          <p className="text-sm text-slate-600 mt-1">
            Confirm you agree to receive and sign your loan documents
            electronically. Tap a row to acknowledge.
          </p>
        </div>
      </div>

      <TappableRow
        selected={state.consentEsign}
        onToggle={() => set({ consentEsign: !state.consentEsign })}
        title="I agree to electronic disclosures and signatures."
        description={
          <span>
            You can read the full{" "}
            <LegalDrawer
              triggerLabel="E-Sign Consent"
              title="Electronic Signature Consent"
              body={
                <p>
                  By agreeing, you consent to receive all loan documents,
                  disclosures, and notices in electronic form. You may withdraw
                  consent at any time.
                </p>
              }
              onAgree={() => set({ consentEsign: true })}
              agreeLabel="I Agree"
            />
            .
          </span>
        }
      />

      <TappableRow
        selected={state.consentTcpa}
        onToggle={() => set({ consentTcpa: !state.consentTcpa })}
        title="I agree ABC Lending may contact me by phone and SMS."
        description={
          <span>
            Used for verification and servicing.{" "}
            <LegalDrawer
              triggerLabel="View TCPA terms"
              title="Contact Consent (TCPA)"
              body={
                <p>
                  You consent to be contacted by phone, text, and email
                  regarding your loan, including via automated systems. Message
                  and data rates may apply.
                </p>
              }
              onAgree={() => set({ consentTcpa: true })}
              agreeLabel="I Agree"
            />
          </span>
        }
      />
    </section>
  );
}

export function PaymentStep({ state, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <CreditCard className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Payment method</h2>
          <p className="text-sm text-slate-600 mt-1">
            How would you like to repay your loan?
          </p>
        </div>
      </div>
      <TappableRow
        variant="radio"
        selected={state.paymentMethod === "ach"}
        onToggle={() => set({ paymentMethod: "ach" })}
        title="ACH bank transfer (recommended)"
        description="Same-Day Funding available on business days when pre-approved."
      />
      <TappableRow
        variant="radio"
        selected={state.paymentMethod === "debit"}
        onToggle={() => set({ paymentMethod: "debit" })}
        title="Debit card"
        description="Standard processing time."
      />
    </section>
  );
}

export function CallPreferenceStep({ state, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <Phone className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Confirmation call preference</h2>
          <p className="text-sm text-slate-600 mt-1">
            A short verification call is required to finalize your loan.
          </p>
        </div>
      </div>
      <TappableRow
        variant="radio"
        selected={state.callPreference === "now"}
        onToggle={() => set({ callPreference: "now" })}
        title="I'll call right after signing (fastest)"
        description="Most calls take only a few minutes."
      />
      <TappableRow
        variant="radio"
        selected={state.callPreference === "callback"}
        onToggle={() => set({ callPreference: "callback" })}
        title="Please call me back"
        description="We'll try to reach you between 8 a.m. and 9 p.m. local time."
      />
    </section>
  );
}

export function MilitaryStep({ state, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <Shield className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Military service</h2>
          <p className="text-sm text-slate-600 mt-1">
            Are you (or your dependent/spouse) an active-duty member of the
            U.S. Armed Forces?
          </p>
        </div>
      </div>
      <TappableRow
        variant="radio"
        selected={state.militaryStatus === "no"}
        onToggle={() => set({ militaryStatus: "no" })}
        title="No"
      />
      <TappableRow
        variant="radio"
        selected={state.militaryStatus === "yes"}
        onToggle={() => set({ militaryStatus: "yes" })}
        title="Yes"
        description="Special MLA protections will apply to your loan."
      />
    </section>
  );
}

export function AgreementStep({ state, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <FileText className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Loan agreement</h2>
          <p className="text-sm text-slate-600 mt-1">
            Review the full loan agreement, then acknowledge below.
          </p>
        </div>
      </div>
      <Card className="p-4 space-y-3">
        <div className="flex items-center justify-between">
          <div>
            <div className="text-slate-900">Loan Agreement &amp; Truth in Lending</div>
            <div className="text-xs text-slate-500">PDF · Updated today</div>
          </div>
          <LegalDrawer
            triggerLabel="Read"
            title="Loan Agreement"
            body={
              <>
                <p>
                  <strong>Principal:</strong> $1,500.00
                </p>
                <p>
                  <strong>APR:</strong> 35.99%
                </p>
                <p>
                  <strong>Term:</strong> 12 months
                </p>
                <p>
                  Full agreement text including payment schedule, prepayment
                  rights, late fees, and dispute resolution provisions...
                </p>
              </>
            }
            onAgree={() => set({ agreementRead: true })}
            agreeLabel="I've reviewed it"
          />
        </div>
      </Card>
      <TappableRow
        selected={state.agreementRead}
        onToggle={() => set({ agreementRead: !state.agreementRead })}
        title="I've reviewed the loan agreement and accept its terms."
      />
    </section>
  );
}

export function SignatureStep({ state, set }: StepProps) {
  const [focused, setFocused] = useState(false);
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div className="flex items-start gap-3">
        <PenLine className="size-5 text-primary mt-0.5" />
        <div>
          <h2 className="text-slate-900">Electronic signature</h2>
          <p className="text-sm text-slate-600 mt-1">
            Type your full legal name. It must match the name on your
            application.
          </p>
        </div>
      </div>
      <div className="space-y-2">
        <Label htmlFor="sig">Full legal name</Label>
        <Input
          id="sig"
          inputMode="text"
          autoComplete="name"
          value={state.signature}
          onChange={(e) => set({ signature: e.target.value })}
          onFocus={() => setFocused(true)}
          placeholder="e.g. Jordan A. Rivera"
          className="h-12"
        />
        {state.signature.trim().length > 0 ? (
          <div className="rounded-md border border-primary/25 bg-primary/5 px-3 py-2 text-sm text-primary flex items-center gap-2">
            <CheckCircle2 className="size-4" /> Signed as{" "}
            <span className="italic">{state.signature}</span>
          </div>
        ) : (
          focused && (
            <p className="text-xs text-slate-500">
              Your typed name acts as your legal signature.
            </p>
          )
        )}
      </div>
      <TappableRow
        selected={state.loanAuth}
        onToggle={() => set({ loanAuth: !state.loanAuth })}
        title="I authorize ABC Lending to issue this loan in my name."
      />
    </section>
  );
}

export function ReviewStep({ state }: StepProps) {
  const rows: [string, string][] = [
    ["Electronic consent", state.consentEsign ? "Agreed" : "Missing"],
    ["Contact consent", state.consentTcpa ? "Agreed" : "Missing"],
    [
      "Payment method",
      state.paymentMethod === "ach"
        ? "ACH bank transfer"
        : state.paymentMethod === "debit"
        ? "Debit card"
        : "Missing",
    ],
    [
      "Call preference",
      state.callPreference === "now"
        ? "Call right after signing"
        : state.callPreference === "callback"
        ? "Callback 8a–9p"
        : "Missing",
    ],
    [
      "Military service",
      state.militaryStatus === "yes"
        ? "Yes"
        : state.militaryStatus === "no"
        ? "No"
        : "Missing",
    ],
    ["Agreement", state.agreementRead ? "Reviewed" : "Missing"],
    ["Signature", state.signature || "Missing"],
    ["Loan authorization", state.loanAuth ? "Authorized" : "Missing"],
  ];
  return (
    <section className="px-4 lg:px-8 py-5 lg:py-6 space-y-4 lg:space-y-5 max-w-2xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900">Review &amp; submit</h2>
        <p className="text-sm text-slate-600 mt-1">
          Please review your responses before submitting your eSignature.
        </p>
      </div>
      <Card className="divide-y">
        {rows.map(([k, v]) => {
          const ok = v !== "Missing";
          return (
            <div
              key={k}
              className="px-4 py-3 flex items-start justify-between gap-3"
            >
              <span className="text-sm text-slate-600">{k}</span>
              <span
                className={`text-sm text-right ${
                  ok ? "text-slate-900" : "text-amber-700"
                }`}
              >
                {v}
              </span>
            </div>
          );
        })}
      </Card>
    </section>
  );
}

export function isStepValid(idx: number, s: EsignState): { ok: boolean; hint?: string } {
  switch (idx) {
    case 0:
      if (!s.consentEsign) return { ok: false, hint: "Acknowledge electronic consent to continue." };
      if (!s.consentTcpa) return { ok: false, hint: "Acknowledge contact consent to continue." };
      return { ok: true };
    case 1:
      return s.paymentMethod
        ? { ok: true }
        : { ok: false, hint: "Choose a payment method." };
    case 2:
      return s.callPreference
        ? { ok: true }
        : { ok: false, hint: "Choose a call preference." };
    case 3:
      return s.militaryStatus
        ? { ok: true }
        : { ok: false, hint: "Select your military status." };
    case 4:
      return s.agreementRead
        ? { ok: true }
        : { ok: false, hint: "Review and acknowledge the loan agreement." };
    case 5:
      if (!s.signature.trim())
        return { ok: false, hint: "Type your full legal name to sign." };
      if (!s.loanAuth)
        return { ok: false, hint: "Authorize the loan to continue." };
      return { ok: true };
    case 6:
      return { ok: true };
    default:
      return { ok: true };
  }
}
