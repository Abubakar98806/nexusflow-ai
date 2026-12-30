export const GRID_COLOR = '#e7e7e7'

export const AXIS = {
  tickLine: false,
  axisLine: false,
  tick: { fontSize: 12, fill: '#687180' },
  tickMargin: 8,
} as const

export interface BarShape {
  x: number
  y: number
  width: number
  height: number
}

/** A bar with a square base and rounded top corners. */
export function barTopPath(x: number, y: number, width: number, height: number, radius: number) {
  const r = Math.min(radius, width / 2, height)
  return `M${x},${y + height}V${y + r}Q${x},${y} ${x + r},${y}H${x + width - r}Q${x + width},${y} ${x + width},${y + r}V${y + height}Z`
}
