import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

export function useWorkflows() {
  const { auth, scope } = useAccount()

  return useQuery({ queryKey: [scope, 'workflows'], queryFn: () => api.workflows(auth) })
}
