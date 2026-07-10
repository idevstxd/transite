import { useState } from "react";
import { ChevronLeft, Info, Lock, ShieldCheck } from "lucide-react";
import { Button } from "../ui/button";
import { Input } from "../ui/input";
import { Label } from "../ui/label";
import { Card } from "../ui/card";
import { StepperProgress } from "../StepperProgress";
import { StickyCTA } from "../StickyCTA";
import { TappableRow } from "../TappableRow";
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "../ui/collapsible";

export interface ReferenceData {
  firstName: string;
  lastName: string;
  relation: string;
  phone: string;
  email: string;
}

export interface ApplicationData {
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  dob: string;
  ssn: string;
  address1: string;
  address2: string;
  city: string;
  state: string;
  zip: string;
  housing: "own" | "rent" | "other" | null;
  incomeSource: "employment" | "benefits" | "self" | "other" | null;
  employerName: string;
  monthlyIncome: string;
  payFrequency: "weekly" | "biweekly" | "semimonthly" | "monthly" | null;
  lastPayDate: string;
  nextPayDate: string;
  secondPayDate: string;
  routing: string;
  account: string;
  accountType: "checking" | "savings" | null;
  paymentMethod: "ach" | "txta" | null;
  loanAmount: number;
  reference1: ReferenceData;
  reference2: ReferenceData;
}

const emptyRef = (): ReferenceData => ({
  firstName: "",
  lastName: "",
  relation: "",
  phone: "",
  email: "",
});

export const initialApp: ApplicationData = {
  firstName: "",
  lastName: "",
  email: "",
  phone: "",
  dob: "",
  ssn: "",
  address1: "",
  address2: "",
  city: "",
  state: "",
  zip: "",
  housing: null,
  incomeSource: null,
  employerName: "",
  monthlyIncome: "",
  payFrequency: null,
  lastPayDate: "",
  nextPayDate: "",
  secondPayDate: "",
  routing: "",
  account: "",
  accountType: null,
  paymentMethod: null,
  loanAmount: 1500,
  reference1: emptyRef(),
  reference2: emptyRef(),
};

export const APP_STEPS = [
  "About You",
  "Income",
  "Banking",
  "Loan",
  "References",
  "Review",
];

interface StepProps {
  data: ApplicationData;
  set: (patch: Partial<ApplicationData>) => void;
}

function fmtPhone(v: string) {
  const d = v.replace(/\D/g, "").slice(0, 10);
  if (d.length < 4) return d;
  if (d.length < 7) return `(${d.slice(0, 3)}) ${d.slice(3)}`;
  return `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}`;
}
function fmtDob(v: string) {
  const d = v.replace(/\D/g, "").slice(0, 8);
  if (d.length < 3) return d;
  if (d.length < 5) return `${d.slice(0, 2)}/${d.slice(2)}`;
  return `${d.slice(0, 2)}/${d.slice(2, 4)}/${d.slice(4)}`;
}

/** MM/DD/YYYY with real calendar validation (rejects e.g. 52/22/2026). */
export function isValidUsDate(s: string): boolean {
  const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(s.trim());
  if (!m) return false;
  const month = parseInt(m[1], 10);
  const day = parseInt(m[2], 10);
  const year = parseInt(m[3], 10);
  if (month < 1 || month > 12 || day < 1 || day > 31 || year < 1900 || year > 2100) {
    return false;
  }
  const d = new Date(year, month - 1, day);
  return (
    d.getFullYear() === year &&
    d.getMonth() === month - 1 &&
    d.getDate() === day
  );
}
function fmtSsn(v: string) {
  const d = v.replace(/\D/g, "").slice(0, 9);
  if (d.length < 4) return d;
  if (d.length < 6) return `${d.slice(0, 3)}-${d.slice(3)}`;
  return `${d.slice(0, 3)}-${d.slice(3, 5)}-${d.slice(5)}`;
}

