import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Trash2 } from 'lucide-react'
import { useState } from 'react'
import { PassageText } from '../../components/PassageText'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { EmptyState, ErrorState, InlineError, Loading } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { formatDate, formatNumber } from '../../lib/format'
import type { KnowledgeDocument } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { useDocument } from './useDocument'

interface DocumentDrawerProps {
  id: number
  /** The document as the list knows it, shown while its text loads. */
  listed?: KnowledgeDocument
  onClose: () => void
}

/** Document facts and the text of its passages, as the Copilot reads them. */
export function DocumentDrawer({ id, listed, onClose }: DocumentDrawerProps) {
  const { auth, scope, can, hasWorkspace } = useAccount()
  const toast = useToast()
  const queryClient = useQueryClient()
  const [isConfirming, setConfirming] = useState(false)
  const { data, error, refetch } = useDocument(id)
  const document = data ?? listed
  const isMissing = error instanceof ApiError && error.status === 404

  const remove = useMutation({
    mutationFn: () => api.deleteKnowledge(auth, id),
    onSuccess: () => {
      onClose()
      toast({ tone: 'good', title: 'Document deleted', detail: `The Copilot no longer answers from “${document?.title}”.` })
      // This drawer still shows the document while it closes, so its text is only marked as outdated.
      void queryClient.invalidateQueries({ queryKey: [scope, 'knowledge', id], refetchType: 'none' })
      void queryClient.invalidateQueries({ queryKey: [scope], predicate: ({ queryKey }) => queryKey[2] !== id })
    },
  })

  return (
    <Dialog
      kind="drawer"
      wide
      title={document?.title ?? 'Document'}
      onClose={onClose}
      footer={
        document &&
        !isMissing &&
        can.deleteKnowledge &&
        hasWorkspace &&
        (isConfirming ? (
          <>
            <p className="mr-auto text-sm">Delete this document for everyone?</p>
            <Button variant="secondary" onClick={() => setConfirming(false)}>
              Keep it
            </Button>
            <Button variant="danger" busy={remove.isPending} onClick={() => remove.mutate()}>
              Delete document
            </Button>
          </>
        ) : (
          <Button variant="ghost" className="mr-auto" onClick={() => setConfirming(true)}>
            <Trash2 className="size-4" aria-hidden /> Delete
          </Button>
        ))
      }
    >
      {isMissing ? (
        <EmptyState title="This document isn't here">It was deleted, or it belongs to another workspace.</EmptyState>
      ) : (
        <div className="space-y-6">
          {remove.error && <InlineError error={remove.error} />}
          {document && (
            <dl className="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
              {[
                ['Category', document.category],
                ['Tokens', formatNumber(document.token_count)],
                ['Added by', document.created_by?.name ?? '–'],
                ['Updated', formatDate(document.updated_at)],
              ].map(([label, value]) => (
                <div key={label}>
                  <dt className="text-[0.8125rem] text-ink-3">{label}</dt>
                  <dd className="mt-0.5 font-medium">{value}</dd>
                </div>
              ))}
            </dl>
          )}

          {data ? (
            <section>
              <h3 className="text-sm font-semibold">Passages</h3>
              <p className="mt-0.5 text-[0.8125rem] text-ink-3">The Copilot searches and quotes these {formatNumber(data.chunks.length)} pieces of the document.</p>
              <ol className="mt-3 space-y-2.5">
                {data.chunks.map(({ chunk_index, content }) => (
                  <li key={chunk_index} className="flex gap-3 rounded-lg border border-line p-4">
                    <span className="min-w-5 shrink-0 font-mono text-xs leading-5 text-ink-3">{chunk_index + 1}</span>
                    <div className="min-w-0 flex-1">
                      <PassageText text={content} />
                    </div>
                  </li>
                ))}
              </ol>
            </section>
          ) : error ? (
            <ErrorState error={error} onRetry={() => void refetch()} />
          ) : (
            <Loading label="Loading the text" />
          )}
        </div>
      )}
    </Dialog>
  )
}
