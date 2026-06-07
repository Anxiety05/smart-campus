import * as React from "react"
import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const buttonVariants = cva(
  "inline-flex items-center justify-center whitespace-nowrap rounded-full text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-black focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50",
  {
    variants: {
      variant: {
        default: "bg-black text-white hover:bg-zinc-700",
        destructive: "bg-red-600 text-white hover:bg-red-700",
        outline: "border border-black bg-white text-black hover:bg-zinc-100",
        secondary: "bg-zinc-200 text-black hover:bg-zinc-300",
        ghost: "bg-transparent text-black hover:bg-zinc-100",
        link: "text-black underline-offset-4 hover:underline",
        "primary-pill": "bg-black text-white hover:bg-zinc-700",
        "outline-on-dark": "border-2 border-white bg-black text-white hover:bg-white hover:text-black",
        "outline-on-light": "border border-black bg-white text-black hover:bg-zinc-100",
        "aloe-pill": "bg-[#c1fbd4] text-black hover:bg-[#aef6c5]",
        "ghost-pill": "bg-transparent text-black hover:bg-zinc-100",
      },
      size: {
        default: "h-11 px-5 py-2",
        sm: "h-9 px-4",
        lg: "h-12 px-7",
        icon: "h-10 w-10",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)

export interface ButtonProps
  extends React.ButtonHTMLAttributes<HTMLButtonElement>,
    VariantProps<typeof buttonVariants> {
  asChild?: boolean
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
  ({ className, variant, size, asChild = false, ...props }, ref) => {
    const Comp = asChild ? Slot : "button"
    return (
      <Comp
        className={cn(buttonVariants({ variant, size, className }))}
        ref={ref}
        {...props}
      />
    )
  },
)
Button.displayName = "Button"

export { Button, buttonVariants }
