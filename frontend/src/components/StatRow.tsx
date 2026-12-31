import { ArrowDown, ArrowUp } from 'lucide-react'
import type { ReactNode } from 'react'
import { cn } from '../lib/cn'

export interface Stat {
  label: string
  value: ReactNode
  detail?: ReactNode
  change?: Change | null
}

/** How a figure moved since the previous period. */
export interface Change {
  amount: number
  unit: '%' | ' pts'
  isGood: boolean
  since: string
}

/** Headline figures side by side in one panel. */
export function StatRow({ stats }: { stats: Stat[] }) {
  return (
    <dl className="grid gap-px overflow-hidden rounded-xl border border-line bg-line grid-cols-2 xl:grid-cols-4">
      {stats.map(({ label, value, detail, change }) => (
        <div key={label} className="bg-surface px-4 py-4 sm:px-5">
          <dt className="text-[0.8125rem] text-ink-2">{label}</dt>
          <dd className="mt-1.5 flex items-center justify-between gap-2">
            <span className="text-[1.75rem] leading-none font-semibold tracking-tight">{value}</span>
            {change && <ChangeBadge change={change} />}
          </dd>
          {detail && <dd className="mt-2 text-[0.8125rem] text-ink-3">{detail}</dd>}
        </div>
      ))}
    </dl>
  )
}

function ChangeBadge({ change: { amount, unit, isGood, since } }: { change: Change }) {
  const Arrow = amount > 0 ? ArrowUp : ArrowDown
  const size = `${Math.abs(amount)}${unit}`

  return (
    <span
      title={`${amount > 0 ? 'Up' : 'Down'} ${size} since ${since}`}
      className={cn('inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 text-xs font-medium whitespace-nowrap', isGood ? 'bg-good-soft text-good' : 'bg-bad-soft text-bad')}
    >
      <Arrow className="size-3" strokeWidth={2.5} aria-hidden />
      <span className="sr-only">{amount > 0 ? 'Up' : 'Down'}</span> {size}
      <span className="sr-only"> since {since}</span>
    </span>
  )
}
