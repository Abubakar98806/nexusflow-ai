import { BellRing, GitBranch, Globe, MessageSquareQuote, ScanText, UserRoundCheck, UserRoundPen, UserRoundPlus, Zap, type LucideIcon } from 'lucide-react'
import type { NodeConfig, NodeType, TriggerType } from '../../lib/types'

const AI = 'bg-accent-soft text-accent'
const DECISION = 'bg-warn-soft text-warn'
const LEAD = 'bg-good-soft text-good'
const MESSAGE = 'bg-ink/6 text-ink'

interface NodeKind {
  name: string
  about: string
  icon: LucideIcon
  /** Colors of the icon: what the AI does, what decides, what touches leads, what leaves the app. */
  tone: string
  config: NodeConfig
  /** What later steps can read as {{nodes.<id>.<key>}}. */
  outputs: string[]
}

export const NODE_KINDS: Record<NodeType, NodeKind> = {
  trigger: { name: 'Trigger', about: 'The data a run starts with', icon: Zap, tone: 'bg-ink text-white', config: { required_fields: [] }, outputs: [] },
  ai_answer: {
    name: 'Answer from knowledge',
    about: 'Cited answer from your documents',
    icon: MessageSquareQuote,
    tone: AI,
    config: { question: '' },
    outputs: ['answer', 'grounded', 'confidence_score'],
  },
  ai_classify: { name: 'Read sentiment and intent', about: 'From any text', icon: ScanText, tone: AI, config: { text: '' }, outputs: ['sentiment', 'intent'] },
  condition: { name: 'Condition', about: 'Continue on yes or no', icon: GitBranch, tone: DECISION, config: { field: '', operator: 'equals', value: '' }, outputs: ['matched'] },
  create_lead: {
    name: 'Create lead',
    about: 'Scored from the message',
    icon: UserRoundPlus,
    tone: LEAD,
    config: { name: '{{trigger.name}}', email: '{{trigger.email}}', company: '{{trigger.company}}', message: '{{trigger.message}}', source: 'website' },
    outputs: ['is_new', 'score'],
  },
  assign_lead: { name: 'Assign lead', about: 'To a person or the next free agent', icon: UserRoundCheck, tone: LEAD, config: {}, outputs: ['agent_name'] },
  update_lead: { name: 'Update lead', about: 'Change status or add a note', icon: UserRoundPen, tone: LEAD, config: { status: 'contacted' }, outputs: [] },
  notify_team: {
    name: 'Notify team',
    about: 'Send an email',
    icon: BellRing,
    tone: MESSAGE,
    config: { recipients: 'agents', subject: '', message: '' },
    outputs: [],
  },
  http_request: { name: 'HTTP request', about: 'Call another system', icon: Globe, tone: MESSAGE, config: { url: '', method: 'POST' }, outputs: ['status_code'] },
}

/** The trigger is part of every workflow, so it is not offered. */
export const ADDABLE: NodeType[] = ['ai_answer', 'ai_classify', 'condition', 'create_lead', 'assign_lead', 'update_lead', 'notify_team', 'http_request']

export const TRIGGERS: Record<TriggerType, string> = {
  manual: 'Started by hand',
  lead_created: 'New lead',
  lead_updated: 'Lead changed',
  conversation_escalated: 'Question handed over',
  webhook: 'Webhook',
}

/** When a workflow starts, and the data it can count on. */
export const TRIGGER_NOTES: Record<TriggerType, { about: string; fields: string[] }> = {
  manual: { about: 'Runs when someone starts it here or through the API.', fields: [] },
  lead_created: { about: 'Runs by itself for every new lead.', fields: ['lead_id'] },
  lead_updated: { about: 'Runs by itself when someone changes a lead.', fields: ['lead_id', 'changed'] },
  conversation_escalated: { about: 'Runs by itself when the Copilot has no answer.', fields: ['question', 'asked_by', 'conversation_id'] },
  webhook: { about: 'Runs when another system sends JSON or a form to its address.', fields: [] },
}

export const OPERATORS: Record<string, string> = {
  equals: 'is',
  not_equals: 'is not',
  contains: 'contains',
  is_empty: 'is empty',
  is_not_empty: 'is not empty',
  greater_than: 'is greater than',
  greater_or_equal: 'is at least',
  less_than: 'is less than',
  less_or_equal: 'is at most',
}

export const LEAD_FIELDS = ['name', 'email', 'company', 'status', 'score', 'sentiment', 'intent', 'deal_value', 'message']
