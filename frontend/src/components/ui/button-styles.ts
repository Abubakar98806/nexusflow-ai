import { cn } from '../../lib/cn'

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger'
export type ButtonSize = 'sm' | 'md' | 'lg'

const VARIANTS: Record<ButtonVariant, string> = {
  primary: 'bg-ink text-white hover:bg-[#2a313b] disabled:bg-ink/35',
  secondary: 'border border-line-2 bg-surface text-ink hover:bg-plane disabled:text-ink-3 disabled:hover:bg-surface',
  ghost: 'text-ink-2 hover:bg-ink/5 hover:text-ink disabled:text-ink-3 disabled:hover:bg-transparent',
  danger: 'bg-bad text-white hover:bg-[#9c1d23] disabled:bg-bad/40',
}

const SIZES: Record<ButtonSize, string> = {
  sm: 'h-8 gap-1.5 px-3 text-[0.8125rem]',
  md: 'h-9 gap-2 px-3.5 text-sm',
  lg: 'h-11 gap-2 px-5 text-[0.9375rem]',
}

export const buttonClass = (variant: ButtonVariant = 'primary', size: ButtonSize = 'md', extra?: string) =>
  cn(
    'inline-flex shrink-0 items-center justify-center rounded-lg font-medium whitespace-nowrap transition-colors disabled:cursor-not-allowed',
    VARIANTS[variant],
    SIZES[size],
    extra,
  )
