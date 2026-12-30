import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import type { DailyMetrics } from '../../lib/types'
import { useAccount } from '../../state/session-context'

export function useAnalytics(days: number) {
  const { auth, scope } = useAccount()

  return useQuery({
    queryKey: [scope, 'analytics', days],
    queryFn: () => api.analytics(auth, days),
    placeholderData: keepPreviousData,
  })
}

/** Splits each day's conversations by outcome; the API gives the total and the resolved share. */
export const byOutcome = (daily: DailyMetrics[]) =>
  daily.map(({ date, conversations, deflection_rate: rate }) => {
    const resolved = Math.round((conversations * (rate ?? 0)) / 100)
    return { date, resolved, escalated: conversations - resolved }
  })

export const OUTCOME_SERIES = [
  { key: 'resolved', label: 'Resolved by AI', color: 'var(--color-series-1)' },
  { key: 'escalated', label: 'Escalated to a person', color: 'var(--color-series-2)' },
] as const
