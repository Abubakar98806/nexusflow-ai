import { Check, ChevronDown, CircleAlert, CircleCheck, LoaderCircle, Minus } from 'lucide-react'
import { useState } from 'react'
import { ErrorState, Loading, Skeleton } from '../../components/ui/States'
import { cn } from '../../lib/cn'
import { formatDateTime, formatMs, humanize, plural } from '../../lib/format'
import type { TraceStep, WorkflowRun } from '../../lib/types'
import { BRANCH_LABEL } from './graph'
import { useRuns } from './useRuns'

interface RunPanelProps {
  workflowId: number | null
  /** The run on the canvas. Null while the server works on it, or when there is none. */
  run: WorkflowRun | null
  steps: TraceStep[]
  isStarting: boolean
  onShow: (run: WorkflowRun) => void
  onSelect: (nodeId: string) => void
}

const ICON = {
  completed: { icon: Check, className: 'bg-good text-white', label: 'Completed' },
  failed: { icon: CircleAlert, className: 'bg-bad text-white', label: 'Failed' },
  skipped: { icon: Minus, className: 'bg-line text-ink-3', label: 'Skipped' },
}

/** The most useful part of a step's result, in a few words. */
function outcome(step: TraceStep): string {
  if (step.status !== 'completed') {
    return step.error ?? step.reason ?? ''
  }
  const output = step.output ?? {}

  switch (step.node_type) {
    case 'condition':
      return `${BRANCH_LABEL[String(step.branch)] ?? ''}, the value was ${JSON.stringify(output.value)}`
    case 'ai_classify':
      return `${humanize(String(output.sentiment))}, ${String(output.intent)}`
    case 'ai_answer':
      return output.grounded ? String(output.answer).replace(/\s+/g, ' ') : 'No document answers this'
    case 'create_lead': {
      const lead = output.lead as { name?: string; score?: number } | undefined
      return `${output.is_new ? 'Added' : 'Updated'} ${lead?.name ?? 'the lead'}, score ${String(lead?.score)}`
    }
    case 'assign_lead':
      return `Assigned to ${String(output.agent_name)}`
    case 'notify_team':
      return `${output.delivery === 'sent' ? 'Sent to' : 'Recorded for'} ${Array.isArray(output.recipients) ? output.recipients.join(', ') : 'the team'}`
    case 'http_request':
      return `Response ${String(output.status_code)}`
    case 'trigger': {
      const lead = output.lead as { name?: string; company?: string } | undefined
      const fields = Array.isArray(output.received_fields) ? output.received_fields.join(', ') : ''
      return lead ? `${lead.name}, ${lead.company}` : fields ? `Received ${fields.replaceAll('_', ' ')}` : 'Started without data'
    }
    case 'update_lead':
      return humanize([output.previous_status !== output.status && `status ${String(output.previous_status)} to ${String(output.status)}`, output.note_added && 'note added'].filter(Boolean).join(', ') || 'No change')
    default:
      return ''
  }
}

const startedBy = (run: WorkflowRun) => (run.started_by ? `by ${run.started_by}` : 'automatically')

