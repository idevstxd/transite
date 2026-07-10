import { useState } from "react";
import { Eye, EyeOff, KeyRound, ChevronDown } from "lucide-react";
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "./ui/collapsible";
import { Input } from "./ui/input";
import { Label } from "./ui/label";
import { Button } from "./ui/button";

export function PasswordModule({
  onCreated,
}: {
  onCreated?: () => void;
}) {
  const [pw, setPw] = useState("");
  const [confirm, setConfirm] = useState("");
  const [show, setShow] = useState(false);
  const [created, setCreated] = useState(false);

  const valid = pw.length >= 8 && pw === confirm;

  return (
    <Collapsible className="rounded-xl border border-slate-200 bg-white">
      <CollapsibleTrigger className="w-full flex items-center justify-between gap-3 p-4 text-left">
        <div className="flex items-center gap-3">
          <KeyRound className="size-5 text-slate-500" />
          <div>
            <div className="text-slate-900">
              Create an account password
            </div>
            <div className="text-xs text-slate-500 mt-0.5">
              Lets you manage your account later. Your loan still requires a
              verification call.
            </div>
          </div>
        </div>
        <ChevronDown className="size-4 text-slate-500 shrink-0" />
      </CollapsibleTrigger>
      <CollapsibleContent className="px-4 pb-4 space-y-3">
        {created ? (
          <div className="rounded-md bg-slate-50 border border-slate-200 px-3 py-2 text-sm text-slate-700">
            Password saved. Your loan still requires a verification call to be
            finalized.
          </div>
        ) : (
          <>
            <div className="space-y-2">
              <Label htmlFor="pw">Password</Label>
              <div className="relative">
                <Input
                  id="pw"
                  type={show ? "text" : "password"}
                  value={pw}
                  onChange={(e) => setPw(e.target.value)}
                  className="h-11 pr-10"
                  autoComplete="new-password"
                />
                <button
                  type="button"
                  onClick={() => setShow((v) => !v)}
                  className="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-slate-500"
                  aria-label={show ? "Hide password" : "Show password"}
                >
                  {show ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                </button>
              </div>
              <p className="text-xs text-slate-500">At least 8 characters.</p>
            </div>
            <div className="space-y-2">
              <Label htmlFor="pw2">Confirm password</Label>
              <Input
                id="pw2"
                type={show ? "text" : "password"}
                value={confirm}
                onChange={(e) => setConfirm(e.target.value)}
                className="h-11"
                autoComplete="new-password"
              />
              {confirm && pw !== confirm && (
                <p className="text-xs text-amber-700">Passwords don't match.</p>
              )}
            </div>
            <Button
              variant="outline"
              disabled={!valid}
              onClick={() => {
                setCreated(true);
                onCreated?.();
              }}
              className="w-full h-11"
            >
              Save password
            </Button>
          </>
        )}
      </CollapsibleContent>
    </Collapsible>
  );
}
