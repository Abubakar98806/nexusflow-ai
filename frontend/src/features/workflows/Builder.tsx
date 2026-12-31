import '@xyflow/react/dist/style.css'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import {
  addEdge,
  Background,
  Controls,
  ReactFlow,
  ReactFlowProvider,
  useEdgesState,
  useNodesState,
  useReactFlow,
  type Connection,
  type Edge,
  type NodeTypes,
} from '@xyflow/react'
import { Play, Plus, Save } from 'lucide-react'
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { useBlocker, useNavigate } from 'react-router'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField, TextArea, TextField } from '../../components/ui/Field'
import { Segmented } from '../../components/ui/Segmented'
import { InlineError } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { plural } from '../../lib/format'
import type { NodeType, TriggerType, Workflow } from '../../lib/types'
import { useMediaQuery } from '../../lib/useMediaQuery'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { CanvasContext, type StepState } from './canvas-context'
import { BRANCH_LABEL, canonical, EDGE_DEFAULTS, followedEdges, newId, placeholdersFor, requiredFields, toEdges, toNodes, toPayload, upstream, type Details, type StepNode } from './graph'
import { ADDABLE, NODE_KINDS, TRIGGER_NOTES, TRIGGERS } from './node-catalog'
import { NodeInspector } from './NodeInspector'
import { RunDialog } from './RunDialog'
import { RunPanel } from './RunPanel'
import { StepNodeView } from './StepNodeView'
import { useReplay } from './useReplay'
import { WebhookAddress } from './WebhookAddress'

const NODE_TYPES: NodeTypes = { step: StepNodeView }

const FIT = { padding: '24px', maxZoom: 1 } as const

/** Room a step takes on the canvas, for placing new ones. */
const STEP = { width: 248, height: 64, gap: 125 }

export type WorkflowDraft = Pick<Workflow, 'name' | 'description' | 'trigger_type' | 'is_active' | 'webhook_token' | 'nodes' | 'edges'> & { id: number | null; last_run: Workflow['last_run'] }

/** Remount with a key per workflow: the canvas owns its state from then on. */
export function Builder(props: { workflow: WorkflowDraft }) {
  return (
    <ReactFlowProvider>
      <BuilderCanvas {...props} />
    </ReactFlowProvider>
  )
}

/** "nodes.2.data.config.subject" => problems for the node that was third when it was sent. */
function groupProblems(error: unknown, nodeIds: string[]) {
  const nodes = new Map<string, Record<string, string>>()
  const general: string[] = []

  if (error instanceof ApiError && error.status === 422) {
    for (const [path, [message]] of Object.entries(error.errors)) {
      const match = /^nodes\.(\d+)\.(?:data\.config\.)?([^.]+)/.exec(path)
      const id = match && nodeIds[Number(match[1])]
      if (match && id) {
        nodes.set(id, { ...nodes.get(id), [match[2]]: message })
      } else {
        general.push(message)
      }
    }
  }

  return { nodes, general }
}

