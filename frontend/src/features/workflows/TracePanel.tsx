import { Check, ChevronRight, CircleAlert, LoaderCircle, Minus, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { IconButton } from '../../components/ui/Button'
import { cn } from '../../lib/cn'
import { formatDateTime, formatMs, humanize } from '../../lib/format'
import type { TraceStep, WorkflowRun } from '../../lib/types'
import { BRANCH_LABEL } from './graph'

interface TracePanelProps {
  /** Null while the server is working on the run. */
  run: WorkflowRun | null
  steps: TraceStep[]
  onSelect: (nodeId: string) => void
  onClose: () => void
}

const ICON = {
  completed: { icon: Check, className: 'text-good', label: 'Completed' },
  failed: { icon: CircleAlert, className: 'text-bad', label: 'Failed' },
  skipped: { icon: Minus, className: 'text-ink-3', label: 'Skipped' },
}

/** The most useful part of a step's result, on one line. */
function outcome(step: TraceStep): string {
  if (step.status !== 'completed') {
    return step.error ?? step.reason ?? ''
  }
  const output = step.output ?? {}

  switch (step.node_type) {
    case 'condition':
      return `${BRANCH_LABEL[String(step.branch)] ?? ''}, value was ${JSON.stringify(output.value)}`
    case 'ai_classify':
      return `${String(output.sentiment)}, ${String(output.intent)}`
    case 'ai_answer':
      return String(output.answer).replace(/\s+/g, ' ')
    case 'assign_lead':
      return `Assigned to ${String(output.agent_name)}`
    case 'notify_team':
      return `${output.delivery === 'sent' ? 'Sent to' : 'Recorded for'} ${Array.isArray(output.recipients) ? output.recipients.join(', ') : 'the team'}`
    case 'http_request':
      return `Response ${String(output.status_code)}`
    case 'trigger': {
      const lead = output.lead as { name?: string; company?: string } | undefined
      const fields = Array.isArray(output.received_fields) ? output.received_fields.join(', ') : ''
      return lead ? `Lead: ${lead.name}, ${lead.company}` : fields ? `Received ${fields}` : 'Started without data'
    }
    case 'update_lead':
      return [output.previous_status !== output.status && `Status ${String(output.previous_status)} to ${String(output.status)}`, output.note_added && 'note added'].filter(Boolean).join(', ') || 'No change'
    default:
      return Object.entries(output)
        .map(([key, value]) => `${key.replaceAll('_', ' ')}: ${typeof value === 'object' ? JSON.stringify(value) : String(value)}`)
        .join(', ')
  }
}

export function TracePanel({ run, steps, onSelect, onClose }: TracePanelProps) {
  const [open, setOpen] = useState<string | null>(null)
  const end = useRef<HTMLDivElement>(null)
  const total = run?.execution_trace.length ?? 0
  const isReplaying = run !== null && steps.length < total

  useEffect(() => {
    end.current?.scrollIntoView({ block: 'nearest' })
  }, [steps.length])

  return (
    <section aria-label="Run log" className="flex h-64 shrink-0 flex-col border-t border-line bg-surface">
      <header className="flex h-11 shrink-0 items-center gap-3 border-b border-line px-5 text-sm">
        <h2 className="font-semibold">Run log</h2>
        <p className="text-ink-3" role="status">
          {run === null || isReplaying ? (
            <span className="inline-flex items-center gap-1.5">
              <LoaderCircle className="size-3.5 animate-spin" aria-hidden /> Running
            </span>
          ) : (
            <>
              <span className={cn('font-medium', run.status === 'failed' ? 'text-bad' : 'text-good')}>{humanize(run.status)}</span> in {formatMs(run.duration_ms ?? 0)},{' '}
              {formatDateTime(run.created_at)}
            </>
          )}
        </p>
        <IconButton label="Close run log" className="-mr-2 ml-auto" onClick={onClose}>
          <X className="size-4" />
        </IconButton>
      </header>
      <ol className="min-h-0 flex-1 overflow-y-auto py-1">
        {steps.map((step) => {
          const { icon: Icon, className, label } = ICON[step.status]
          const isOpen = open === step.node_id
          const details = { ...(step.input !== undefined && { input: step.input }), ...(step.output && { output: step.output }), ...(step.error && { error: step.error }) }
          return (
            <li key={step.node_id} className="animate-rise">
              <button
                type="button"
                aria-expanded={isOpen}
                disabled={step.status === 'skipped'}
                onClick={() => {
                  setOpen(isOpen ? null : step.node_id)
                  onSelect(step.node_id)
                }}
                className={cn('flex w-full items-center gap-3 px-5 py-1.5 text-left text-[0.8125rem] enabled:hover:bg-plane', step.status === 'skipped' && 'text-ink-3')}
              >
                <span className="w-4 text-right font-mono text-ink-3">{step.step}</span>
                <Icon className={cn('size-4 shrink-0', className)} strokeWidth={2.5} aria-label={label} />
                <span className="w-48 shrink-0 truncate font-medium">{step.label}</span>
                <span className={cn('min-w-0 flex-1 truncate', step.status === 'failed' ? 'text-bad' : 'text-ink-2')}>{outcome(step)}</span>
                {step.duration_ms !== undefined && <span className="font-mono text-xs text-ink-3">{formatMs(step.duration_ms)}</span>}
                <ChevronRight className={cn('size-3.5 text-ink-3 transition-transform', isOpen && 'rotate-90', step.status === 'skipped' && 'invisible')} aria-hidden />
              </button>
              {isOpen && (
                <pre className="mx-5 my-1 overflow-x-auto rounded-lg bg-plane p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap">{JSON.stringify(details, null, 2)}</pre>
              )}
            </li>
          )
        })}
        <div ref={end} />
      </ol>
    </section>
  )
}
