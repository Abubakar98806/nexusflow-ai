import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

const REFRESH_MS = 8_000

/** The latest runs of a workflow. Refreshes while shown, because runs can start by themselves. */
export function useRuns(workflowId: number | null, isShown: boolean) {
  const { auth, scope } = useAccount()
  const queryClient = useQueryClient()

  const runs = useQuery({
    queryKey: [scope, 'workflows', workflowId, 'runs'],
    queryFn: () => api.workflowRuns(auth, workflowId!),
    enabled: isShown && workflowId !== null,
    refetchInterval: REFRESH_MS,
  })

  // The list of workflows also says how often and when each one ran.
  const latestId = runs.data?.data[0]?.id
  useEffect(() => {
    if (latestId !== undefined) {
      void queryClient.invalidateQueries({ queryKey: [scope, 'workflows'], exact: true })
    }
  }, [latestId, queryClient, scope])

  return runs
}