export function AboutYouStep({ data, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 lg:space-y-6 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] lg:text-[length:var(--wptran-text-h2-lg)] font-semibold">Tell us about you</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          We'll use this to verify your identity. This step does not finalize
          your loan.
        </p>
      </div>

      <div className="grid grid-cols-2 gap-3">
        <Field label="First name">
          <Input
            value={data.firstName}
            onChange={(e) => set({ firstName: e.target.value })}
            autoComplete="given-name"
            className="h-14 lg:h-16"
          />
        </Field>
        <Field label="Last name">
          <Input
            value={data.lastName}
            onChange={(e) => set({ lastName: e.target.value })}
            autoComplete="family-name"
            className="h-14 lg:h-16"
          />
        </Field>
      </div>

      <Field label="Email">
        <Input
          type="email"
          inputMode="email"
          autoComplete="email"
          value={data.email}
          onChange={(e) => set({ email: e.target.value })}
          className="h-14 lg:h-16"
        />
      </Field>

      <Field label="Mobile phone" hint="Used for verification calls and SMS.">
        <Input
          type="tel"
          inputMode="tel"
          autoComplete="tel"
          value={data.phone}
          onChange={(e) => set({ phone: fmtPhone(e.target.value) })}
          placeholder="(555) 123-4567"
          className="h-14 lg:h-16"
        />
      </Field>

      <Field label="Street address">
        <Input
          autoComplete="street-address"
          value={data.address1}
          onChange={(e) => set({ address1: e.target.value })}
          className="h-14 lg:h-16"
        />
      </Field>

      <Field label="Apt / suite (optional)">
        <Input
          autoComplete="address-line2"
          value={data.address2}
          onChange={(e) => set({ address2: e.target.value })}
          className="h-14 lg:h-16"
        />
      </Field>

      <div className="grid grid-cols-2 gap-3">
        <Field label="City">
          <Input
            autoComplete="address-level2"
            value={data.city}
            onChange={(e) => set({ city: e.target.value })}
            className="h-14 lg:h-16"
          />
        </Field>
        <Field label="State">
          <Input
            autoComplete="address-level1"
            maxLength={2}
            placeholder="NC"
            value={data.state}
            onChange={(e) =>
              set({ state: e.target.value.replace(/[^a-zA-Z]/g, "").toUpperCase() })
            }
            className="h-14 lg:h-16"
          />
        </Field>
      </div>

      <Field label="ZIP code">
        <Input
          inputMode="numeric"
          autoComplete="postal-code"
          maxLength={5}
          value={data.zip}
          onChange={(e) => set({ zip: e.target.value.replace(/\D/g, "") })}
          className="h-14 lg:h-16 w-40"
        />
      </Field>

      <Collapsible defaultOpen className="overflow-hidden rounded-xl border border-primary/30">
        <CollapsibleTrigger className="flex w-full items-center gap-3 bg-primary px-4 py-4 text-left text-primary-foreground hover:bg-primary/95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-foreground/40">
          <ShieldCheck className="size-5 shrink-0 text-primary-foreground" />
          <span className="text-[length:var(--wptran-text-body)] font-medium leading-snug text-primary-foreground">
            Why we ask for date of birth and SSN
          </span>
        </CollapsibleTrigger>
        <CollapsibleContent className="border-t border-primary-foreground/20 bg-primary px-4 pb-4 pt-3 text-[length:var(--wptran-text-body)] leading-relaxed text-primary-foreground">
          We use this information to verify your identity and check
          eligibility. <strong>It does not finalize your loan</strong> and does
          not run a hard credit pull.
        </CollapsibleContent>
      </Collapsible>

      <Field label="Date of birth" hint="Use MM/DD/YYYY.">
        <Input
          inputMode="numeric"
          autoComplete="bday"
          placeholder="MM/DD/YYYY"
          value={data.dob}
          onChange={(e) => set({ dob: fmtDob(e.target.value) })}
          className="h-14 lg:h-16"
        />
      </Field>

      <Field label="Social Security Number" hint="Enter your 9-digit SSN.">
        <div className="relative">
          <Input
            inputMode="numeric"
            autoComplete="off"
            placeholder="•••-••-••••"
            value={data.ssn}
            onChange={(e) => set({ ssn: fmtSsn(e.target.value) })}
            className="h-14 lg:h-16 pr-11"
          />
          <Lock className="size-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
        </div>
      </Field>
    </section>
  );
}

