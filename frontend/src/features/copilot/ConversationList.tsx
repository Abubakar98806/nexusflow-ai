import { CircleAlert } from 'lucide-react'
import { Button } from '../../components/ui/Button'
import { InlineError, Skeleton } from '../../components/ui/States'
import { cn } from '../../lib/cn'
import { formatDateTime } from '../../lib/format'
import { useConversations } from './useConversations'

export function ConversationList({ activeId, onOpen }: { activeId: number | null; onOpen: (id: number) => void }) {
  const { data: conversations, error, isPending, refetch, hasNextPage, fetchNextPage, isFetchingNextPage } = useConversations()

  if (isPending) {
    return (
      <div className="space-y-2">
        {[0, 1, 2, 3].map((row) => (
          <Skeleton key={row} className="h-12 w-full" />
        ))}
      </div>
    )
  }

  if (!conversations) {
    return (
      <div className="space-y-2">
        <InlineError error={error} />
        <Button variant="secondary" size="sm" onClick={() => void refetch()}>
          Try again
        </Button>
      </div>
    )
  }

  if (conversations.length === 0) {
    return <p className="px-2.5 py-2 text-[0.8125rem] text-ink-3">Your conversations are listed here.</p>
  }

  return (
    <>
      <ul className="space-y-0.5">
        {conversations.map(({ id, title, status, updated_at }) => (
          <li key={id}>
            <button
              type="button"
              aria-current={id === activeId || undefined}
              onClick={() => onOpen(id)}
              className={cn('flex w-full items-start gap-2 rounded-lg px-2.5 py-2 text-left text-sm', id === activeId ? 'bg-ink/6' : 'hover:bg-ink/4')}
            >
              <span className="min-w-0 flex-1">
                <span className="line-clamp-2 break-words">{title}</span>
                <span className="mt-0.5 block text-xs text-ink-3">{formatDateTime(updated_at)}</span>
              </span>
              {status === 'escalated' && <CircleAlert className="mt-0.5 size-3.5 shrink-0 text-warn" aria-label="Escalated" />}
            </button>
          </li>
        ))}
      </ul>
      {hasNextPage && (
        <Button variant="ghost" size="sm" className="mt-1 w-full" busy={isFetchingNextPage} onClick={() => void fetchNextPage()}>
          Show older
        </Button>
      )}
    </>
  )
}
