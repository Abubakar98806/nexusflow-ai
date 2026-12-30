import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

export function useDocuments(params: { search?: string; category?: string; page?: number; per_page?: number } = { per_page: 100 }) {
  const { auth, scope } = useAccount()

  return useQuery({
    queryKey: [scope, 'knowledge', params],
    queryFn: () => api.knowledge(auth, params),
    placeholderData: keepPreviousData,
  })
}
