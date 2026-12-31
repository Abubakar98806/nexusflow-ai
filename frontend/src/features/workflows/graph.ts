import { MarkerType, type Edge, type Node } from '@xyflow/react'
import type { GraphNode, NodeConfig, NodeType, TraceStep, TriggerType, Workflow, WorkflowPayload } from '../../lib/types'
import { LEAD_FIELDS, NODE_KINDS, OPERATORS, TRIGGER_NOTES } from './node-catalog'

export type StepNode = Node<{ kind: NodeType; label: string; config: NodeConfig }, 'step'>

export interface Details {
  name: string
  description: string
  trigger_type: TriggerType
  is_active: boolean
}

export const EDGE_DEFAULTS = { type: 'smoothstep', pathOptions: { borderRadius: 14 }, markerEnd: { type: MarkerType.ArrowClosed, width: 18, height: 18 } }

export const BRANCH_LABEL: Record<string, string> = { true: 'Yes', false: 'No' }

export const toNodes = (nodes: GraphNode[]): StepNode[] =>
  nodes.map(({ id, type, position, data }) => ({
    id,
    type: 'step',
    position,
    deletable: type !== 'trigger',
    data: {
      kind: type,
      label: data?.label || NODE_KINDS[type].name,
      config: !data?.config || Array.isArray(data.config) ? {} : data.config,
    },
  }))

export const toEdges = (edges: Workflow['edges']): Edge[] =>
  edges.map(({ id, source, target, sourceHandle, label }) => ({ id, source, target, sourceHandle: sourceHandle ?? null, label: label ?? undefined, ...EDGE_DEFAULTS }))

export const toPayload = (details: Details, nodes: StepNode[], edges: Edge[]): WorkflowPayload => ({
  name: details.name.trim(),
  description: details.description.trim() || null,
  trigger_type: details.trigger_type,
  is_active: details.is_active,
  nodes: nodes.map(({ id, position, data }) => ({
    id,
    type: data.kind,
    position: { x: Math.round(position.x), y: Math.round(position.y) },
    data: { label: data.label.trim() || NODE_KINDS[data.kind].name, config: data.config },
  })),
  edges: edges.map(({ id, source, target, sourceHandle, label }) => ({
    id,
    source,
    target,
    ...(sourceHandle ? { sourceHandle } : {}),
    ...(typeof label === 'string' && label ? { label } : {}),
  })),
})

/** JSON with sorted keys: the database may return object keys in another order. */
export const canonical = (value: unknown): string =>
  JSON.stringify(value, (_, entry: unknown) =>
    entry && typeof entry === 'object' && !Array.isArray(entry) ? Object.fromEntries(Object.entries(entry).sort(([a], [b]) => (a < b ? -1 : 1))) : entry,
  )

export function newId(kind: NodeType, taken: string[]): string {
  const base = kind.replaceAll('_', '-')
  let number = 1
  while (taken.includes(`${base}-${number}`)) {
    number++
  }
  return `${base}-${number}`
}

/** Every step that can run before the given one. */
export function upstream(id: string, edges: Edge[]): Set<string> {
  const found = new Set<string>()
  const queue = [id]

  while (queue.length > 0) {
    const current = queue.pop()
    for (const { source, target } of edges) {
      if (target === current && !found.has(source)) {
        found.add(source)
        queue.push(source)
      }
    }
  }

  return found
}

export const requiredFields = (nodes: StepNode[]): string[] => {
  const fields = nodes.find(({ data }) => data.kind === 'trigger')?.data.config.required_fields
  return Array.isArray(fields) ? fields.map(String) : []
}

export interface Placeholder {
  token: string
  label: string
}

/** Values a step can use: the trigger's data, the lead it names, and results of earlier steps. */
export function placeholdersFor(id: string, nodes: StepNode[], edges: Edge[], trigger: TriggerType): Placeholder[] {
  const earlier = upstream(id, edges)
  const fields = [...new Set([...TRIGGER_NOTES[trigger].fields, ...requiredFields(nodes)])]
  const hasLead = fields.includes('lead_id') || nodes.some((node) => earlier.has(node.id) && node.data.kind === 'create_lead')

  return [
    ...fields.map((field) => ({ token: `{{trigger.${field}}}`, label: `Trigger: ${field}` })),
    ...(hasLead ? LEAD_FIELDS.map((field) => ({ token: `{{lead.${field}}}`, label: `Lead: ${field.replaceAll('_', ' ')}` })) : []),
    ...nodes
      .filter((node) => earlier.has(node.id))
      .flatMap((node) =>
        NODE_KINDS[node.data.kind].outputs.map((key) => ({ token: `{{nodes.${node.id}.${key}}}`, label: `${node.data.label}: ${key.replaceAll('_', ' ')}` })),
      ),
  ]
}

const readable = (value: unknown) =>
  String(value ?? '')
    .replace(/\{\{\s*(?:nodes\.)?([^}]+?)\s*\}\}/g, (_, path: string) => path.replaceAll('_', ' ').replace('.', ' '))
    .trim()

/** One line on the canvas that says what the step is set up to do. */
export function summarize(kind: NodeType, config: NodeConfig): string {
  switch (kind) {
    case 'trigger': {
      const fields = Array.isArray(config.required_fields) ? config.required_fields : []
      return fields.length > 0 ? `Needs ${fields.join(', ')}` : 'Starts without data'
    }
    case 'condition':
      return `${readable(config.field) || 'Value'} ${OPERATORS[String(config.operator)] ?? ''} ${String(config.operator).endsWith('_empty') ? '' : readable(config.value)}`.trim()
    case 'ai_answer':
      return `Question: ${readable(config.question) || 'not set'}`
    case 'ai_classify':
      return `Text: ${readable(config.text) || 'not set'}`
    case 'create_lead':
      return `From ${readable(config.email) || 'no address yet'}`
    case 'assign_lead':
      return config.agent_email ? `To ${readable(config.agent_email)}` : 'To the agent with fewest open leads'
    case 'update_lead':
      return [config.status && `Status: ${String(config.status)}`, config.note && 'Adds a note'].filter(Boolean).join(', ') || 'Nothing set'
    case 'notify_team':
      return `To ${readable(config.recipients).replace('assigned_agent', 'the assigned agent') || 'nobody yet'}`
    case 'http_request':
      return `${String(config.method ?? 'POST')} ${readable(config.url).replace(/^https:\/\//, '') || 'no address yet'}`
  }
}

/** Edges the run followed: out of a completed step, on its branch, into a step that ran. */
export function followedEdges(edges: Edge[], steps: TraceStep[]): Set<string> {
  const byNode = new Map(steps.map((step) => [step.node_id, step]))

  return new Set(
    edges
      .filter(({ source, target, sourceHandle }) => {
        const from = byNode.get(source)
        const to = byNode.get(target)
        return from?.status === 'completed' && to && to.status !== 'skipped' && (!from.branch || from.branch === sourceHandle)
      })
      .map(({ id }) => id),
  )
}
