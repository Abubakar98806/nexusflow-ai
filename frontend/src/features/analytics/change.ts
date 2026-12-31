import type { Change } from '../../components/StatRow'

interface Comparison {
  /** Rates are compared in points, everything else in percent. */
  isRate?: boolean
  isLowerBetter?: boolean
  since: string
}

/** Smaller moves of a rate are chance, not a trend. */
const STEADY_POINTS = 1

/** How a figure moved since the previous period; null when there is nothing to compare or it stayed about the same. */
export function changeSince(current: number | null, previous: number | null, { isRate = false, isLowerBetter = false, since }: Comparison): Change | null {
  if (current === null || previous === null || (!isRate && previous === 0)) {
    return null
  }

  const amount = isRate ? Math.round((current - previous) * 10) / 10 : Math.round(((current - previous) / previous) * 100)

  return amount === 0 || (isRate && Math.abs(amount) < STEADY_POINTS) ? null : { amount, unit: isRate ? ' pts' : '%', isGood: amount > 0 !== isLowerBetter, since }
}
