import { ReactNode } from "react";
import {
  Drawer,
  DrawerContent,
  DrawerHeader,
  DrawerTitle,
  DrawerTrigger,
  DrawerFooter,
  DrawerClose,
} from "./ui/drawer";
import { Button } from "./ui/button";
import { ScrollArea } from "./ui/scroll-area";

interface LegalDrawerProps {
  triggerLabel: string;
  title: string;
  body: ReactNode;
  onAgree?: () => void;
  agreeLabel?: string;
}

export function LegalDrawer({
  triggerLabel,
  title,
  body,
  onAgree,
  agreeLabel = "Agree",
}: LegalDrawerProps) {
  return (
    <Drawer>
      <DrawerTrigger asChild>
        <button
          type="button"
          className="text-primary underline underline-offset-2 text-[length:var(--wptran-text-meta)]"
        >
          {triggerLabel}
        </button>
      </DrawerTrigger>
      <DrawerContent>
        <DrawerHeader>
          <DrawerTitle>{title}</DrawerTitle>
        </DrawerHeader>
        <ScrollArea className="px-4 max-h-[60vh]">
          <div className="text-[length:var(--wptran-text-body)] text-slate-700 space-y-3 pb-4">{body}</div>
        </ScrollArea>
        <DrawerFooter className="flex-row gap-2">
          <DrawerClose asChild>
            <Button variant="outline" className="flex-1">
              Close
            </Button>
          </DrawerClose>
          {onAgree && (
            <DrawerClose asChild>
              <Button
                onClick={onAgree}
                className="flex-1 bg-primary text-primary-foreground hover:bg-primary/90 [&_svg]:text-primary-foreground"
              >
                {agreeLabel}
              </Button>
            </DrawerClose>
          )}
        </DrawerFooter>
      </DrawerContent>
    </Drawer>
  );
}
