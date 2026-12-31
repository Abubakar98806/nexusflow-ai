import { useQueryClient } from '@tanstack/react-query'
import { useCallback } from 'react'
import { useAccount } from '../../state/session-context'

/** Workflows start after the API has answered, so what they change shows up a moment later. */
const WORKFLOW_MS = 1_500

/** Call after adding or changing a lead: refreshes everything that shows leads. */
export function useLeadChanges() {
  const { scope } = useAccount()
  const queryClient = useQueryClient()

  return useCallback(() => {
    const refresh = () => {
      for (const key of ['leads', 'analytics', 'workflows']) {
        void queryClient.invalidateQueries({ queryKey: [scope, key] })
      }
    }
    refresh()
    window.setTimeout(refresh, WORKFLOW_MS)
  }, [queryClient, scope])
}
