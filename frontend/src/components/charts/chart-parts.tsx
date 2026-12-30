import type { ReactNode } from 'react'

export interface Series<Row> {
  key: keyof Row & string
  label: string
  color: string
}

export function Legend({ items }: { items: Array<{ label: string; color: string }> }) {
  return (
    <ul className="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-[0.8125rem] text-ink-2">
      {items.map(({ label, color }) => (
        <li key={label} className="flex items-center gap-2">
          <span aria-hidden className="size-2.5 rounded-[3px]" style={{ background: color }} />
          {label}
        </li>
      ))}
    </ul>
  )
}

export function TooltipCard({ title, rows }: { title: ReactNode; rows: Array<{ label: string; value: string; color?: string }> }) {
  return (
    <div className="min-w-36 rounded-lg border border-line bg-surface px-3 py-2.5 text-[0.8125rem] shadow-pop">
      <p className="mb-1.5 text-ink-3">{title}</p>
      <ul className="space-y-1">
        {rows.map(({ label, value, color }) => (
          <li key={label} className="flex items-center gap-2">
            {color && <span aria-hidden className="h-0.5 w-3 rounded-full" style={{ background: color }} />}
            <span className="font-semibold">{value}</span>
            <span className="text-ink-2">{label}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}
