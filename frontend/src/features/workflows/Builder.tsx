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
import { History, Play, Plus, Save } from 'lucide-react'
import { useEffect, useMemo, useRef, useState } from 'react'
import { useBlocker, useNavigate } from 'react-router'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField, TextArea, TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { plural } from '../../lib/format'
import type { NodeType, TriggerType, Workflow } from '../../lib/types'
import { useMediaQuery } from '../../lib/useMediaQuery'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'
import { CanvasContext, type StepState } from './canvas-context'
import { BRANCH_LABEL, canonical, EDGE_DEFAULTS, followedEdges, newId, placeholdersFor, requiredFields, toEdges, toNodes, toPayload, upstream, type Details, type StepNode } from './graph'
import { ADDABLE, NODE_KINDS, TRIGGERS } from './node-catalog'
import { NodeInspector } from './NodeInspector'
import { RunDialog } from './RunDialog'
import { StepNodeView } from './StepNodeView'
import { TracePanel } from './TracePanel'
import { useReplay } from './useReplay'

const NODE_TYPES: NodeTypes = { step: StepNodeView }

const FIT = { padding: '28px', maxZoom: 1 } as const

export type WorkflowDraft = Pick<Workflow, 'name' | 'description' | 'trigger_type' | 'is_active' | 'nodes' | 'edges'> & { id: number | null; last_run: Workflow['last_run'] }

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
  const [isLogOpen, setLogOpen] = useState(false)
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
      setLogOpen(true)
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

  // The log takes part of the canvas, so bring the whole graph back into view.
  const { fitView } = flow
  const isFirstFit = useRef(true)
  useEffect(() => {
    if (isFirstFit.current) {
      isFirstFit.current = false
      return
    }
    const frame = window.requestAnimationFrame(() => void fitView({ ...FIT, duration: 250 }))
    return () => window.cancelAnimationFrame(frame)
  }, [isLogOpen, fitView])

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
    let position = after ? { x: after.position.x + 280, y: after.position.y } : { x: 0, y: 160 }
    while (nodes.some((node) => Math.abs(node.position.x - position.x) < 230 && Math.abs(node.position.y - position.y) < 90)) {
      position = { ...position, y: position.y + 120 }
    }
    const node: StepNode = { id, type: 'step', position, selected: true, data: { kind, label: NODE_KINDS[kind].name, config: { ...NODE_KINDS[kind].config } } }

    setNodes((all) => [...all.map((other) => ({ ...other, selected: false })), node])
    if (isOutletFree) {
      setEdges((all) => [...all, { id: `${after.id}--${id}`, source: after.id, target: id, sourceHandle: null, ...EDGE_DEFAULTS }])
    }
    setInspectorOpen(true)

    const { x: panX, y: panY, zoom } = flow.getViewport()
    const width = canvas.current?.clientWidth ?? 0
    const right = (position.x + 240) * zoom + panX
    if (right > width || position.x * zoom + panX < 0) {
      void flow.setViewport({ x: panX - (right - width) - 24, y: panY, zoom }, { duration: 250 })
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
      placeholders={placeholdersFor(selected.id, nodes, edges)}
      problems={problems.nodes.get(selected.id) ?? {}}
      readOnly={readOnly}
      onChange={(change) => setNodes((all) => all.map((node) => (node.id === selected.id ? { ...node, data: { ...node.data, ...change } } : node)))}
      onDelete={() => remove(selected.id)}
    />
  ) : (
    <WorkflowDetails details={details} onChange={setDetails} readOnly={readOnly} errors={save.error} />
  )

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
            {workflow.last_run && (
              <Button
                variant="ghost"
                onClick={() => {
                  setLogOpen(true)
                  replay.show(replay.run ?? workflow.last_run, false)
                }}
              >
                <History className="size-4" aria-hidden /> Last run
              </Button>
            )}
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
                onNodeClick={() => setInspectorOpen(true)}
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
            {isLogOpen && (
              <TracePanel
                run={replay.run}
                steps={replay.steps}
                onSelect={select}
                onClose={() => setLogOpen(false)}
              />
            )}
          </div>

          {isWide ? (
            <aside aria-label="Inspector" className="w-80 shrink-0 overflow-y-auto border-l border-line bg-surface p-5">
              {inspector}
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
          const { name, about, icon: Icon } = NODE_KINDS[kind]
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
              <span className="grid size-7 shrink-0 place-items-center rounded-lg bg-ink/6">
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

function WorkflowDetails({ details, onChange, readOnly, errors }: { details: Details; onChange: (details: Details) => void; readOnly: boolean; errors: unknown }) {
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
        label="Meant for"
        value={details.trigger_type}
        onChange={(event) => onChange({ ...details, trigger_type: event.target.value as TriggerType })}
        hint="Runs start from this page or from the API."
        error={field('trigger_type')}
      >
        {Object.entries(TRIGGERS).map(([value, name]) => (
          <option key={value} value={value}>
            {name}
          </option>
        ))}
      </SelectField>
      <label className="flex items-start gap-2.5 text-sm">
        <input type="checkbox" checked={details.is_active} onChange={(event) => onChange({ ...details, is_active: event.target.checked })} className="mt-0.5 size-4 accent-ink" />
        <span>
          <span className="block font-medium">Active</span>
          <span className="text-[0.8125rem] text-ink-3">A paused workflow can't be run.</span>
        </span>
      </label>
    </fieldset>
  )
}
