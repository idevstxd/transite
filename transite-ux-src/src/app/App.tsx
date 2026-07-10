import { useState, useEffect } from "react";
import { AppShell } from "./components/AppShell";
import { HelpDrawer } from "./components/HelpDrawer";
import { NavigationMenu } from "./components/NavigationMenu";
import { StatusHeader } from "./components/StatusHeader";
import { StepperProgress } from "./components/StepperProgress";
import { StickyCTA } from "./components/StickyCTA";
import { SuccessScreen } from "./components/SuccessScreen";
import { Button } from "./components/ui/button";
import { ChevronLeft, Phone } from "lucide-react";
import { Landing } from "./components/screens/Landing";
import { SignIn } from "./components/screens/SignIn";
import { Approval } from "./components/screens/Approval";
import { Dashboard, DashboardState } from "./components/screens/Dashboard";
import { Contact } from "./components/screens/Contact";
import {
  Application,
  ApplicationData,
  initialApp,
  isAppStepValid,
  APP_STEPS,
} from "./components/screens/Application";
import {
  ConsentStep,
  PaymentStep,
  CallPreferenceStep,
  MilitaryStep,
  AgreementStep,
  SignatureStep,
  ReviewStep,
  STEP_TITLES,
  initialEsignState,
  isStepValid as isEsignStepValid,
  EsignState,
} from "./components/steps/EsignSteps";


type WpApplyStrings = {
  stillWorking?: string;
  timeout?: string;
  network?: string;
  genericError?: string;
};

export type WpApplyConfig = {
  ajaxUrl: string;
  nonce: string;
  clientId: string;
  requestTimeoutMs?: number;
  strings?: WpApplyStrings;
};

function getWpApply(): WpApplyConfig | undefined {
  if (typeof window === "undefined") return undefined;
  return (window as unknown as { wptranApply?: WpApplyConfig }).wptranApply;
}

/** Query keys from [wptran_apply_lead] GET form — pre-fills the embedded /apply/ wizard. */
function readApplyPrefillFromSearch(): Partial<ApplicationData> | null {
  if (typeof window === "undefined") return null;
  const params = new URLSearchParams(window.location.search);
  const emailRaw = params.get("wptran_email");
  const amountRaw = params.get("wptran_amount");
  const patch: Partial<ApplicationData> = {};
  if (emailRaw) {
    const email = emailRaw.trim();
    if (email.includes("@") && email.length <= 320) {
      patch.email = email;
    }
  }
  if (amountRaw !== null && amountRaw !== "") {
    const n = Math.round(Number(amountRaw));
    if (!Number.isNaN(n) && n >= 500 && n <= 5000) {
      patch.loanAmount = n;
    }
  }
  return Object.keys(patch).length ? patch : null;
}

type Route =
  | "landing"
  | "signin"
  | "application"
  | "approval"
  | "dashboard"
  | "esign"
  | "success"
  | "contact";

const PHONE = "833-889-1294";

