import { Plus } from 'lucide-react'
import { useNavigate, useSearchParams } from 'react-router'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { FilterSelect } from '../../components/ui/Field'
import { EmptyState, ErrorState, Loading } from '../../components/ui/States'
import { formatDateTime, plural } from '../../lib/format'
import { useAccount } from '../../state/session-context'
import { ChooseWorkspace } from '../app/WorkspaceSwitcher'
import { Builder, type WorkflowDraft } from './Builder'
import { TRIGGERS } from './node-catalog'
import { useWorkflows } from './useWorkflows'

const NEW = 'new'

const BLANK: WorkflowDraft = {
  id: null,
  name: 'New workflow',
  description: null,
  trigger_type: 'lead_created',
  is_active: true,
  nodes: [{ id: 'trigger', type: 'trigger', position: { x: 0, y: 0 }, data: { label: 'Start', config: { required_fields: ['lead_id'] } } }],
  edges: [],
  last_run: null,
}

export default function WorkflowsPage() {
  const { hasWorkspace } = useAccount()

  return hasWorkspace ? <Workflows /> : <ChooseWorkspace purpose="Workflows belong to one company, so pick whose you want to open." />
}

function Workflows() {
  const { can } = useAccount()
  const { data, isPending, isError, error, refetch } = useWorkflows()
  const [params] = useSearchParams()
  const navigate = useNavigate()

  const workflows = data?.data ?? []
  const requested = params.get('id')
  const isNew = requested === NEW && can.editWorkflows
  const current = isNew ? null : requested ? workflows.find(({ id }) => String(id) === requested) : workflows[0]
  const open = (id: string) => navigate(`/app/workflows?id=${id}`)

  return (
    <main className="flex min-h-0 flex-1 flex-col">
      <title>Workflows · NexusFlow AI</title>
      <header className="flex min-h-14 shrink-0 flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-surface px-4 py-2">
        <h1 className="sr-only">Workflows</h1>
        {data && (workflows.length > 0 || isNew) && (
          <FilterSelect label="Workflow" value={isNew ? NEW : String(current?.id ?? '')} onChange={(event) => open(event.target.value)}>
            {isNew && <option value={NEW}>New workflow</option>}
            {!isNew && !current && <option value="">Choose a workflow</option>}
            {workflows.map(({ id, name }) => (
              <option key={id} value={id}>
                {name}
              </option>
            ))}
          </FilterSelect>
        )}
        {current && (
          <p className="flex items-center gap-3 text-[0.8125rem] text-ink-3">
            <Badge tone={current.is_active ? 'good' : 'neutral'}>{current.is_active ? 'Active' : 'Paused'}</Badge>
            <span className="max-md:hidden">
              {TRIGGERS[current.trigger_type]}, {plural(current.runs_count, 'run')}
              {current.last_run_at && `, last on ${formatDateTime(current.last_run_at)}`}
            </span>
          </p>
        )}
        {can.editWorkflows && !isNew && (
          <Button variant="secondary" className="ml-auto" onClick={() => open(NEW)}>
            <Plus className="size-4" aria-hidden /> New workflow
          </Button>
        )}
      </header>

      {isPending && <Loading label="Loading workflows" />}
      {isError && <ErrorState error={error} onRetry={() => void refetch()} />}
      {data && !isNew && !current && (
        <EmptyState title={requested && workflows.length > 0 ? 'This workflow is not in this workspace' : 'No workflows yet'}>
          {workflows.length > 0
            ? 'Choose another one above.'
            : can.editWorkflows
              ? 'Create one to route leads, answer complaints from your policies or notify the right person.'
              : 'An admin can create the first one.'}
        </EmptyState>
      )}
      {data && (isNew || current) && <Builder key={isNew ? NEW : current!.id} workflow={isNew ? BLANK : current!} />}
    </main>
  )
}