function BuilderCanvas({ workflow }: { workflow: WorkflowDraft }) {
  const { auth, scope, can } = useAccount()
  const toast = useToast()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const flow = useReactFlow<StepNode>()
  const isWide = useMediaQuery('(min-width: 80rem)')
  const canvas = useRef<HTMLDivElement>(null)
  const readOnly = !can.editWorkflows

  const [details, setDetails] = useState<Details>({
    name: workflow.name,
    description: workflow.description ?? '',
    trigger_type: workflow.trigger_type,
    is_active: workflow.is_active,
  })
  const [nodes, setNodes, onNodesChange] = useNodesState(toNodes(workflow.nodes))
  const [edges, setEdges, onEdgesChange] = useEdgesState<Edge>(toEdges(workflow.edges))
  const [savedVersion, setSavedVersion] = useState(() => canonical(toPayload(details, toNodes(workflow.nodes), toEdges(workflow.edges))))
  const [isRunOpen, setRunOpen] = useState(false)
  const [panel, setPanel] = useState<'setup' | 'runs'>('setup')
  const isLogOpen = panel === 'runs'
  const [isInspectorOpen, setInspectorOpen] = useState(false)
  const [sentIds, setSentIds] = useState<string[]>([])
  const replay = useReplay()

  const payload = toPayload(details, nodes, edges)
  const isDirty = workflow.id === null || canonical(payload) !== savedVersion
  const selected = nodes.find((node) => node.selected) ?? null

  const save = useMutation({
    mutationFn: async () => {
      setSentIds(payload.nodes.map(({ id }) => id))
      const saved = workflow.id === null ? await api.createWorkflow(auth, payload) : await api.updateWorkflow(auth, workflow.id, payload)
      return { saved, version: canonical(payload) }
    },
    onSuccess: ({ saved, version }) => {
      setSavedVersion(version)
      void queryClient.invalidateQueries({ queryKey: [scope, 'workflows'] })
      toast({ tone: 'good', title: 'Workflow saved' })
      if (workflow.id === null) {
        navigate(`/app/workflows?id=${saved.id}`, { replace: true, state: { leave: true } })
      }
    },
  })

  const execute = useMutation({
    mutationFn: async (data: Record<string, unknown>) => {
      if (isDirty && !readOnly) {
        await save.mutateAsync()
      }
      return api.executeWorkflow(auth, workflow.id!, data)
    },
    onMutate: () => replay.show(null),
    onSuccess: (run) => {
      setRunOpen(false)
      setPanel('runs')
      select(null)
      replay.show(run)
      for (const key of ['workflows', 'leads', 'analytics']) {
        void queryClient.invalidateQueries({ queryKey: [scope, key] })
      }
    },
    onError: () => setRunOpen(false),
  })

  const problems = groupProblems(save.error, sentIds)
  const error = save.error ?? execute.error

  const blocker = useBlocker(
    ({ currentLocation, nextLocation }) =>
      isDirty &&
      !readOnly &&
      nextLocation.pathname !== '/login' &&
      !(nextLocation.state as { leave?: boolean } | null)?.leave &&
      currentLocation.pathname + currentLocation.search !== nextLocation.pathname + nextLocation.search,
  )

  useEffect(() => {
    if (!isDirty || readOnly) {
      return
    }
    const warn = (event: BeforeUnloadEvent) => event.preventDefault()
    window.addEventListener('beforeunload', warn)
    return () => window.removeEventListener('beforeunload', warn)
  }, [isDirty, readOnly])

  // On small screens the runs take part of the canvas, so bring the whole graph back into view.
  const { fitView } = flow
  const isFirstFit = useRef(true)
  useEffect(() => {
    if (isFirstFit.current || isWide) {
      isFirstFit.current = false
      return
    }
    const frame = window.requestAnimationFrame(() => void fitView({ ...FIT, duration: 250 }))
    return () => window.cancelAnimationFrame(frame)
  }, [isLogOpen, isWide, fitView])

  const states = new Map<string, StepState>(isLogOpen ? replay.steps.map((step) => [step.node_id, step.status]) : [])
  if (isLogOpen && replay.next && replay.next.status !== 'skipped') {
    states.set(replay.next.node_id, 'running')
  }
  const followed = followedEdges(edges, isLogOpen ? replay.steps : [])
  const shownEdges = useMemoEdges(edges, [...followed].join())

  const select = (id: string | null) => setNodes((all) => all.map((node) => (Boolean(node.selected) === (node.id === id) ? node : { ...node, selected: node.id === id })))

  const add = (kind: NodeType) => {
    const id = newId(kind, nodes.map((node) => node.id))
    const after = selected ?? nodes.at(-1)
    const isOutletFree = after && after.data.kind !== 'condition' && !edges.some(({ source }) => source === after.id)
    let position = after ? { x: after.position.x, y: after.position.y + STEP.gap } : { x: 0, y: 0 }
    while (nodes.some((node) => Math.abs(node.position.x - position.x) < STEP.width && Math.abs(node.position.y - position.y) < STEP.height)) {
      position = { ...position, x: position.x + STEP.width + 42 }
    }
    const node: StepNode = { id, type: 'step', position, selected: true, data: { kind, label: NODE_KINDS[kind].name, config: { ...NODE_KINDS[kind].config } } }

    setNodes((all) => [...all.map((other) => ({ ...other, selected: false })), node])
    if (isOutletFree) {
      setEdges((all) => [...all, { id: `${after.id}--${id}`, source: after.id, target: id, sourceHandle: null, ...EDGE_DEFAULTS }])
    }
    setPanel('setup')
    setInspectorOpen(true)

    const { x: panX, y: panY, zoom } = flow.getViewport()
    const { clientWidth = 0, clientHeight = 0 } = canvas.current ?? {}
    const right = (position.x + STEP.width) * zoom + panX
    const bottom = (position.y + STEP.height) * zoom + panY
    const isBeside = right > clientWidth || position.x * zoom + panX < 0
    if (isBeside || bottom > clientHeight) {
      void flow.setViewport({ x: isBeside ? panX - (right - clientWidth) - 24 : panX, y: bottom > clientHeight ? panY - (bottom - clientHeight) - 24 : panY, zoom }, { duration: 250 })
    }
  }

  const connect = (connection: Connection) => {
    const branch = connection.sourceHandle
    setEdges((all) =>
      addEdge(
        { ...connection, id: [connection.source, branch, connection.target].filter(Boolean).join('--'), label: branch ? BRANCH_LABEL[branch] : undefined, ...EDGE_DEFAULTS },
        all,
      ),
    )
  }

  const isValidConnection = ({ source, target }: Connection | Edge) =>
    source !== target && nodes.find(({ id }) => id === target)?.data.kind !== 'trigger' && !upstream(source, edges).has(target)

  const remove = (id: string) => void flow.deleteElements({ nodes: [{ id }] })

  const inspector = selected ? (
    <NodeInspector
      key={selected.id}
      node={selected}
      placeholders={placeholdersFor(selected.id, nodes, edges, details.trigger_type)}
      problems={problems.nodes.get(selected.id) ?? {}}
      readOnly={readOnly}
      onChange={(change) => setNodes((all) => all.map((node) => (node.id === selected.id ? { ...node, data: { ...node.data, ...change } } : node)))}
      onDelete={() => remove(selected.id)}
    />
  ) : (
    <WorkflowDetails details={details} onChange={setDetails} readOnly={readOnly} errors={save.error}>
      {details.trigger_type === 'webhook' && !readOnly && <WebhookAddress workflowId={workflow.id} token={workflow.webhook_token} />}
    </WorkflowDetails>
  )

  const showRuns = () => {
    setPanel('runs')
    select(null)
    if (!replay.run && workflow.last_run) {
      replay.show(workflow.last_run, false)
    }
  }
  const panelSwitch = (
    <Segmented
      label="Panel"
      options={[
        { value: 'setup', label: 'Setup' },
        { value: 'runs', label: 'Runs' },
      ]}
      value={panel}
      onChange={(next) => (next === 'runs' ? showRuns() : setPanel('setup'))}
    />
  )
  const runPanel = <RunPanel workflowId={workflow.id} run={replay.run} steps={replay.steps} isStarting={execute.isPending} onShow={(run) => replay.show(run, false)} onSelect={select} />

  return (
    <CanvasContext value={{ states, problems: problems.nodes }}>
      <div className="flex min-h-0 flex-1 flex-col">
        <div className="flex min-h-13 shrink-0 flex-wrap items-center gap-2 border-b border-line bg-surface px-4 py-2">
          {!readOnly && <AddStep onAdd={add} />}
          <span className="text-[0.8125rem] text-ink-3">
            {plural(nodes.length, 'step')}
            {isDirty && !readOnly && ', unsaved changes'}
            {readOnly && ', view only'}
          </span>
          <div className="ml-auto flex flex-wrap items-center justify-end gap-2">
            {!isWide && (
              <Button variant="ghost" onClick={() => setInspectorOpen(true)}>
                {selected ? 'Edit step' : 'Settings'}
              </Button>
            )}
            {!isWide && panelSwitch}
            {!readOnly && (
              <Button variant="secondary" disabled={!isDirty} busy={save.isPending} onClick={() => save.mutate()}>
                {!save.isPending && <Save className="size-4" aria-hidden />} Save workflow
              </Button>
            )}
            {can.runWorkflows && (
              <Button
                disabled={!details.is_active || workflow.id === null}
                title={workflow.id === null ? 'Save the workflow first' : details.is_active ? undefined : 'This workflow is paused'}
                onClick={() => setRunOpen(true)}
              >
                <Play className="size-4" aria-hidden /> Run execution
              </Button>
            )}
          </div>
        </div>

        <div className="flex min-h-0 flex-1">
          <div className="flex min-w-0 flex-1 flex-col">
            {error && (
              <div className="shrink-0 border-b border-line bg-surface px-4 py-2.5">
                {error instanceof ApiError && error.status === 422 && (problems.nodes.size > 0 || problems.general.length > 0) ? (
                  <p role="alert" className="text-sm text-bad">
                    {problems.nodes.size > 0
                      ? `Not saved. Complete the ${problems.nodes.size === 1 ? 'step' : `${problems.nodes.size} steps`} marked on the canvas.`
                      : problems.general.join(' ')}
                  </p>
                ) : (
                  <InlineError error={error} />
                )}
              </div>
            )}
            <div ref={canvas} className="min-h-40 flex-1">
              <ReactFlow
                nodes={nodes}
                edges={shownEdges}
                nodeTypes={NODE_TYPES}
                onNodesChange={onNodesChange}
                onEdgesChange={onEdgesChange}
                onConnect={connect}
                isValidConnection={isValidConnection}
                onNodeClick={() => {
                  setPanel('setup')
                  setInspectorOpen(true)
                }}
                nodesDraggable={!readOnly}
                nodesConnectable={!readOnly}
                deleteKeyCode={readOnly ? null : ['Delete', 'Backspace']}
                fitView
                fitViewOptions={FIT}
                minZoom={0.3}
                maxZoom={1.5}
              >
                <Background gap={20} size={1.5} color="#d5d9de" />
                <Controls showInteractive={false} />
              </ReactFlow>
            </div>
            {isLogOpen && !isWide && (
              <section aria-label="Runs" className="h-72 shrink-0 overflow-y-auto border-t border-line bg-surface p-5">
                {runPanel}
              </section>
            )}
          </div>

          {isWide ? (
            <aside aria-label={isLogOpen ? 'Runs' : 'Setup'} className="flex w-88 shrink-0 flex-col border-l border-line bg-surface">
              <div className="flex h-13 shrink-0 items-center border-b border-line px-5">{panelSwitch}</div>
              <div className="min-h-0 flex-1 overflow-y-auto p-5">{isLogOpen ? runPanel : inspector}</div>
            </aside>
          ) : (
            isInspectorOpen && (
              <Dialog kind="drawer" title={selected ? selected.data.label : 'Workflow settings'} onClose={() => setInspectorOpen(false)}>
                {inspector}
              </Dialog>
            )
          )}
        </div>
      </div>

      {isRunOpen && (
        <RunDialog
          name={details.name}
          fields={requiredFields(nodes)}
          previous={workflow.last_run?.trigger_payload ?? {}}
          hasUnsavedChanges={isDirty && !readOnly}
          isBusy={execute.isPending}
          onClose={() => setRunOpen(false)}
          onRun={(data) => execute.mutate(data)}
        />
      )}

      {blocker.state === 'blocked' && (
        <Dialog
          kind="modal"
          title="Leave without saving?"
          onClose={blocker.reset}
          footer={
            <>
              <Button variant="secondary" onClick={blocker.reset}>
                Keep editing
              </Button>
              <Button variant="danger" onClick={blocker.proceed}>
                Discard changes
              </Button>
            </>
          }
        >
          <p className="text-sm text-ink-2">Your changes to “{details.name}” have not been saved.</p>
        </Dialog>
      )}
    </CanvasContext>
  )
}