export function IncomeStep({ data, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 lg:space-y-6 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] lg:text-[length:var(--wptran-text-h2-lg)] font-semibold">Your income</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          Helps us figure out a loan you can afford.
        </p>
      </div>

      <div>
        <Label className="mb-2 block text-[length:var(--wptran-text-body)] font-medium">Primary income source</Label>
        <div className="space-y-2">
          {[
            ["employment", "Employment / W-2"],
            ["benefits", "Government benefits"],
            ["self", "Self-employed"],
            ["other", "Other"],
          ].map(([v, t]) => (
            <TappableRow
              key={v}
              variant="radio"
              selected={data.incomeSource === v}
              onToggle={() =>
                set({ incomeSource: v as ApplicationData["incomeSource"] })
              }
              title={t}
            />
          ))}
        </div>
      </div>

      {data.incomeSource === "employment" && (
        <Field label="Employer name">
          <Input
            value={data.employerName}
            onChange={(e) => set({ employerName: e.target.value })}
            className="h-14 lg:h-16"
          />
        </Field>
      )}

      <Field label="Monthly take-home income">
        <div className="relative">
          <span className="absolute left-3 top-1/2 -translate-y-1/2 text-[length:var(--wptran-text-body)] text-slate-500">
            $
          </span>
          <Input
            inputMode="numeric"
            value={data.monthlyIncome}
            onChange={(e) =>
              set({ monthlyIncome: e.target.value.replace(/[^\d]/g, "") })
            }
            className="h-14 lg:h-16 pl-8"
          />
        </div>
      </Field>

      <div>
        <Label className="mb-2 block text-[length:var(--wptran-text-body)] font-medium">How often are you paid?</Label>
        <div className="grid grid-cols-2 gap-2">
          {[
            ["weekly", "Weekly"],
            ["biweekly", "Every 2 weeks"],
            ["semimonthly", "Twice/month"],
            ["monthly", "Monthly"],
          ].map(([v, t]) => (
            <TappableRow
              key={v}
              variant="radio"
              selected={data.payFrequency === v}
              onToggle={() =>
                set({ payFrequency: v as ApplicationData["payFrequency"] })
              }
              title={t}
            />
          ))}
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <Field label="Last pay date" hint="MM/DD/YYYY">
          <Input
            inputMode="numeric"
            placeholder="MM/DD/YYYY"
            value={data.lastPayDate}
            onChange={(e) => set({ lastPayDate: fmtDob(e.target.value) })}
            className="h-14 lg:h-16"
          />
        </Field>
        <Field label="Next pay date" hint="MM/DD/YYYY">
          <Input
            inputMode="numeric"
            placeholder="MM/DD/YYYY"
            value={data.nextPayDate}
            onChange={(e) => set({ nextPayDate: fmtDob(e.target.value) })}
            className="h-14 lg:h-16"
          />
        </Field>
        <Field label="Second next pay" hint="Optional">
          <Input
            inputMode="numeric"
            placeholder="MM/DD/YYYY"
            value={data.secondPayDate}
            onChange={(e) => set({ secondPayDate: fmtDob(e.target.value) })}
            className="h-14 lg:h-16"
          />
        </Field>
      </div>

      <div>
        <Label className="mb-2 block text-[length:var(--wptran-text-body)] font-medium">Housing</Label>
        <div className="grid grid-cols-3 gap-2">
          {[
            ["own", "Own"],
            ["rent", "Rent"],
            ["other", "Other"],
          ].map(([v, t]) => (
            <TappableRow
              key={v}
              variant="radio"
              selected={data.housing === v}
              onToggle={() =>
                set({ housing: v as ApplicationData["housing"] })
              }
              title={t}
            />
          ))}
        </div>
      </div>
    </section>
  );
}

function ReferenceBlock({
  title,
  refData,
  onChange,
}: {
  title: string;
  refData: ReferenceData;
  onChange: (patch: Partial<ReferenceData>) => void;
}) {
  return (
    <Card className="p-4 space-y-4">
      <h3 className="font-medium text-slate-900">{title}</h3>
      <div className="grid grid-cols-2 gap-3">
        <Field label="First name">
          <Input
            value={refData.firstName}
            onChange={(e) => onChange({ firstName: e.target.value })}
            className="h-12"
          />
        </Field>
        <Field label="Last name">
          <Input
            value={refData.lastName}
            onChange={(e) => onChange({ lastName: e.target.value })}
            className="h-12"
          />
        </Field>
      </div>
      <Field label="Relationship">
        <Input
          value={refData.relation}
          onChange={(e) => onChange({ relation: e.target.value })}
          className="h-12"
        />
      </Field>
      <Field label="Phone">
        <Input
          type="tel"
          value={refData.phone}
          onChange={(e) => onChange({ phone: fmtPhone(e.target.value) })}
          className="h-12"
        />
      </Field>
    </Card>
  );
}

