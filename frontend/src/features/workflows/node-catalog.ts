import { BellRing, GitBranch, Globe, MessageSquareQuote, ScanText, UserRoundCheck, UserRoundPen, Zap, type LucideIcon } from 'lucide-react'
import type { NodeConfig, NodeType, TriggerType } from '../../lib/types'

interface NodeKind {
  name: string
  about: string
  icon: LucideIcon
  config: NodeConfig
  /** What later steps can read as {{nodes.<id>.<key>}}. */
  outputs: string[]
}

export const NODE_KINDS: Record<NodeType, NodeKind> = {
  trigger: { name: 'Trigger', about: 'The data a run starts with', icon: Zap, config: { required_fields: [] }, outputs: [] },
  ai_answer: {
    name: 'Answer from knowledge',
    about: 'Cited answer from your documents',
    icon: MessageSquareQuote,
    config: { question: '' },
    outputs: ['answer', 'grounded', 'confidence_score'],
  },
  ai_classify: { name: 'Read sentiment and intent', about: 'From any text', icon: ScanText, config: { text: '' }, outputs: ['sentiment', 'intent'] },
  condition: { name: 'Condition', about: 'Continue on yes or no', icon: GitBranch, config: { field: '', operator: 'equals', value: '' }, outputs: ['matched'] },
  assign_lead: { name: 'Assign lead', about: 'To a person or the next free agent', icon: UserRoundCheck, config: {}, outputs: ['agent_name'] },
  update_lead: { name: 'Update lead', about: 'Change status or add a note', icon: UserRoundPen, config: { status: 'contacted' }, outputs: [] },
  notify_team: {
    name: 'Notify team',
    about: 'Send an email',
    icon: BellRing,
    config: { recipients: 'agents', subject: '', message: '' },
    outputs: [],
  },
  http_request: { name: 'HTTP request', about: 'Call another system', icon: Globe, config: { url: '', method: 'POST' }, outputs: ['status_code'] },
}

/** The trigger is part of every workflow, so it is not offered. */
export const ADDABLE: NodeType[] = ['ai_answer', 'ai_classify', 'condition', 'assign_lead', 'update_lead', 'notify_team', 'http_request']

export const TRIGGERS: Record<TriggerType, string> = {
  manual: 'Started by hand',
  lead_created: 'New lead',
  lead_updated: 'Lead changed',
  conversation_escalated: 'Conversation escalated',
  webhook: 'Webhook',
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
