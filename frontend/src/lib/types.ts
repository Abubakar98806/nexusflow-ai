/* Shapes returned by the Laravel API (backend/app/Http/Resources and Controllers/Api). */

export type Role = 'super_admin' | 'admin' | 'agent' | 'viewer'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  job_title: string | null
  workspace_id: number | null
  last_login_at: string | null
}

export interface Workspace {
  id: number
  name: string
  slug: string
  industry: string | null
  plan: 'starter' | 'pro' | 'enterprise'
  status: 'trialing' | 'active' | 'suspended'
  timezone: string
}

export interface Impersonation {
  id: number
  impersonator: { id: number; name: string; email: string }
}

export interface MeResponse {
  user: User
  workspace: Workspace | null
  impersonation: Impersonation | null
}

export interface SessionResponse extends MeResponse {
  token: string
  token_type: string
  expires_at: string
}

export interface RegisterPayload {
  workspace_name: string
  name: string
  email: string
  password: string
  industry?: string
  timezone?: string
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null }
}

export interface KnowledgeDocument {
  id: number
  workspace_id: number
  title: string
  category: string
  status: 'processing' | 'indexed'
  token_count: number
  chunk_count: number
  created_by: { id: number; name: string } | null
  created_at: string
  updated_at: string
}

export interface KnowledgePassage {
  /** The number citations point at, from 0. */
  chunk_index: number
  content: string
  token_count: number
}

export interface KnowledgeDocumentText extends KnowledgeDocument {
  chunks: KnowledgePassage[]
}

export interface Citation {
  document_id: number
  document_title: string
  chunk_index: number
  snippet: string
  relevance_score: number
}

export interface TokenUsage {
  prompt_tokens: number
  completion_tokens: number
  total_tokens: number
}

export type ConversationStatus = 'resolved' | 'escalated'

export interface AskResponse {
  conversation_id: number
  conversation_status: ConversationStatus
  message_id: number
  answer: string
  grounded: boolean
  citations: Citation[]
  confidence_score: number
  latency_ms: number
  provider: string
  model: string
  usage: TokenUsage
}

export interface ConversationSummary {
  id: number
  title: string
  status: ConversationStatus
  created_at: string
  updated_at: string
}

export interface QuestionMessage {
  id: number
  role: 'user'
  content: string
  created_at: string
}

export interface AnswerMessage {
  id: number
  role: 'assistant'
  content: string
  grounded: boolean
  citations: Citation[]
  confidence_score: number
  latency_ms: number
  provider: string
  model: string
  usage: TokenUsage
  created_at: string
}

export type ConversationMessage = QuestionMessage | AnswerMessage

/** Messages are oldest first. */
export interface Conversation extends ConversationSummary {
  messages: ConversationMessage[]
}

export interface TeamMember {
  id: number
  name: string
  email: string
  role: Role
  job_title: string | null
}

export type NodeType = 'trigger' | 'condition' | 'ai_answer' | 'ai_classify' | 'create_lead' | 'update_lead' | 'assign_lead' | 'notify_team' | 'http_request'

export type TriggerType = 'manual' | 'lead_created' | 'lead_updated' | 'conversation_escalated' | 'webhook'

export type NodeConfig = Record<string, unknown>

export interface GraphNode {
  id: string
  type: NodeType
  position: { x: number; y: number }
  /** PHP encodes an empty config as [] rather than {}. */
  data?: { label?: string; config?: NodeConfig | [] }
}

export interface GraphEdge {
  id: string
  source: string
  target: string
  sourceHandle?: string | null
  label?: string | null
}

export interface TraceStep {
  step: number
  node_id: string
  node_type: NodeType
  label: string
  status: 'completed' | 'failed' | 'skipped'
  started_at?: string
  input?: unknown
  output?: Record<string, unknown>
  branch?: string | null
  error?: string
  reason?: string
  duration_ms?: number
}

export interface WorkflowRun {
  id: number
  workflow_id: number
  status: 'running' | 'completed' | 'failed'
  /** Null for runs that started by themselves. */
  started_by: string | null
  trigger_payload: Record<string, unknown>
  execution_trace: TraceStep[]
  duration_ms: number | null
  created_at: string
}