export default function App() {
  const wp = getWpApply();
  const [route, setRoute] = useState<Route>(wp ? "application" : "landing");
  const [help, setHelp] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);

  const [appData, setAppData] = useState<ApplicationData>(initialApp);
  const [appStep, setAppStep] = useState(0);

  const [esign, setEsign] = useState<EsignState>(initialEsignState);
  const [esignStep, setEsignStep] = useState(0);

  const [dashState, setDashState] = useState<DashboardState>(
    "application_incomplete"
  );

  const [submittingApp, setSubmittingApp] = useState(false);
  const [submitAppError, setSubmitAppError] = useState<string | null>(null);
  const [showLongWait, setShowLongWait] = useState(false);

  const setApp = (patch: Partial<ApplicationData>) =>
    setAppData((d) => ({ ...d, ...patch }));
  const setEs = (patch: Partial<EsignState>) =>
    setEsign((s) => ({ ...s, ...patch }));

  useEffect(() => {
    if (!getWpApply()) return;
    const pre = readApplyPrefillFromSearch();
    if (pre) {
      setAppData((d) => ({ ...d, ...pre }));
    }
  }, []);

  const goto = (r: Route) => {
    setRoute(r);
    window.scrollTo({ top: 0 });
  };

  // ----- Application flow handlers -----
  const appNext = () => {
    if (!isAppStepValid(appStep, appData).ok) return;
    setAppStep((i) => Math.min(i + 1, APP_STEPS.length - 1));
    window.scrollTo({ top: 0 });
  };
  const appBack = () => {
    if (wp) {
      if (appStep === 0) return;
      setAppStep((i) => i - 1);
      return;
    }
    if (appStep === 0) return goto("landing");
    setAppStep((i) => i - 1);
  };
  const appSubmit = async () => {
    const w = getWpApply();
    if (!w) {
      goto("approval");
      return;
    }
    setSubmitAppError(null);
    setSubmittingApp(true);
    setShowLongWait(false);
    const longWaitTimer = window.setTimeout(() => setShowLongWait(true), 10000);
    const timeoutMs = w.requestTimeoutMs ?? 240000;
    const abortController = new AbortController();
    const abortTimer = window.setTimeout(() => abortController.abort(), timeoutMs);
    try {
      const fd = new FormData();
      fd.append("action", "wptran_submit_express_application");
      fd.append("nonce", w.nonce);
      fd.append("client_id", w.clientId);
      fd.append("payload", JSON.stringify(appData));
      const res = await fetch(w.ajaxUrl, {
        method: "POST",
        body: fd,
        credentials: "same-origin",
        signal: abortController.signal,
      });
      let json: {
        success?: boolean;
        data?: { redirect?: string; message?: string };
      };
      try {
        json = (await res.json()) as typeof json;
      } catch {
        setSubmitAppError(
          !res.ok
            ? `Server error (${res.status}). Please try again.`
            : w.strings?.network || "Invalid response from server."
        );
        return;
      }
      if (!res.ok) {
        const msg =
          (json.data && json.data.message) ||
          `Request failed (${res.status}). Please try again.`;
        setSubmitAppError(msg);
        return;
      }
      if (json.success && json.data && json.data.redirect) {
        window.location.href = json.data.redirect;
        return;
      }
      const msg =
        (json.data && json.data.message) ||
        w.strings?.genericError ||
        "Something went wrong.";
      setSubmitAppError(msg);
    } catch (e: unknown) {
      const aborted =
        (e instanceof DOMException && e.name === "AbortError") ||
        (e instanceof Error && e.name === "AbortError");
      if (aborted) {
        setSubmitAppError(
          w.strings?.timeout ||
            "The request timed out. Please try again."
        );
        return;
      }
      setSubmitAppError(w.strings?.network || "Network error. Please try again.");
    } finally {
      window.clearTimeout(abortTimer);
      window.clearTimeout(longWaitTimer);
      setSubmittingApp(false);
      setShowLongWait(false);
    }
  };

  // ----- eSign flow handlers -----
  const esValidity = isEsignStepValid(esignStep, esign);
  const esIsLast = esignStep === STEP_TITLES.length - 1;
  const esNext = () => {
    if (!esValidity.ok) return;
    if (esIsLast) {
      setDashState("verification_required");
      goto("success");
      return;
    }
    setEsignStep((i) => i + 1);
    window.scrollTo({ top: 0 });
  };
  const esBack = () => {
    if (esignStep === 0) return goto("approval");
    setEsignStep((i) => i - 1);
  };

  const EsView = [
    ConsentStep,
    PaymentStep,
    CallPreferenceStep,
    MilitaryStep,
    AgreementStep,
    SignatureStep,
    ReviewStep,
  ][esignStep];

  return (
    <AppShell
      embedded={!!wp}
      onHelp={
        wp
          ? undefined
          : ["application", "esign", "approval"].includes(route)
            ? () => setHelp(true)
            : undefined
      }
      onMenu={wp ? undefined : () => setMenuOpen(true)}
    >
      {route === "landing" && (
        <Landing
          onApply={() => {
            setAppStep(0);
            goto("application");
          }}
          onSignIn={() => goto("signin")}
        />
      )}

      {route === "signin" && (
        <SignIn
          onBack={() => goto("landing")}
          onSuccess={() => {
            setDashState("verification_required");
            goto("dashboard");
          }}
        />
      )}

      {route === "application" && (
        <>
          {submitAppError && (
            <div className="px-4 pt-3 max-w-5xl 2xl:max-w-6xl lg:mx-auto">
              <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[length:var(--wptran-text-body)] text-red-800">
                {submitAppError}
              </div>
            </div>
          )}
          <Application
            data={appData}
            set={setApp}
            stepIdx={appStep}
            onNext={appNext}
            onBack={appBack}
            onSubmit={appSubmit}
            embeddedHelp={!!wp}
            onEmbeddedHelp={() => setHelp(true)}
          />
          {submittingApp && (
            <div className="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 p-6">
              <div className="max-w-sm rounded-xl bg-white p-6 shadow-lg text-center space-y-4">
                <div className="text-slate-900 font-medium text-[length:var(--wptran-text-body)]">
                  Processing your application
                </div>
                <div className="h-8 w-8 border-2 border-primary border-t-transparent rounded-full animate-spin mx-auto" />
                {showLongWait && (
                  <p className="text-[length:var(--wptran-text-body)] text-slate-600">
                    {wp?.strings?.stillWorking ||
                      "Still working — this can take up to a minute."}
                  </p>
                )}
              </div>
            </div>
          )}
        </>
      )}

      {route === "approval" && (
        <Approval
          amount={appData.loanAmount}
          onContinue={() => {
            setEsignStep(0);
            goto("esign");
          }}
        />
      )}

      {route === "esign" && (
        <>
          <StatusHeader status="In Progress · eSigning loan documents" />
          <StepperProgress steps={STEP_TITLES} currentIndex={esignStep} />
          <div className="px-4 lg:px-8 pt-3 max-w-2xl lg:mx-auto">
            <Button
              variant="ghost"
              size="sm"
              onClick={esBack}
              className="-ml-2 text-slate-600"
            >
              <ChevronLeft className="size-4 mr-1" />
              Back
            </Button>
          </div>
          <main className="flex-1">
            <EsView state={esign} set={setEs} />
          </main>
          <StickyCTA
            label={
              esIsLast
                ? "Submit eSignature"
                : esignStep === 5
                ? "Review"
                : "Continue"
            }
            onClick={esNext}
            disabled={!esValidity.ok}
            disabledHint={esValidity.hint}
            helper={
              <span>
                Need help?{" "}
                <button
                  className="underline"
                  onClick={() => setHelp(true)}
                >
                  Get support
                </button>
              </span>
            }
          />
        </>
      )}

      {route === "success" && (
        <>
          <StatusHeader
            status="Verification Required"
            subtitle="Your loan is not finalized until your verification call is complete."
          />
          <SuccessScreen callPreference={esign.callPreference} />
        </>
      )}

      {route === "dashboard" && (
        <Dashboard
          state={dashState}
          loanAmount={appData.loanAmount}
          onPrimary={() => {
            if (dashState === "application_incomplete") goto("application");
            else if (dashState === "active") {
              /* placeholder: payments */
            }
          }}
          onPayments={() => {}}
          onLoanDetails={() => {}}
        />
      )}

      {route === "contact" && (
        <Contact
          onBack={() => goto("application")}
          onResume={() => goto("application")}
        />
      )}

      <HelpDrawer
        open={help}
        onOpenChange={setHelp}
        onContact={() => goto("contact")}
      />

      {!wp && (
        <NavigationMenu
          open={menuOpen}
          onOpenChange={setMenuOpen}
          currentRoute={route}
          onNavigate={goto}
          onDashStateChange={setDashState}
        />
      )}
    </AppShell>
  );
}