/** One run step by step, and the runs before it. */
export function RunPanel({ workflowId, run, steps, isStarting, onShow, onSelect }: RunPanelProps) {
  const runs = useRuns(workflowId, true)
  const isReplaying = isStarting || (run !== null && steps.length < run.execution_trace.length)
  const history = runs.data?.data ?? []

  if (runs.isPending && !run && !isStarting) {
    return <Loading label="Loading runs" />
  }

  return (
    <div className="space-y-6">
      {(run || isStarting) && (
        <section aria-label="Run">
          <p role="status" className="flex items-center gap-2 text-sm font-semibold">
            {isReplaying ? (
              <>
                <LoaderCircle className="size-4 animate-spin text-accent" aria-hidden /> Running
              </>
            ) : run?.status === 'failed' ? (
              <>
                <CircleAlert className="size-4 text-bad" aria-hidden /> Failed after {formatMs(run.duration_ms ?? 0)}
              </>
            ) : (
              <>
                <CircleCheck className="size-4 text-good" aria-hidden /> Completed in {formatMs(run?.duration_ms ?? 0)}
              </>
            )}
          </p>
          {run && (
            <p className="mt-0.5 text-[0.8125rem] text-ink-3">
              Started {startedBy(run)}, {formatDateTime(run.created_at)}
            </p>
          )}
          <ol className="mt-4">
            {steps.map((step, index) => (
              <Step key={`${run?.id}-${step.node_id}`} step={step} isLast={index === steps.length - 1} onSelect={onSelect} />
            ))}
          </ol>
        </section>
      )}

      {runs.isPending && workflowId !== null && <Skeleton className="h-24 w-full" />}
      {runs.isError && <ErrorState error={runs.error} onRetry={() => void runs.refetch()} />}
      {runs.data && (
        <section>
          <h3 className="text-sm font-semibold">{history.length > 0 ? 'Latest runs' : 'No runs yet'}</h3>
          {history.length === 0 && <p className="mt-0.5 text-[0.8125rem] text-ink-3">Each run is listed here with the result of every step.</p>}
          <ul className="mt-2 -mx-2 space-y-0.5">
            {history.map((past) => (
              <li key={past.id}>
                <button
                  type="button"
                  aria-current={past.id === run?.id || undefined}
                  onClick={() => onShow(past)}
                  className={cn('flex w-full items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-[0.8125rem]', past.id === run?.id ? 'bg-ink/6' : 'hover:bg-ink/4')}
                >
                  {past.status === 'failed' ? (
                    <CircleAlert className="size-4 shrink-0 text-bad" aria-label="Failed" />
                  ) : (
                    <CircleCheck className="size-4 shrink-0 text-good" aria-label={humanize(past.status)} />
                  )}
                  <span className="min-w-0 flex-1 truncate">{past.started_by ?? 'Automatic'}</span>
                  <span className="whitespace-nowrap text-ink-3">{formatDateTime(past.created_at)}</span>
                </button>
              </li>
            ))}
          </ul>
          {runs.data.meta.total > history.length && <p className="mt-2 text-[0.8125rem] text-ink-3">{plural(runs.data.meta.total, 'run')} in total</p>}
        </section>
      )}
    </div>
  )
}

function Step({ step, isLast, onSelect }: { step: TraceStep; isLast: boolean; onSelect: (nodeId: string) => void }) {
  const [isOpen, setOpen] = useState(false)
  const { icon: Icon, className, label } = ICON[step.status]
  const isSkipped = step.status === 'skipped'
  const details = { ...(step.input !== undefined && { input: step.input }), ...(step.output && { output: step.output }), ...(step.error && { error: step.error }) }

  return (
    <li className="relative flex animate-rise gap-3 pb-4">
      {!isLast && <span aria-hidden className="absolute top-5 bottom-0 left-[0.59rem] w-px bg-line-2" />}
      <span className={cn('relative mt-0.5 grid size-5 shrink-0 place-items-center rounded-full', className)}>
        <Icon className="size-3" strokeWidth={3} aria-label={label} />
      </span>
      <div className="min-w-0 flex-1">
        <button
          type="button"
          aria-expanded={isOpen}
          disabled={isSkipped}
          onClick={() => {
            setOpen(!isOpen)
            onSelect(step.node_id)
          }}
          className="flex w-full items-start gap-2 text-left enabled:hover:text-accent"
        >
          <span className={cn('min-w-0 flex-1 text-[0.8125rem] leading-6 font-medium', isSkipped && 'text-ink-3')}>{step.label}</span>
          {step.duration_ms !== undefined && <span className="font-mono text-xs leading-6 text-ink-3">{formatMs(step.duration_ms)}</span>}
          {!isSkipped && <ChevronDown className={cn('mt-1.5 size-3.5 shrink-0 text-ink-3 transition-transform', isOpen && 'rotate-180')} aria-hidden />}
        </button>
        {!isOpen && <p className={cn('line-clamp-2 text-[0.8125rem] break-words', step.status === 'failed' ? 'text-bad' : isSkipped ? 'text-ink-3' : 'text-ink-2')}>{outcome(step)}</p>}
        {isOpen && (
          <pre className="mt-1 max-h-72 overflow-auto rounded-lg bg-plane p-3 font-mono text-xs leading-relaxed break-words whitespace-pre-wrap">
            {JSON.stringify(details, null, 2)}
          </pre>
        )}
      </div>
    </li>
  )
}
