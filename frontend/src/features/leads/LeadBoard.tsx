import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../../lib/api'
import { cn } from '../../lib/cn'
import { describeError } from '../../lib/errors'
import { formatCompactMoney, formatMoney, humanize, initials } from '../../lib/format'
import type { Lead, LeadStatus, Paginated } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { LEAD_STATUSES } from './lead-labels'
import { ScoreChip, SentimentIcon } from './LeadParts'
import { useLeadChanges } from './useLeadChanges'

interface LeadBoardProps {
  leads: Lead[]
  /** Where the leads are cached, so a moved card stays where it was dropped. */
  queryKey: unknown[]
  onOpen: (lead: Lead) => void
}

/** One column per status. A card can be dragged to another column, or opened to change its status there. */
export function LeadBoard({ leads, queryKey, onOpen }: LeadBoardProps) {
  const { auth, can, hasWorkspace } = useAccount()
  const toast = useToast()
  const queryClient = useQueryClient()
  const refresh = useLeadChanges()
  const [over, setOver] = useState<LeadStatus | null>(null)
  const canMove = can.updateLeads && hasWorkspace

  const place = (id: number, change: Partial<Lead>) =>
    queryClient.setQueryData<Paginated<Lead>>(queryKey, (known) => known && { ...known, data: known.data.map((lead) => (lead.id === id ? { ...lead, ...change } : lead)) })

  const move = useMutation({
    mutationFn: ({ lead, status }: { lead: Lead; status: LeadStatus }) => api.updateLead(auth, lead.id, { status }),
    onMutate: async ({ lead, status }) => {
      await queryClient.cancelQueries({ queryKey })
      place(lead.id, { status })
    },
    onSuccess: refresh,
    onError: (error, { lead }) => {
      place(lead.id, { status: lead.status })
      const { title, detail } = describeError(error)
      toast({ tone: 'bad', title: `${lead.name} was not moved`, detail: detail || title })
    },
  })

  return (
    <div className="-mx-1 overflow-x-auto px-1 pb-2">
      <ul className="grid auto-cols-[minmax(11.25rem,1fr)] grid-flow-col items-start gap-2.5">
        {LEAD_STATUSES.map((status) => {
          const cards = leads.filter((lead) => lead.status === status)
          return (
            <li
              key={status}
              onDragOver={(event) => {
                if (canMove) {
                  event.preventDefault()
                  setOver(status)
                }
              }}
              onDragLeave={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
                  setOver(null)
                }
              }}
              onDrop={(event) => {
                event.preventDefault()
                setOver(null)
                const lead = leads.find(({ id }) => String(id) === event.dataTransfer.getData('text/plain'))
                if (lead && lead.status !== status) {
                  move.mutate({ lead, status })
                }
              }}
              className={cn('min-h-40 rounded-xl p-2 transition-colors', over === status ? 'bg-accent-soft ring-2 ring-accent/30' : 'bg-ink/4')}
            >
              <h2 className="flex items-baseline gap-1.5 px-1.5 pt-1 pb-2.5 text-[0.8125rem]">
                <span className="font-semibold">{humanize(status)}</span>
                <span className="text-ink-3">{cards.length}</span>
                <span className="ml-auto text-ink-2 tabular-nums">{formatCompactMoney(cards.reduce((sum, lead) => sum + lead.deal_value, 0))}</span>
              </h2>
              <ul className="space-y-2">
                {cards.map((lead) => (
                  <li key={lead.id}>
                    {/* A link, because browsers let people drag links but not buttons. */}
                    <a
                      href={`?lead=${lead.id}`}
                      draggable={canMove}
                      onDragStart={(event) => {
                        event.dataTransfer.setData('text/plain', String(lead.id))
                        event.dataTransfer.effectAllowed = 'move'
                      }}
                      onClick={(event) => {
                        event.preventDefault()
                        onOpen(lead)
                      }}
                      className="block rounded-lg border border-line bg-surface p-2.5 text-sm transition-[border-color,box-shadow] hover:border-line-2 hover:shadow-pop"
                    >
                      <span className="flex items-start justify-between gap-1.5">
                        <span className="min-w-0 truncate font-medium">{lead.name}</span>
                        <ScoreChip score={lead.score} />
                      </span>
                      <span className="block truncate text-xs text-ink-3">{lead.company}</span>
                      <span className="mt-2.5 flex items-center gap-2">
                        {lead.deal_value > 0 ? <span className="font-medium tabular-nums">{formatMoney(lead.deal_value)}</span> : <span className="text-ink-3">No value yet</span>}
                        <SentimentIcon value={lead.sentiment} />
                        {lead.assigned_agent && (
                          <span
                            title={`Assigned to ${lead.assigned_agent.name}`}
                            className="ml-auto grid size-6 place-items-center rounded-full bg-ink/8 text-[0.625rem] font-semibold text-ink-2"
                          >
                            {initials(lead.assigned_agent.name)}
                          </span>
                        )}
                      </span>
                    </a>
                  </li>
                ))}
              </ul>
            </li>
          )
        })}
      </ul>
    </div>
  )
}
