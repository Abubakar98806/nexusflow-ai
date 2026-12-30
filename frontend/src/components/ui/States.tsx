import { CircleAlert, LoaderCircle } from 'lucide-react'
import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { describeError } from '../../lib/errors'
import { Button } from './Button'

export function Loading({ label = 'Loading' }: { label?: string }) {
  return (
    <div role="status" className="grid min-h-60 place-items-center text-ink-3">
      <span className="flex items-center gap-2 text-sm">
        <LoaderCircle className="size-4 animate-spin" aria-hidden />
        {label}
      </span>
    </div>
  )
}

export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden className={cn('animate-pulse-soft rounded-md bg-ink/6', className)} />
}

export function ErrorState({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const { title, detail } = describeError(error)

  return (
    <div role="alert" className="grid min-h-60 place-items-center px-6 text-center">
      <div>
        <CircleAlert className="mx-auto size-5 text-bad" aria-hidden />
        <p className="mt-3 font-medium">{title}</p>
        <p className="mt-1 max-w-sm text-sm text-ink-2">{detail}</p>
        {onRetry && (
          <Button variant="secondary" size="sm" className="mt-4" onClick={onRetry}>
            Try again
          </Button>
        )}
      </div>
    </div>
  )
}

export function EmptyState({ title, children, action }: { title: string; children?: ReactNode; action?: ReactNode }) {
  return (
    <div className="grid min-h-60 place-items-center px-6 text-center">
      <div>
        <p className="font-medium">{title}</p>
        {children && <div className="mx-auto mt-1 max-w-sm text-sm text-ink-2">{children}</div>}
        {action && <div className="mt-4 flex justify-center">{action}</div>}
      </div>
    </div>
  )
}

export function InlineError({ error }: { error: unknown }) {
  const { title, detail } = describeError(error)

  return (
    <div role="alert" className="flex items-start gap-2.5 rounded-lg bg-bad-soft px-3 py-2.5 text-sm text-bad">
      <CircleAlert className="mt-0.5 size-4 shrink-0" aria-hidden />
      <p>
        <span className="font-medium">{title}.</span> {detail}
      </p>
    </div>
  )
}
