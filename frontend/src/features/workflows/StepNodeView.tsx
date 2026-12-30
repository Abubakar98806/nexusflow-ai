import { Handle, Position, type NodeProps } from '@xyflow/react'
import { Check, CircleAlert, LoaderCircle, Minus } from 'lucide-react'
import { use } from 'react'
import { cn } from '../../lib/cn'
import { CanvasContext } from './canvas-context'
import { summarize, type StepNode } from './graph'
import { NODE_KINDS } from './node-catalog'

const STATE = {
  running: { icon: LoaderCircle, className: 'bg-accent text-white [&_svg]:animate-spin', label: 'Running' },
  completed: { icon: Check, className: 'bg-good text-white', label: 'Completed' },
  failed: { icon: CircleAlert, className: 'bg-bad text-white', label: 'Failed' },
  skipped: { icon: Minus, className: 'bg-line-2 text-ink-2', label: 'Skipped' },
}

export function StepNodeView({ id, data, selected }: NodeProps<StepNode>) {
  const { states, problems } = use(CanvasContext)
  const kind = NODE_KINDS[data.kind]
  const Icon = kind.icon
  const state = states.get(id)
  const badge = state && STATE[state]
  const hasProblem = problems.has(id)

  return (
    <div
      className={cn(
        'relative w-56 rounded-xl border bg-surface px-3.5 py-3 text-left transition-[opacity,border-color,box-shadow]',
        selected ? 'border-accent ring-2 ring-accent/25' : hasProblem || state === 'failed' ? 'border-bad' : state === 'completed' ? 'border-good' : 'border-line-2',
        state === 'skipped' && 'opacity-50',
      )}
    >
      {data.kind !== 'trigger' && <Handle type="target" position={Position.Left} />}
      <div className="flex items-start gap-2.5">
        <span className={cn('grid size-7 shrink-0 place-items-center rounded-lg', data.kind === 'trigger' ? 'bg-ink text-white' : 'bg-ink/6 text-ink')}>
          <Icon className="size-4" aria-hidden />
        </span>
        <div className="min-w-0 flex-1">
          <p className="text-sm leading-snug font-medium">{data.label}</p>
          <p className="mt-0.5 truncate text-xs text-ink-3">{summarize(data.kind, data.config)}</p>
          {hasProblem && !state && <p className="mt-1 text-xs font-medium text-bad">Needs attention</p>}
        </div>
      </div>
      {badge && (
        <span title={badge.label} className={cn('absolute -top-2 -right-2 grid size-5 place-items-center rounded-full ring-2 ring-surface', badge.className)}>
          <badge.icon className="size-3" strokeWidth={3} aria-label={badge.label} />
        </span>
      )}
      {data.kind === 'condition' ? (
        <>
          <Handle id="true" type="source" position={Position.Right} style={{ top: '32%' }} />
          <Handle id="false" type="source" position={Position.Right} style={{ top: '72%' }} />
        </>
      ) : (
        <Handle type="source" position={Position.Right} />
      )}
    </div>
  )
}
