import { Play } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField, TextArea, TextField } from '../../components/ui/Field'
import { humanize } from '../../lib/format'
import { useAllLeads } from '../leads/useAllLeads'

interface RunDialogProps {
  name: string
  fields: string[]
  /** The data of the last run, offered as a starting point. */
  previous: Record<string, unknown>
  hasUnsavedChanges: boolean
  isBusy: boolean
  onClose: () => void
  onRun: (payload: Record<string, unknown>) => void
}

const asText = (value: unknown) => (value === undefined || value === null ? '' : typeof value === 'object' ? JSON.stringify(value) : String(value))

export function RunDialog({ name, fields, previous, hasUnsavedChanges, isBusy, onClose, onRun }: RunDialogProps) {
  const leads = useAllLeads(fields.includes('lead_id'))
  const [values, setValues] = useState<Record<string, string>>(() => Object.fromEntries(fields.map((field) => [field, asText(previous[field])])))
  const [extra, setExtra] = useState('')
  const [extraProblem, setExtraProblem] = useState<string>()
  const set = (field: string, value: string) => setValues({ ...values, [field]: value })

  const submit = (event: FormEvent) => {
    event.preventDefault()
    let more: unknown
    try {
      more = extra.trim() ? JSON.parse(extra) : {}
    } catch {
      setExtraProblem('This is not valid JSON.')
      return
    }
    if (typeof more !== 'object' || more === null || Array.isArray(more)) {
      setExtraProblem('Use a JSON object, for example {"region": "EU"}.')
      return
    }
    const payload = Object.fromEntries(Object.entries(values).map(([field, value]) => [field, field === 'lead_id' ? Number(value) : value]))
    onRun({ ...more, ...payload })
  }

  const leadRows = leads.data?.data ?? []

  return (
    <Dialog
      kind="modal"
      title={`Run ${name}`}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" form="run-form" busy={isBusy}>
            {!isBusy && <Play className="size-4" aria-hidden />} {hasUnsavedChanges ? 'Save and run' : 'Run now'}
          </Button>
        </>
      }
    >
      <form id="run-form" onSubmit={submit} className="space-y-4">
        <p className="text-sm text-ink-2">A run does the real thing: it can change leads, email your team and call other systems.</p>
        {fields.map((field) =>
          field === 'lead_id' ? (
            <SelectField
              key={field}
              label="Lead"
              required
              value={leadRows.some(({ id }) => String(id) === values[field]) ? values[field] : ''}
              onChange={(event) => set(field, event.target.value)}
              error={leads.isError ? 'The leads could not be loaded. Close this and try again.' : undefined}
            >
              <option value="">{leads.isPending ? 'Loading leads' : 'Choose a lead'}</option>
              {leadRows.map((lead) => (
                <option key={lead.id} value={lead.id}>
                  {lead.name}, {lead.company} (score {lead.score})
                </option>
              ))}
            </SelectField>
          ) : /message|text|question|body|description/.test(field) ? (
            <TextArea key={field} label={humanize(field)} required rows={3} value={values[field]} onChange={(event) => set(field, event.target.value)} />
          ) : (
            <TextField key={field} label={humanize(field)} required value={values[field]} onChange={(event) => set(field, event.target.value)} />
          ),
        )}
        <details>
          <summary className="text-[0.8125rem] font-medium text-accent">Add more data as JSON</summary>
          <div className="mt-3">
            <TextArea
              label="Extra data"
              rows={3}
              className="font-mono text-[0.8125rem]"
              value={extra}
              onChange={(event) => {
                setExtra(event.target.value)
                setExtraProblem(undefined)
              }}
              error={extraProblem}
            />
          </div>
        </details>
      </form>
    </Dialog>
  )
}
