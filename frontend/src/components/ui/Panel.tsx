import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

interface PanelProps {
  title?: ReactNode
  note?: ReactNode
  action?: ReactNode
  className?: string
  /** Set for tables, which bring their own padding. */
  flush?: boolean
  children: ReactNode
}

export function Panel({ title, note, action, className, flush = false, children }: PanelProps) {
  return (
    <section className={cn('min-w-0 rounded-xl border border-line bg-surface', className)}>
      {title && (
        <header className={cn('flex items-start justify-between gap-4 px-5 pt-4', flush && 'pb-4')}>
          <div className="min-w-0">
            <h2 className="text-sm font-semibold">{title}</h2>
            {note && <p className="mt-0.5 text-[0.8125rem] text-ink-3">{note}</p>}
          </div>
          {action}
        </header>
      )}
      <div className={flush ? undefined : 'px-5 pt-4 pb-5'}>{children}</div>
    </section>
  )
}
