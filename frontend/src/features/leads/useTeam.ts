import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

/** Everyone in the workspace. The API shows it to the people who can assign leads. */
export function useTeam() {
  const { auth, scope, can, hasWorkspace } = useAccount()

  return useQuery({
    queryKey: [scope, 'team'],
    queryFn: () => api.team(auth),
    enabled: can.updateLeads && hasWorkspace,
  })
}