export interface Workflow {
  id: number
  workspace_id: number
  name: string
  description: string | null
  trigger_type: TriggerType
  /** Only sent to people who can edit workflows. */
  webhook_token?: string | null
  is_active: boolean
  nodes: GraphNode[]
  edges: GraphEdge[]
  runs_count: number
  last_run_at: string | null
  last_run: WorkflowRun | null
  created_at: string
  updated_at: string
}

export interface WorkflowPayload {
  name: string
  description: string | null
  trigger_type: TriggerType
  is_active: boolean
  nodes: GraphNode[]
  edges: GraphEdge[]
}

export type LeadStatus = 'new' | 'contacted' | 'qualified' | 'proposal' | 'won' | 'lost'
export type LeadSentiment = 'positive' | 'neutral' | 'negative'
export type LeadIntent = 'purchase' | 'pricing' | 'integration' | 'support' | 'cancellation' | 'information'

export interface Lead {
  id: number
  workspace_id: number
  name: string
  email: string
  company: string
  job_title: string | null
  company_size: number | null
  source: string
  status: LeadStatus
  score: number
  sentiment: LeadSentiment
  intent: LeadIntent
  score_factors: Array<{ label: string; points: number }> | null
  deal_value: number
  message: string | null
  notes: string | null
  assigned_agent: { id: number; name: string; email: string } | null
  last_activity_at: string | null
  created_at: string
}

export interface NewLead {
  name: string
  email: string
  company: string
  job_title: string | null
  company_size: number | null
  source: string
  deal_value: number | null
  message: string | null
}

export interface LeadPatch {
  status?: LeadStatus
  assigned_agent_id?: number | null
  deal_value?: number
  message?: string | null
  notes?: string | null
}

export interface LeadFilters {
  search?: string
  status?: LeadStatus | ''
  sentiment?: LeadSentiment | ''
  intent?: LeadIntent | ''
  min_score?: number | ''
  /** 1 leaves out leads that were won or lost. */
  open?: 1
  sort?: 'score' | 'deal_value_cents' | 'last_activity_at' | 'created_at' | 'name'
  direction?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface DailyMetrics {
  date: string
  conversations: number
  deflection_rate: number | null
  avg_response_latency_ms: number
  tokens: number
  workflow_executions: number
}

export interface PlatformWorkspace {
  id: number
  name: string
  slug: string
  plan: Workspace['plan']
  status: Workspace['status']
  mrr: number
  users: number
  token_usage: number
}

export interface PlatformMetrics {
  mrr: number
  arr: number
  currency: string
  workspaces_total: number
  workspaces_paying: number
  mrr_by_plan: Partial<Record<Workspace['plan'], number>>
  workspaces: PlatformWorkspace[]
}

export interface AnalyticsOverview {
  period: { days: number; from: string; to: string }
  ai: {
    conversations: number
    resolved_by_ai: number
    escalated: number
    deflection_rate: number | null
    answers: number
    avg_response_latency_ms: number
    avg_confidence_score: number
    token_usage: { prompt: number; completion: number; total: number }
  }
  workflows: { executions: number; completed: number; failed: number; success_rate: number | null; avg_duration_ms: number }
  leads: {
    /** Leads that arrived in this period; the other figures count every lead. */
    added: number
    total: number
    hot: number
    avg_score: number
    open_pipeline: number
    by_status: Partial<Record<LeadStatus, number>>
    by_sentiment: Partial<Record<LeadSentiment, number>>
    by_intent: Partial<Record<LeadIntent, number>>
  }
  knowledge: { documents: number; tokens: number }
  daily: DailyMetrics[]
  /** The same number of days before this period. */
  previous: {
    ai: { conversations: number; deflection_rate: number | null; answers: number; avg_response_latency_ms: number }
    workflows: { executions: number; success_rate: number | null }
    leads: { added: number }
  }
  platform: PlatformMetrics | null
}
