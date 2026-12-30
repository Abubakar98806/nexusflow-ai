import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

/** The most recently active leads, for pickers. The API returns at most 100 per page. */
export function useAllLeads(enabled = true) {
  const { auth, scope } = useAccount()

  return useQuery({
    queryKey: [scope, 'leads', 'picker'],
    queryFn: () => api.leads(auth, { per_page: 100, sort: 'last_activity_at', direction: 'desc' }),
    enabled,
  })
}
