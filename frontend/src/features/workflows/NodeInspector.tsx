import { Trash2 } from 'lucide-react'
import { useState } from 'react'
import { Button } from '../../components/ui/Button'
import { SelectField, TextField } from '../../components/ui/Field'
import { humanize } from '../../lib/format'
import type { NodeConfig } from '../../lib/types'
import { LEAD_STATUSES } from '../leads/lead-labels'
import type { Placeholder, StepNode } from './graph'
import { NODE_KINDS, OPERATORS } from './node-catalog'
import { TemplateField } from './TemplateField'

interface NodeInspectorProps {
  node: StepNode
  placeholders: Placeholder[]
  /** Messages from the last save, by config field. */
  problems: Record<string, string>
  readOnly: boolean
  onChange: (data: Partial<StepNode['data']>) => void
  onDelete: () => void
}

export function NodeInspector({ node, placeholders, problems, readOnly, onChange, onDelete }: NodeInspectorProps) {
  const { kind, label, config } = node.data
  const set = (change: NodeConfig) => onChange({ config: { ...config, ...change } })
  const text = (field: string) => (config[field] === undefined || config[field] === null ? '' : String(config[field]))
  const template = (field: string, name: string, options: { rows?: number; hint?: string; maxLength?: number } = {}) => (
    <TemplateField label={name} value={text(field)} onChange={(value) => set({ [field]: value })} placeholders={placeholders} error={problems[field]} {...options} />
  )

  return (
    <fieldset disabled={readOnly} className="space-y-4">
      <div>
        <p className="text-sm font-semibold">{NODE_KINDS[kind].name}</p>
        <p className="text-[0.8125rem] text-ink-3">{NODE_KINDS[kind].about}</p>
      </div>

      <TextField label="Step name" maxLength={120} value={label} onChange={(event) => onChange({ label: event.target.value })} />

      {kind === 'trigger' && <RequiredFields value={config.required_fields} onChange={(required_fields) => set({ required_fields })} />}

      {kind === 'ai_answer' && template('question', 'Question', { rows: 2, hint: 'Answered only from this workspace’s documents.' })}

      {kind === 'ai_classify' && template('text', 'Text to read', { rows: 2 })}

      {kind === 'condition' && (
        <>
          {template('field', 'Value')}
          <SelectField label="Comparison" value={text('operator')} onChange={(event) => set({ operator: event.target.value })} error={problems.operator}>
            {Object.entries(OPERATORS).map(([value, name]) => (
              <option key={value} value={value}>
                {name}
              </option>
            ))}
          </SelectField>
          {!text('operator').endsWith('_empty') && (
            <TextField label="Compare with" value={text('value')} onChange={(event) => set({ value: typed(event.target.value) })} error={problems.value} />
          )}
          <p className="text-[0.8125rem] text-ink-3">The left connector is the yes path, the right one is the no path.</p>
        </>
      )}

      {kind === 'create_lead' && (
        <>
          {template('name', 'Name')}
          {template('email', 'Email', { hint: 'Someone who writes again keeps their lead and gets a new score.' })}
          {template('company', 'Company')}
          {template('job_title', 'Job title (optional)')}
          {template('message', 'Message', { rows: 2, hint: 'Sentiment, intent and score are read from this text.' })}
        </>
      )}

      {kind === 'assign_lead' && (
        <TextField
          label="Agent email (optional)"
          type="email"
          value={text('agent_email')}
          onChange={(event) => onChange({ config: event.target.value ? { agent_email: event.target.value } : {} })}
          hint="Leave empty to pick the agent with the fewest open leads."
          error={problems.agent_email}
        />
      )}

      {kind === 'update_lead' && (
        <>
          <SelectField
            label="New status"
            value={text('status')}
            onChange={(event) => onChange({ config: without(config, 'status', event.target.value) })}
            error={problems.status}
          >
            <option value="">Keep the current status</option>
            {LEAD_STATUSES.map((status) => (
              <option key={status} value={status}>
                {humanize(status)}
              </option>
            ))}
          </SelectField>
          <TemplateField
            label="Note to add"
            rows={2}
            value={text('note')}
            onChange={(value) => onChange({ config: without(config, 'note', value) })}
            placeholders={placeholders}
            error={problems.note}
          />
        </>
      )}

      {kind === 'notify_team' && (
        <>
          <Recipients value={text('recipients')} onChange={(recipients) => set({ recipients })} error={problems.recipients} />
          {template('subject', 'Subject', { maxLength: 180 })}
          {template('message', 'Message', { rows: 4, maxLength: 5000 })}
        </>
      )}

      {kind === 'http_request' && (
        <>
          <SelectField label="Method" value={text('method') || 'POST'} onChange={(event) => set({ method: event.target.value })} error={problems.method}>
            {['GET', 'POST', 'PUT', 'PATCH'].map((method) => (
              <option key={method}>{method}</option>
            ))}
          </SelectField>
          {template('url', 'Address', { hint: 'Public https addresses only.' })}
          {config.body !== undefined && <JsonField label="Body" value={config.body} onChange={(body) => set({ body })} error={problems.body} />}
          {config.body === undefined && text('method') !== 'GET' && (
            <div>
              <p className="mb-2 text-[0.8125rem] text-ink-3">Sends the data the run started with.</p>
              <Button variant="secondary" size="sm" onClick={() => set({ body: {} })}>
                Send something else
              </Button>
            </div>
          )}
        </>
      )}

      {kind !== 'trigger' && !readOnly && (
        <Button variant="ghost" size="sm" className="-ml-3" onClick={onDelete}>
          <Trash2 className="size-4" aria-hidden /> Delete step
        </Button>
      )}
    </fieldset>
  )
}

