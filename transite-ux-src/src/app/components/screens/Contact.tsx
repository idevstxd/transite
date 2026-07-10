import { useState } from "react";
import { ArrowLeft, CheckCircle2 } from "lucide-react";
import { Button } from "../ui/button";
import { Input } from "../ui/input";
import { Label } from "../ui/label";
import { Textarea } from "../ui/textarea";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "../ui/select";
import { TappableRow } from "../TappableRow";

export function Contact({
  onBack,
  onResume,
}: {
  onBack: () => void;
  onResume: () => void;
}) {
  const [subject, setSubject] = useState<string>("new-application");
  const [message, setMessage] = useState("");
  const [name, setName] = useState("");
  const [contactBy, setContactBy] = useState<"email" | "phone">("email");
  const [submitted, setSubmitted] = useState(false);
  const [err, setErr] = useState<string | null>(null);

  const submit = () => {
    if (!name.trim()) return setErr("Enter your name.");
    if (message.trim().length < 10)
      return setErr("Message must be at least 10 characters.");
    setErr(null);
    setSubmitted(true);
  };

  if (submitted) {
    return (
      <main className="flex-1 px-4 lg:px-8 py-8 lg:py-12 lg:max-w-xl lg:mx-auto flex flex-col items-center text-center space-y-4 lg:space-y-5">
        <CheckCircle2 className="size-12 lg:size-14 text-primary" />
        <h1 className="text-slate-900">Message sent</h1>
        <p className="text-slate-600 lg:text-base">
          We'll respond within one business day. You can keep going with your
          application now.
        </p>
        <Button
          onClick={onResume}
          className="w-full h-12 lg:h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
        >
          Back to application
        </Button>
      </main>
    );
  }

  return (
    <main className="flex-1 px-4 lg:px-8 py-5 lg:py-8 lg:max-w-xl lg:mx-auto space-y-4 lg:space-y-5">
      <Button
        variant="ghost"
        size="sm"
        onClick={onBack}
        className="-ml-2 text-slate-600 w-fit"
      >
        <ArrowLeft className="size-4 mr-1" />
        Back
      </Button>

      <div>
        <h1 className="text-slate-900">Send a message</h1>
        <p className="text-slate-600 mt-1">
          We typically respond within one business day.
        </p>
      </div>

      {subject === "new-application" && (
        <div className="rounded-xl border border-primary/25 bg-primary/5/70 px-3 py-2 text-sm text-slate-900">
          We can help — but you can also continue your application now.
          <button
            onClick={onResume}
            className="underline underline-offset-4 ml-1"
          >
            Resume application
          </button>
        </div>
      )}

      <div className="space-y-3 lg:space-y-4">
        <div className="space-y-1.5">
          <Label>Subject</Label>
          <Select value={subject} onValueChange={setSubject}>
            <SelectTrigger className="h-12">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="new-application">New application</SelectItem>
              <SelectItem value="existing-loan">Existing loan</SelectItem>
              <SelectItem value="payments">Payments</SelectItem>
              <SelectItem value="other">Other</SelectItem>
            </SelectContent>
          </Select>
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="cname">Your name</Label>
          <Input
            id="cname"
            value={name}
            onChange={(e) => setName(e.target.value)}
            className="h-12"
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="msg">Message</Label>
          <Textarea
            id="msg"
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            rows={5}
            className="min-h-[120px]"
            placeholder="Tell us how we can help…"
          />
        </div>

        <div>
          <Label className="mb-2 block">How should we contact you?</Label>
          <div className="grid grid-cols-2 gap-2">
            <TappableRow
              variant="radio"
              selected={contactBy === "email"}
              onToggle={() => setContactBy("email")}
              title="Email"
            />
            <TappableRow
              variant="radio"
              selected={contactBy === "phone"}
              onToggle={() => setContactBy("phone")}
              title="Phone"
            />
          </div>
        </div>

        {err && (
          <p className="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">
            {err}
          </p>
        )}
      </div>

      <Button
        onClick={submit}
        size="lg"
        className="w-full h-12 lg:h-14 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
      >
        Send message
      </Button>
    </main>
  );
}
