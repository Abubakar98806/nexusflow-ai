import { Area, AreaChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { formatDay } from '../../lib/format'
import { TooltipCard } from './chart-parts'
import { AXIS, GRID_COLOR } from './chart-style'

interface DailyLineProps {
  label: string
  rows: Array<{ date: string; value: number | null }>
  format: (value: number) => string
  unit: string
  height?: number
  domain?: [number, number]
}

/** A single measure over time. Days without a value leave the line open. */
export function DailyLine({ label, rows, format, unit, height = 240, domain }: DailyLineProps) {
  return (
    <figure aria-label={label}>
      <ResponsiveContainer width="100%" height={height}>
        <AreaChart data={rows} margin={{ top: 6, right: 6, bottom: 0, left: 0 }}>
          <CartesianGrid vertical={false} stroke={GRID_COLOR} />
          <XAxis dataKey="date" tickFormatter={formatDay} minTickGap={36} {...AXIS} axisLine={{ stroke: GRID_COLOR }} />
          <YAxis width={56} tickFormatter={format} domain={domain ?? [0, 'auto']} allowDecimals={false} {...AXIS} />
          <Tooltip
            cursor={{ stroke: '#9aa2ad', strokeWidth: 1 }}
            isAnimationActive={false}
            content={({ active, payload }) => {
              const row = payload?.[0]?.payload as DailyLineProps['rows'][number] | undefined
              return active && row && row.value !== null ? (
                <TooltipCard title={formatDay(row.date)} rows={[{ label: unit, value: format(row.value), color: 'var(--color-series-1)' }]} />
              ) : null
            }}
          />
          <Area
            dataKey="value"
            type="linear"
            connectNulls
            stroke="var(--color-series-1)"
            strokeWidth={2}
            fill="var(--color-series-1)"
            fillOpacity={0.1}
            dot={false}
            activeDot={{ r: 4.5, stroke: '#fff', strokeWidth: 2 }}
            isAnimationActive={false}
          />
        </AreaChart>
      </ResponsiveContainer>
    </figure>
  )
}
