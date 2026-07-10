import { useState } from "react";
import { ChevronLeft, Lock } from "lucide-react";
import { Button } from "../ui/button";
import { Input } from "../ui/input";
import { Label } from "../ui/label";

export function SignIn({
  onBack,
  onSuccess,
}: {
  onBack: () => void;
  onSuccess: () => void;
}) {
  const [email, setEmail] = useState("");
  const [pw, setPw] = useState("");
  const [err, setErr] = useState<string | null>(null);

  const submit = () => {
    if (!email.includes("@")) return setErr("Enter a valid email address.");
    if (pw.length < 6) return setErr("Enter your password.");
    setErr(null);
    onSuccess();
  };

  return (
    <main className="flex-1 px-4 lg:px-8 py-5 lg:py-8 lg:max-w-xl lg:mx-auto space-y-5 lg:space-y-6">
      <Button
        variant="ghost"
        size="sm"
        onClick={onBack}
        className="-ml-2 text-slate-600 w-fit"
      >
        <ChevronLeft className="size-4 mr-1" />
        Back
      </Button>

      <div>
        <h1 className="text-slate-900">Sign in to continue</h1>
        <p className="text-slate-600 mt-1">
          Returning applicant? Sign in to resume your application or manage
          your account.
        </p>
      </div>

      <div className="space-y-3 lg:space-y-4">
        <div className="space-y-1.5">
          <Label htmlFor="em">Email</Label>
          <Input
            id="em"
            type="email"
            inputMode="email"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="h-12"
          />
        </div>
        <div className="space-y-1.5">
          <Label htmlFor="pw">Password</Label>
          <Input
            id="pw"
            type="password"
            autoComplete="current-password"
            value={pw}
            onChange={(e) => setPw(e.target.value)}
            className="h-12"
          />
        </div>
        {err && (
          <p className="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">
            {err}
          </p>
        )}
        <a
          href="#forgot"
          className="block text-sm text-primary underline underline-offset-4"
        >
          Forgot password?
        </a>
      </div>

      <Button
        size="lg"
        onClick={submit}
        className="w-full h-12 lg:h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
      >
        Continue
      </Button>

      <p className="text-xs text-slate-500 flex items-center gap-1.5">
        <Lock className="size-3.5" />
        Encrypted sign-in. We will never share your password.
      </p>
    </main>
  );
}
