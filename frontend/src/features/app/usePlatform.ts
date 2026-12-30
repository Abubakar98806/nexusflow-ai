import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

/** Every workspace on the platform. Fetches only for a super admin. */
export function usePlatform() {
  const { auth, session } = useAccount()

  return useQuery({
    queryKey: ['platform', session.user.id],
    queryFn: async () => (await api.analytics({ ...auth, slug: null }, 30)).platform,
    enabled: session.user.role === 'super_admin',
  })
}
