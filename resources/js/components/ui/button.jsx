import * as React from "react";
import { Slot } from "@radix-ui/react-slot";
import { cva } from "class-variance-authority";

import { cn } from "@/lib/utils";

const buttonVariants = cva("inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg text-sm font-bold transition-[color,box-shadow] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive", {
    variants: {
        variant: {
            default: "bg-primary text-primary-foreground hover:bg-primary/90",
            destructive: "bg-destructive text-destructive-foreground hover:bg-destructive/90 focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40",
            outline: "border border-primary bg-card text-primary hover:bg-accent hover:text-accent-foreground",
            secondary: "bg-secondary text-secondary-foreground hover:bg-secondary/80",
            ghost: "hover:bg-accent hover:text-accent-foreground",
            onBlue: "bg-white text-breeze hover:bg-cloud",
            link: "text-primary underline-offset-4 hover:underline",
        },
        size: {
            default: "h-11 px-4 py-2",
            sm: "h-11 px-3 md:h-9",
            lg: "h-12 px-6",
            /** The full-height buttons on the core screens. */
            xl: "h-12 rounded-xl px-[18px] text-[15px] [&_svg:not([class*='size-'])]:size-5",
            icon: "size-11 md:size-9",
        },
    },
    defaultVariants: {
        variant: "default",
        size: "default",
    },
});

function Button({ className, variant, size, asChild = false, ...props }) {
    const Comp = asChild ? Slot : "button";

    return (<Comp data-slot="button" className={cn(buttonVariants({ variant, size, className }))} {...props}/>);
}

export { Button, buttonVariants };