/** Keeps numbers and yes/no values typed, so "is at least 70" compares numbers. */
const typed = (value: string): string | number | boolean =>
  value === 'true' ? true : value === 'false' ? false : value !== '' && String(Number(value)) === value ? Number(value) : value

function without(config: NodeConfig, field: string, value: string): NodeConfig {
  const next = { ...config, [field]: value }
  if (value === '') {
    delete next[field]
  }
  return next
}

function RequiredFields({ value, onChange }: { value: unknown; onChange: (fields: string[]) => void }) {
  const [draft, setDraft] = useState(() => (Array.isArray(value) ? value.join(', ') : ''))

  return (
    <TextField
      label="Fields a run must include"
      value={draft}
      placeholder="lead_id, message"
      onChange={(event) => {
        setDraft(event.target.value)
        const fields = event.target.value.split(/[\s,]+/).filter(Boolean)
        onChange([...new Set(fields)])
      }}
      hint="Separate with commas. Use lead_id to work with a lead."
    />
  )
}

function Recipients({ value, onChange, error }: { value: string; onChange: (value: string) => void; error?: string }) {
  const isGroup = ['agents', 'admins', 'assigned_agent'].includes(value)

  return (
    <>
      <SelectField label="Send to" value={isGroup ? value : 'person'} onChange={(event) => onChange(event.target.value === 'person' ? '' : event.target.value)}>
        <option value="agents">All agents</option>
        <option value="admins">All admins</option>
        <option value="assigned_agent">The lead's assigned agent</option>
        <option value="person">One person</option>
      </SelectField>
      {!isGroup && <TextField label="Their email" type="email" value={value} onChange={(event) => onChange(event.target.value)} hint="Must be a member of this workspace." error={error} />}
      {isGroup && error && <p className="text-[0.8125rem] text-bad">{error}</p>}
    </>
  )
}

function JsonField({ label, value, onChange, error }: { label: string; value: unknown; onChange: (value: unknown) => void; error?: string }) {
  const [draft, setDraft] = useState(() => JSON.stringify(value, null, 2))
  const [isInvalid, setInvalid] = useState(false)

  return (
    <TemplateField
      label={label}
      rows={4}
      value={draft}
      placeholders={[]}
      onChange={(next) => {
        setDraft(next)
        try {
          const parsed: unknown = JSON.parse(next)
          const isObject = typeof parsed === 'object' && parsed !== null
          setInvalid(!isObject)
          if (isObject) {
            onChange(parsed)
          }
        } catch {
          setInvalid(true)
        }
      }}
      hint='JSON, for example {"company": "{{lead.company}}"}'
      error={isInvalid ? 'This is not valid JSON yet, so the last valid version is kept.' : error}
    />
  )
}
