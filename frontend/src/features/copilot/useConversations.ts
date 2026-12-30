import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { useAccount } from '../../state/session-context'

/** The person's own conversations, latest activity first. */
export function useConversations() {
  const { auth, scope } = useAccount()

  return useInfiniteQuery({
    queryKey: [scope, 'conversations', 'list'],
    queryFn: ({ pageParam }) => api.conversations(auth, { page: pageParam, per_page: 30 }),
    initialPageParam: 1,
    getNextPageParam: ({ meta }) => (meta.current_page < meta.last_page ? meta.current_page + 1 : undefined),
    // A conversation can move between pages while they are read, so keep each one once.
    select: ({ pages }) => [...new Map(pages.flatMap(({ data }) => data).map((conversation) => [conversation.id, conversation])).values()],
  })
}

export function useConversation(id: number | null) {
  const { auth, scope } = useAccount()

  return useQuery({
    queryKey: [scope, 'conversations', id],
    queryFn: () => api.conversation(auth, id!),
    enabled: id !== null,
  })
}