export function ReferencesStep({ data, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] font-semibold">References</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          Two personal references who are not living with you.
        </p>
      </div>
      <ReferenceBlock
        title="Reference 1"
        refData={data.reference1}
        onChange={(patch) =>
          set({ reference1: { ...data.reference1, ...patch } })
        }
      />
      <ReferenceBlock
        title="Reference 2"
        refData={data.reference2}
        onChange={(patch) =>
          set({ reference2: { ...data.reference2, ...patch } })
        }
      />
    </section>
  );
}

export function BankingStep({ data, set }: StepProps) {
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 lg:space-y-6 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] lg:text-[length:var(--wptran-text-h2-lg)] font-semibold">Your bank account</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          Used to deposit your loan and collect payments.
        </p>
      </div>

      <Card className="bg-slate-50 border-slate-200 p-3 flex items-start gap-2 text-[length:var(--wptran-text-body)] text-slate-600">
        <Info className="size-4 text-slate-500 shrink-0 mt-0.5" />
        <span>
          Find your routing &amp; account numbers at the bottom of a paper
          check, or in your bank app.
        </span>
      </Card>

      <Field label="ABA routing number" hint="9 digits.">
        <Input
          inputMode="numeric"
          maxLength={9}
          value={data.routing}
          onChange={(e) =>
            set({ routing: e.target.value.replace(/\D/g, "").slice(0, 9) })
          }
          className="h-14 lg:h-16"
        />
      </Field>

      <Field label="Bank account number">
        <Input
          inputMode="numeric"
          value={data.account}
          onChange={(e) =>
            set({ account: e.target.value.replace(/\D/g, "").slice(0, 17) })
          }
          className="h-14 lg:h-16"
        />
      </Field>

      <div>
        <Label className="mb-2 block text-[length:var(--wptran-text-body)] font-medium">Account type</Label>
        <div className="grid grid-cols-2 gap-2">
          {[
            ["checking", "Checking"],
            ["savings", "Savings"],
          ].map(([v, t]) => (
            <TappableRow
              key={v}
              variant="radio"
              selected={data.accountType === v}
              onToggle={() =>
                set({ accountType: v as ApplicationData["accountType"] })
              }
              title={t}
            />
          ))}
        </div>
      </div>

      <div>
        <Label className="mb-2 block text-[length:var(--wptran-text-body)] font-medium">How would you like to repay?</Label>
        <div className="space-y-2">
          <TappableRow
            variant="radio"
            selected={data.paymentMethod === "ach"}
            onToggle={() => set({ paymentMethod: "ach" })}
            title="Electronic Funds Transfer (recommended)"
            description="Same-day funding may be available when pre-approved by 11:45 a.m. ET."
          />
          <TappableRow
            variant="radio"
            selected={data.paymentMethod === "txta"}
            onToggle={() => set({ paymentMethod: "txta" })}
            title="TxtaCheck"
            description="Standard processing time. Payment deferrals are not available with TxtaCheck."
          />
        </div>
      </div>
    </section>
  );
}

export function LoanStep({ data, set }: StepProps) {
  const presets = [500, 1000, 1500, 2000, 2500];
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] lg:text-[length:var(--wptran-text-h2-lg)] font-semibold">How much do you need?</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          Choose a starting amount. Final approved amount depends on
          eligibility.
        </p>
      </div>

      <div className="rounded-2xl border border-primary/25 bg-primary/5 p-4 text-center">
        <div className="text-[length:var(--wptran-text-meta)] uppercase tracking-wide text-primary">
          Desired loan amount
        </div>
        <div className="mt-1 text-slate-900 text-[length:var(--wptran-text-display)]">
          ${data.loanAmount.toLocaleString()}
        </div>
      </div>

      <input
        type="range"
        min={300}
        max={3000}
        step={100}
        value={data.loanAmount}
        onChange={(e) => set({ loanAmount: Number(e.target.value) })}
        className="w-full accent-primary"
        aria-label="Loan amount"
      />
      <div className="flex justify-between text-[length:var(--wptran-text-meta)] text-slate-500">
        <span>$300</span>
        <span>$3,000</span>
      </div>

      <div className="grid grid-cols-5 gap-2">
        {presets.map((p) => (
          <button
            key={p}
            type="button"
            onClick={() => set({ loanAmount: p })}
            className={`h-12 lg:h-14 rounded-md border text-[length:var(--wptran-text-body)] ${
              data.loanAmount === p
                ? "border-primary bg-primary text-primary-foreground"
                : "border-slate-200 text-slate-700 bg-white"
            }`}
          >
            ${p}
          </button>
        ))}
      </div>
    </section>
  );
}

