import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { formatDay, formatNumber } from '../../lib/format'
import { Legend, TooltipCard, type Series } from './chart-parts'
import { AXIS, barTopPath, GRID_COLOR, type BarShape } from './chart-style'

const GAP = 2

interface DailyBarsProps<Row extends { date: string }> {
  label: string
  rows: Row[]
  /** Bottom to top. */
  series: Series<Row>[]
  height?: number
}

/** One bar a day, stacked when there is more than one series. */
export function DailyBars<Row extends { date: string }>({ label, rows, series, height = 240 }: DailyBarsProps<Row>) {
  return (
    <figure aria-label={label}>
      {series.length > 1 && <Legend items={series} />}
      <ResponsiveContainer width="100%" height={height}>
        <BarChart data={rows} margin={{ top: 6, right: 0, bottom: 0, left: 0 }} barCategoryGap="22%">
          <CartesianGrid vertical={false} stroke={GRID_COLOR} />
          <XAxis dataKey="date" tickFormatter={formatDay} minTickGap={36} {...AXIS} axisLine={{ stroke: GRID_COLOR }} />
          <YAxis width={38} allowDecimals={false} tickFormatter={formatNumber} {...AXIS} />
          <Tooltip
            cursor={{ fill: '#12161c', fillOpacity: 0.04, stroke: 'none' }}
            isAnimationActive={false}
            content={({ active, payload }) => {
              const row = payload?.[0]?.payload as Row | undefined
              return active && row ? (
                <TooltipCard
                  title={formatDay(row.date)}
                  rows={[...series].reverse().map(({ key, label: name, color }) => ({ label: name, value: formatNumber(Number(row[key])), color }))}
                />
              ) : null
            }}
          />
          {series.map(({ key, color }, index) => (
            <Bar
              key={key}
              dataKey={(row: Row) => Number(row[key])}
              stackId="day"
              maxBarSize={24}
              fill={color}
              isAnimationActive={false}
              shape={(props: unknown) => {
                const { x, y, width, height: size, payload } = props as BarShape & { payload: Row }
                const hasAbove = series.slice(index + 1).some((other) => Number(payload[other.key]) > 0)
                // The surface shows through as a gap between stacked segments.
                const top = hasAbove ? y + GAP : y
                const visible = hasAbove ? size - GAP : size
                return visible > 0 ? <path d={barTopPath(x, top, width, visible, hasAbove ? 0 : 4)} fill={color} /> : <g />
              }}
            />
          ))}
        </BarChart>
      </ResponsiveContainer>
    </figure>
  )
}
