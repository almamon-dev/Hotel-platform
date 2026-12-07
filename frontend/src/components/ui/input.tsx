import * as React from "react";
import { cn } from "@/lib/utils";

const Input = React.forwardRef<HTMLInputElement, React.ComponentProps<"input">>(
  ({ className, type, ...props }, ref) => {
    return (
      <input
        type={type}
        className={cn(
          "flex h-10 w-full rounded-[3px] border border-[#dce0e8] bg-transparent px-3 py-1.5 text-sm text-foreground shadow-none outline-none transition-colors placeholder:text-muted-foreground/75 focus:border-[#dce0e8] focus:bg-transparent focus:outline-none focus:ring-0 focus-visible:border-[#dce0e8] focus-visible:outline-none focus-visible:ring-0 disabled:cursor-not-allowed disabled:opacity-50",
          className,
        )}
        ref={ref}
        {...props}
      />
    );
  },
);
Input.displayName = "Input";

export { Input };