/** Marks followed edges. Keeps edge objects stable between renders, which React Flow relies on. */
function useMemoEdges(edges: Edge[], followed: string): Edge[] {
  return useMemo(() => {
    const ids = new Set(followed.split(','))
    return edges.map((edge) => (ids.has(edge.id) ? { ...edge, className: 'is-followed', animated: true, markerEnd: { ...EDGE_DEFAULTS.markerEnd, color: 'var(--color-good)' } } : edge))
  }, [edges, followed])
}

function AddStep({ onAdd }: { onAdd: (kind: NodeType) => void }) {
  const menu = useRef<HTMLDivElement>(null)

  return (
    <>
      <Button variant="secondary" popoverTarget="add-step" className="[anchor-name:--add-step]">
        <Plus className="size-4" aria-hidden /> Add step
      </Button>
      <div
        ref={menu}
        id="add-step"
        popover="auto"
        className="inset-auto m-0 mt-1.5 w-72 rounded-xl border border-line bg-surface p-1.5 shadow-pop [position-anchor:--add-step] [left:anchor(left)] [top:anchor(bottom)]"
      >
        {ADDABLE.map((kind) => {
          const { name, about, icon: Icon, tone } = NODE_KINDS[kind]
          return (
            <button
              key={kind}
              type="button"
              onClick={() => {
                menu.current?.hidePopover()
                onAdd(kind)
              }}
              className="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left hover:bg-ink/4"
            >
              <span className={`grid size-7 shrink-0 place-items-center rounded-lg ${tone}`}>
                <Icon className="size-4" aria-hidden />
              </span>
              <span>
                <span className="block text-sm font-medium">{name}</span>
                <span className="block text-xs text-ink-3">{about}</span>
              </span>
            </button>
          )
        })}
      </div>
    </>
  )
}

