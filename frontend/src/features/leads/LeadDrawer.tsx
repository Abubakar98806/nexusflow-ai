import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField, TextArea, TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDateTime, formatNumber, humanize } from '../../lib/format'
import type { Lead, LeadPatch, LeadStatus } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { LEAD_STATUSES } from './lead-labels'
import { Sentiment } from './LeadParts'
import { useLeadChanges } from './useLeadChanges'
import { useTeam } from './useTeam'

const toForm = (lead: Lead) => ({
  status: lead.status as string,
  agent: String(lead.assigned_agent?.id ?? ''),
  dealValue: String(lead.deal_value),
  notes: lead.notes ?? '',
})

export function LeadDrawer({ lead, onClose, onSaved }: { lead: Lead; onClose: () => void; onSaved: (lead: Lead) => void }) {
  const { auth, can, hasWorkspace } = useAccount()
  const toast = useToast()
  const refresh = useLeadChanges()
  const team = useTeam()
  const [form, setForm] = useState(() => toForm(lead))
  const [shown, setShown] = useState(lead)
  // A workflow may have changed the lead meanwhile. Fields nobody touched follow it.
  if (shown !== lead) {
    const before = toForm(shown)
    const after = toForm(lead)
    setShown(lead)
    setForm(Object.fromEntries(Object.entries(form).map(([key, value]) => [key, value === before[key as keyof typeof before] ? after[key as keyof typeof after] : value])) as typeof form)
  }
  const canEdit = can.updateLeads && hasWorkspace
  const initial = toForm(lead)
  // Viewers don't get the team list, so whoever has the lead now is always offered.
  const assignees = (team.data ?? []).filter(({ role }) => role === 'admin' || role === 'agent')
  const current = lead.assigned_agent
  const agents = current && !assignees.some(({ id }) => id === current.id) ? [current, ...assignees] : assignees

  const changes: LeadPatch = {}
  if (form.status !== initial.status) changes.status = form.status as LeadStatus
  if (form.agent !== initial.agent) changes.assigned_agent_id = form.agent ? Number(form.agent) : null
  if (form.dealValue !== initial.dealValue) changes.deal_value = Number(form.dealValue || 0)
  if (form.notes !== initial.notes) changes.notes = form.notes || null
  const isChanged = Object.keys(changes).length > 0

  const save = useMutation({
    mutationFn: () => api.updateLead(auth, lead.id, changes),
    onSuccess: (updated) => {
      setForm(toForm(updated))
      onSaved(updated)
      toast({
        tone: 'good',
        title: 'Lead saved',
        detail: updated.score === lead.score ? undefined : `The score changed from ${lead.score} to ${updated.score}.`,
      })
      refresh()
    },
  })
  const errors = save.error instanceof ApiError && save.error.status === 422 ? save.error : null
  const submit = (event: FormEvent) => {
    event.preventDefault()
    save.mutate()
  }

  return (
    <Dialog
      kind="drawer"
      label={lead.name}
      title={
        <>
          <span className="block">{lead.name}</span>
          <span className="block text-sm font-normal text-ink-2">
            {[lead.job_title, lead.company].filter(Boolean).join(', ')}
          </span>
        </>
      }
      onClose={onClose}
      footer={
        canEdit && (
          <>
            <Button variant="secondary" onClick={onClose}>
              Close
            </Button>
            <Button type="submit" form="lead-form" busy={save.isPending} disabled={!isChanged}>
              Save changes
            </Button>
          </>
        )
      }
    >
      <div className="space-y-7">
        <section>
          <div className="flex items-end justify-between gap-4">
            <h3 className="text-sm font-semibold">Why this score</h3>
            <p className="text-3xl leading-none font-semibold tracking-tight">{lead.score}</p>
          </div>
          <dl className="mt-3 divide-y divide-line border-y border-line text-sm">
            {(lead.score_factors ?? []).map(({ label, points }) => (
              <div key={label} className="flex justify-between gap-4 py-2">
                <dt className="text-ink-2">{label}</dt>
                <dd className={cn('font-mono text-[0.8125rem]', points < 0 && 'text-bad')}>{points > 0 ? `+${points}` : `−${Math.abs(points)}`}</dd>
              </div>
            ))}
          </dl>
        </section>

        {lead.message && (
          <section>
            <h3 className="text-sm font-semibold">What they wrote</h3>
            <blockquote className="mt-2 rounded-lg bg-plane p-4 text-sm leading-relaxed break-words whitespace-pre-line">{lead.message}</blockquote>
            <p className="mt-2 flex items-center gap-4 text-[0.8125rem] text-ink-2">
              <Sentiment value={lead.sentiment} /> Intent: {lead.intent}
            </p>
          </section>
        )}

        <dl className="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
          {[
            ['Email', lead.email],
            ['Company size', lead.company_size ? `${formatNumber(lead.company_size)} people` : '–'],
            ['Source', humanize(lead.source)],
            ['Last activity', lead.last_activity_at ? formatDateTime(lead.last_activity_at) : '–'],
          ].map(([label, value]) => (
            <div key={label} className="min-w-0">
              <dt className="text-[0.8125rem] text-ink-3">{label}</dt>
              <dd className="mt-0.5 break-words">{value}</dd>
            </div>
          ))}
        </dl>

        <form id="lead-form" onSubmit={submit}>
          <fieldset disabled={!canEdit} className="space-y-4">
            {save.error && !errors && <InlineError error={save.error} />}
            <div className="grid grid-cols-2 gap-4">
              <SelectField label="Status" value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })} error={errors?.field('status')}>
                {LEAD_STATUSES.map((status) => (
                  <option key={status} value={status}>
                    {humanize(status)}
                  </option>
                ))}
              </SelectField>
              <SelectField
                label="Assigned to"
                value={form.agent}
                onChange={(event) => setForm({ ...form, agent: event.target.value })}
                error={errors?.field('assigned_agent_id')}
                hint={team.isError ? "Your team didn't load. Close this lead and open it again." : undefined}
              >
                <option value="">Nobody</option>
                {agents.map(({ id, name }) => (
                  <option key={id} value={id}>
                    {name}
                  </option>
                ))}
              </SelectField>
            </div>
            <TextField
              label="Deal value (USD)"
              type="number"
              min={0}
              step="0.01"
              value={form.dealValue}
              onChange={(event) => setForm({ ...form, dealValue: event.target.value })}
              hint={canEdit ? 'Changing this recalculates the score.' : undefined}
              error={errors?.field('deal_value')}
            />
            <TextArea label="Notes" rows={4} value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} error={errors?.field('notes')} />
          </fieldset>
          {can.updateLeads && !hasWorkspace && <p className="mt-3 text-[0.8125rem] text-ink-3">Choose this lead's workspace in the sidebar to edit it.</p>}
        </form>
      </div>
    </Dialog>
  )
}
