import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';

export { default as Button } from './Button.vue';

export const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*="size-"])]:size-4 shrink-0 outline-none focus-visible:ring-2 focus-visible:ring-primary/40 cursor-pointer',
    {
        variants: {
            variant: {
                default:
                    'bg-primary text-primary-foreground shadow-xs hover:bg-primary-dark active:scale-[0.99]',
                secondary:
                    'bg-secondary text-secondary-foreground border border-border hover:bg-muted',
                outline:
                    'border border-border bg-white text-foreground shadow-xs hover:bg-accent hover:text-primary-dark',
                ghost: 'text-foreground hover:bg-accent hover:text-primary-dark',
                destructive:
                    'bg-red-600 text-white shadow-xs hover:bg-red-700',
                link: 'text-primary underline-offset-4 hover:underline',
            },
            size: {
                default: 'h-11 px-4 py-2',
                sm: 'h-9 rounded-lg px-3 text-xs',
                lg: 'h-12 rounded-xl px-6 text-base',
                icon: 'size-10',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export type ButtonVariants = VariantProps<typeof buttonVariants>;