export function ReviewAppStep({ data }: StepProps) {
  const rows: [string, string][] = [
    ["Name", `${data.firstName} ${data.lastName}`.trim() || "—"],
    ["Email", data.email || "—"],
    ["Phone", data.phone || "—"],
    ["DOB", data.dob || "—"],
    ["SSN", data.ssn ? `•••-••-${data.ssn.slice(-4)}` : "—"],
    [
      "Address",
      [data.address1, data.city, data.state, data.zip].filter(Boolean).join(", ") ||
        "—",
    ],
    [
      "Income",
      data.monthlyIncome ? `$${Number(data.monthlyIncome).toLocaleString()} / mo` : "—",
    ],
    ["Employer", data.employerName || "—"],
    ["Pay frequency", data.payFrequency ?? "—"],
    ["Pay dates", [data.lastPayDate, data.nextPayDate].filter(Boolean).join(" · ") || "—"],
    ["Housing", data.housing ?? "—"],
    [
      "Bank",
      data.routing && data.account
        ? `${data.accountType ?? "acct"} · Routing ${data.routing} · •••${data.account.slice(-4)}`
        : "—",
    ],
    [
      "References",
      `${data.reference1.firstName} ${data.reference1.lastName}, ${data.reference2.firstName} ${data.reference2.lastName}`.trim() ||
        "—",
    ],
    [
      "Repayment",
      data.paymentMethod === "ach"
        ? "EFT (ACH)"
        : data.paymentMethod === "txta"
        ? "TxtaCheck"
        : "—",
    ],
    ["Requested amount", `$${data.loanAmount.toLocaleString()}`],
  ];
  return (
    <section className="px-4 lg:px-8 py-6 lg:py-8 space-y-5 lg:space-y-6 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
      <div>
        <h2 className="text-slate-900 text-[length:var(--wptran-text-h2)] lg:text-[length:var(--wptran-text-h2-lg)] font-semibold">Review &amp; submit</h2>
        <p className="text-[length:var(--wptran-text-lead)] text-slate-600 mt-2">
          Confirm everything looks right before checking your approval.
        </p>
      </div>
      <Card className="divide-y">
        {rows.map(([k, v]) => (
          <div key={k} className="px-4 py-4 flex justify-between gap-4">
            <span className="text-[length:var(--wptran-text-body)] text-slate-600">{k}</span>
            <span className="text-[length:var(--wptran-text-body)] text-slate-900 text-right">{v}</span>
          </div>
        ))}
      </Card>
      <p className="text-[length:var(--wptran-text-meta)] text-slate-500">
        By tapping "Check my approval," you authorize ABC Lending to verify
        your identity and run a soft credit inquiry. This does not affect your
        credit score.
      </p>
    </section>
  );
}

function Field({
  label,
  hint,
  children,
}: {
  label: string;
  hint?: string;
  children: React.ReactNode;
}) {
  return (
    <div className="space-y-2">
      <Label className="text-[length:var(--wptran-text-body)] font-medium">{label}</Label>
      {children}
      {hint && <p className="text-[length:var(--wptran-text-meta)] text-slate-500">{hint}</p>}
    </div>
  );
}

