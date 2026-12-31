import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField, TextArea, TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { humanize } from '../../lib/format'
import type { Lead } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { LEAD_SOURCES } from './lead-labels'
import { useLeadChanges } from './useLeadChanges'

const EMPTY = { name: '', email: '', company: '', job_title: '', company_size: '', source: 'website', deal_value: '', message: '' }

export function AddLeadDialog({ onClose, onAdded }: { onClose: () => void; onAdded: (lead: Lead) => void }) {
  const { auth } = useAccount()
  const toast = useToast()
  const refresh = useLeadChanges()
  const [form, setForm] = useState(EMPTY)

  const add = useMutation({
    mutationFn: () =>
      api.addLead(auth, {
        ...form,
        job_title: form.job_title || null,
        company_size: form.company_size ? Number(form.company_size) : null,
        deal_value: form.deal_value ? Number(form.deal_value) : null,
        message: form.message || null,
      }),
    onSuccess: (lead) => {
      refresh()
      toast({ tone: 'good', title: 'Lead added', detail: `${lead.name} scores ${lead.score} out of 100.` })
      onAdded(lead)
    },
  })
  const errors = add.error instanceof ApiError && add.error.status === 422 ? add.error : null
  const field = (name: keyof typeof EMPTY) => ({
    value: form[name],
    onChange: (event: { target: { value: string } }) => setForm({ ...form, [name]: event.target.value }),
    error: errors?.field(name),
  })

  return (
    <Dialog
      kind="drawer"
      title="Add lead"
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" form="add-lead" busy={add.isPending}>
            Add lead
          </Button>
        </>
      }
    >
      <form
        id="add-lead"
        onSubmit={(event: FormEvent) => {
          event.preventDefault()
          add.mutate()
        }}
        className="space-y-4"
      >
        {add.error && !errors && <InlineError error={add.error} />}
        <TextField label="Name" required autoFocus maxLength={120} {...field('name')} />
        <TextField label="Email" type="email" required maxLength={255} {...field('email')} />
        <div className="grid grid-cols-2 gap-4">
          <TextField label="Company" required maxLength={160} {...field('company')} />
          <TextField label="Job title" maxLength={120} {...field('job_title')} />
          <TextField label="People in the company" type="number" min={1} {...field('company_size')} />
          <TextField label="Deal value (USD)" type="number" min={0} step="0.01" {...field('deal_value')} />
        </div>
        <SelectField label="Source" {...field('source')}>
          {LEAD_SOURCES.map((source) => (
            <option key={source} value={source}>
              {humanize(source)}
            </option>
          ))}
        </SelectField>
        <TextArea label="What they wrote" rows={5} maxLength={5000} hint="Sentiment, intent and most of the score come from this text." {...field('message')} />
      </form>
    </Dialog>
  )
}
