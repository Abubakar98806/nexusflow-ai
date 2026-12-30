import { formatNumber } from '../../lib/format'

interface RankBarsProps {
  label: string
  rows: Array<{ label: string; value: number }>
  format?: (value: number) => string
}

/** Horizontal bars, labelled directly, so no axis or tooltip is needed to read them. */
export function RankBars({ label, rows, format = formatNumber }: RankBarsProps) {
  const highest = Math.max(1, ...rows.map(({ value }) => value))

  return (
    <dl aria-label={label} className="grid grid-cols-[auto_1fr_auto] items-center gap-x-3 gap-y-2.5 text-sm">
      {rows.map((row) => (
        <div key={row.label} className="contents">
          <dt className="text-ink-2">{row.label}</dt>
          <dd aria-hidden className="h-3.5">
            {row.value > 0 && <span className="block h-full min-w-1 rounded-r bg-series-1" style={{ width: `${(row.value / highest) * 100}%` }} />}
          </dd>
          <dd className="text-right tabular-nums">{format(row.value)}</dd>
        </div>
      ))}
    </dl>
  )
}
