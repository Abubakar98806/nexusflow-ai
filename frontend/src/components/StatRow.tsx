import type { ReactNode } from 'react'

export interface Stat {
  label: string
  value: ReactNode
  detail?: ReactNode
}

/** Headline figures side by side in one panel. */
export function StatRow({ stats }: { stats: Stat[] }) {
  return (
    <dl className="grid gap-px overflow-hidden rounded-xl border border-line bg-line grid-cols-2 xl:grid-cols-4">
      {stats.map(({ label, value, detail }) => (
        <div key={label} className="bg-surface px-4 py-4 sm:px-5">
          <dt className="text-[0.8125rem] text-ink-2">{label}</dt>
          <dd className="mt-1.5 text-[1.75rem] leading-none font-semibold tracking-tight">{value}</dd>
          {detail && <dd className="mt-2 text-[0.8125rem] text-ink-3">{detail}</dd>}
        </div>
      ))}
    </dl>
  )
}
