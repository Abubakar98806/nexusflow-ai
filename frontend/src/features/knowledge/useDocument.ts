import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

/** A document with the text of its passages. */
export function useDocument(id: number) {
  const { auth, scope } = useAccount()

  return useQuery({
    queryKey: [scope, 'knowledge', id],
    queryFn: () => api.document(auth, id),
  })
}