interface WorkflowDetailsProps {
  details: Details
  onChange: (details: Details) => void
  readOnly: boolean
  errors: unknown
  /** Shown below the trigger. */
  children: ReactNode
}

function WorkflowDetails({ details, onChange, readOnly, errors, children }: WorkflowDetailsProps) {
  const field = (name: string) => (errors instanceof ApiError ? errors.field(name) : undefined)

  return (
    <fieldset disabled={readOnly} className="space-y-4">
      <div>
        <p className="text-sm font-semibold">Workflow settings</p>
        <p className="text-[0.8125rem] text-ink-3">Select a step to see how it is set up.</p>
      </div>
      <TextField label="Name" required maxLength={120} value={details.name} onChange={(event) => onChange({ ...details, name: event.target.value })} error={field('name')} />
      <TextArea
        label="Description"
        rows={3}
        maxLength={500}
        value={details.description}
        onChange={(event) => onChange({ ...details, description: event.target.value })}
        error={field('description')}
      />
      <SelectField
        label="Starts on"
        value={details.trigger_type}
        onChange={(event) => onChange({ ...details, trigger_type: event.target.value as TriggerType })}
        hint={TRIGGER_NOTES[details.trigger_type].about}
        error={field('trigger_type')}
      >
        {Object.entries(TRIGGERS).map(([value, name]) => (
          <option key={value} value={value}>
            {name}
          </option>
        ))}
      </SelectField>
      {children}
      <label className="flex items-start gap-2.5 text-sm">
        <input type="checkbox" checked={details.is_active} onChange={(event) => onChange({ ...details, is_active: event.target.checked })} className="mt-0.5 size-4 accent-ink" />
        <span>
          <span className="block font-medium">Active</span>
          <span className="text-[0.8125rem] text-ink-3">A paused workflow does not start, not even by itself.</span>
        </span>
      </label>
    </fieldset>
  )
}