export function isAppStepValid(
  idx: number,
  d: ApplicationData
): { ok: boolean; hint?: string } {
  switch (idx) {
    case 0:
      if (!d.firstName.trim() || !d.lastName.trim())
        return { ok: false, hint: "Enter your first and last name." };
      if (!d.email.includes("@"))
        return { ok: false, hint: "Enter a valid email address." };
      if (d.phone.replace(/\D/g, "").length !== 10)
        return { ok: false, hint: "Enter a 10-digit mobile phone." };
      if (d.zip.length !== 5)
        return { ok: false, hint: "Enter a 5-digit ZIP." };
      if (!isValidUsDate(d.dob))
        return { ok: false, hint: "Use a valid date of birth (MM/DD/YYYY)." };
      if (d.ssn.replace(/\D/g, "").length !== 9)
        return { ok: false, hint: "Enter your 9-digit SSN." };
      if (!d.address1.trim() || !d.city.trim() || d.state.length < 2)
        return { ok: false, hint: "Enter your full street address, city, and state." };
      return { ok: true };
    case 1:
      if (!d.incomeSource)
        return { ok: false, hint: "Select your income source." };
      if (d.incomeSource === "employment" && !d.employerName.trim())
        return { ok: false, hint: "Enter your employer name." };
      if (!d.monthlyIncome)
        return { ok: false, hint: "Enter your monthly income." };
      if (!d.payFrequency)
        return { ok: false, hint: "Select your pay frequency." };
      if (!isValidUsDate(d.lastPayDate) || !isValidUsDate(d.nextPayDate))
        return {
          ok: false,
          hint: "Enter valid last and next pay dates (MM/DD/YYYY).",
        };
      if (d.secondPayDate && !isValidUsDate(d.secondPayDate))
        return { ok: false, hint: "Second pay date must be MM/DD/YYYY." };
      if (!d.housing) return { ok: false, hint: "Select your housing." };
      return { ok: true };
    case 2:
      if (d.routing.length !== 9)
        return { ok: false, hint: "Routing must be 9 digits." };
      if (d.account.length < 4)
        return { ok: false, hint: "Enter your account number." };
      if (!d.accountType)
        return { ok: false, hint: "Select checking or savings." };
      if (!d.paymentMethod)
        return { ok: false, hint: "Choose a repayment method." };
      return { ok: true };
    case 3:
      return { ok: true };
    case 4: {
      const refOk = (r: ReferenceData) =>
        r.firstName.trim() &&
        r.lastName.trim() &&
        r.relation.trim() &&
        r.phone.replace(/\D/g, "").length === 10;
      if (!refOk(d.reference1) || !refOk(d.reference2))
        return { ok: false, hint: "Complete both references with name, relation, and phone." };
      return { ok: true };
    }
    case 5:
      return { ok: true };
    default:
      return { ok: true };
  }
}

interface ApplicationProps {
  data: ApplicationData;
  set: (patch: Partial<ApplicationData>) => void;
  stepIdx: number;
  onNext: () => void;
  onBack: () => void;
  onSubmit: () => void;
  embeddedHelp?: boolean;
  onEmbeddedHelp?: () => void;
}

export function Application({
  data,
  set,
  stepIdx,
  onNext,
  onBack,
  onSubmit,
  embeddedHelp,
  onEmbeddedHelp,
}: ApplicationProps) {
  const Steps = [
    AboutYouStep,
    IncomeStep,
    BankingStep,
    LoanStep,
    ReferencesStep,
    ReviewAppStep,
  ];
  const StepView = Steps[stepIdx];
  const validity = isAppStepValid(stepIdx, data);
  const isLast = stepIdx === APP_STEPS.length - 1;
  const ctaLabel = isLast ? "Check my approval" : "Continue";

  return (
    <>
      <StepperProgress
        steps={APP_STEPS}
        currentIndex={stepIdx}
        variant={embeddedHelp ? "integrated" : "band"}
        helpAction={
          embeddedHelp && onEmbeddedHelp
            ? { onClick: onEmbeddedHelp, label: "Help" }
            : undefined
        }
      />
      <div className="px-4 pt-3">
        {stepIdx > 0 && (
          <Button
            variant="ghost"
            size="sm"
            onClick={onBack}
            className="-ml-2 text-slate-600"
          >
            <ChevronLeft className="size-4 mr-1" />
            Back
          </Button>
        )}
      </div>
      <main className="flex-1">
        <StepView data={data} set={set} />
      </main>
      <StickyCTA
        label={ctaLabel}
        onClick={isLast ? onSubmit : onNext}
        disabled={!validity.ok}
        disabledHint={validity.hint}
      />
    </>
  );
}
