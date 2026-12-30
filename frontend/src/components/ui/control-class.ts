import { cn } from '../../lib/cn'

export const controlClass = (invalid = false, extra?: string) =>
  cn(
    'w-full rounded-lg border bg-surface px-3 text-sm text-ink placeholder:text-ink-3 focus:outline-2 focus:outline-offset-0 disabled:cursor-not-allowed disabled:bg-plane disabled:text-ink-2',
    invalid ? 'border-bad focus:outline-bad' : 'border-line-2 focus:outline-accent',
    extra,
  )
