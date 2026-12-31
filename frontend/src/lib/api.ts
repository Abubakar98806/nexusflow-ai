import axios, { AxiosError, type AxiosRequestConfig } from 'axios'
import { API_BASE_URL } from './config'
import type {
  AnalyticsOverview,
  AskResponse,
  Conversation,
  ConversationSummary,
  KnowledgeDocument,
  KnowledgeDocumentText,
  Lead,
  LeadFilters,
  LeadPatch,
  MeResponse,
  NewLead,
  Paginated,
  RegisterPayload,
  Role,
  SessionResponse,
  TeamMember,
  Workflow,
  WorkflowPayload,
  WorkflowRun,
} from './types'

/** Credentials for a call. A null slug omits X-Workspace-Slug: the super admin's view across workspaces. */
export interface ApiAuth {
  token: string
  slug: string | null
  onExpired?: () => void
  onSuspended?: () => void
}

export class ApiError extends Error {
  readonly status: number
  readonly errors: Record<string, string[]>
  /** Seconds to wait after a 429. */
  readonly retryAfter: number | null

  constructor(message: string, status: number, errors: Record<string, string[]> = {}, retryAfter: number | null = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
    this.retryAfter = retryAfter
  }

  field(name: string): string | undefined {
    return this.errors[name]?.[0]
  }
}

const DEFAULT_RETRY_SECONDS = 30

const http = axios.create({ baseURL: API_BASE_URL, timeout: 90_000, headers: { Accept: 'application/json' } })

function toApiError(error: unknown): ApiError {
  if (!(error instanceof AxiosError) || !error.response) {
    return new ApiError('The server did not respond. Check your connection and try again.', 0)
  }

  const { status, data, headers } = error.response
  const body = (data ?? {}) as { message?: string; errors?: Record<string, string[]> }
  const retryAfter = Number(headers['retry-after'])

  return new ApiError(
    body.message || error.message,
    status,
    body.errors ?? {},
    status === 429 ? (retryAfter > 0 ? retryAfter : DEFAULT_RETRY_SECONDS) : null,
  )
}

async function request<T>(config: AxiosRequestConfig, auth?: ApiAuth): Promise<T> {
  const headers: Record<string, string> = {}

  if (auth) {
    headers.Authorization = `Bearer ${auth.token}`
    if (auth.slug) {
      headers['X-Workspace-Slug'] = auth.slug
    }
  }

  try {
    return (await http.request<T>({ ...config, headers })).data
  } catch (error) {
    const apiError = toApiError(error)
    if (apiError.status === 401) {
      auth?.onExpired?.()
    }
    if (apiError.status === 402) {
      auth?.onSuspended?.()
    }
    throw apiError
  }
}

const clean = (params: object) => Object.fromEntries(Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined))

const unwrap = async <T>(response: Promise<{ data: T }>): Promise<T> => (await response).data

export const api = {
  ping: () => request<{ status: string; service: string; time: string }>({ url: '/ping', timeout: 60_000 }),

  login: (data: { email: string; password: string }) => request<SessionResponse>({ method: 'POST', url: '/login', data }),
  register: (data: RegisterPayload) => request<SessionResponse>({ method: 'POST', url: '/register', data }),
  me: (auth: ApiAuth) => request<MeResponse>({ url: '/me' }, auth),
  logout: (auth: ApiAuth) => request<{ status: string }>({ method: 'POST', url: '/logout' }, auth),

  impersonate: (auth: ApiAuth, data: { workspace_slug: string; role: Exclude<Role, 'super_admin'> }) =>
    request<SessionResponse>({ method: 'POST', url: '/admin/impersonate', data }, auth),
  stopImpersonation: (auth: ApiAuth, impersonationId: number) =>
    request<{ status: string; ended: number }>({ method: 'POST', url: '/admin/stop-impersonation', data: { impersonation_id: impersonationId } }, auth),

  knowledge: (auth: ApiAuth, params: { search?: string; category?: string; page?: number; per_page?: number }) =>
    request<Paginated<KnowledgeDocument>>({ url: '/knowledge', params: clean(params) }, auth),
  document: (auth: ApiAuth, id: number) => unwrap(request<{ data: KnowledgeDocumentText }>({ url: `/knowledge/${id}` }, auth)),
  addKnowledge: (auth: ApiAuth, document: { title: string; category: string; content?: string; file?: File }) => {
    const { title, category, content, file } = document
    if (!file) {
      return unwrap(request<{ data: KnowledgeDocument }>({ method: 'POST', url: '/knowledge', data: { title, category, content } }, auth))
    }

    const form = new FormData()
    form.append('title', title)
    form.append('category', category)
    form.append('file', file)

    return unwrap(request<{ data: KnowledgeDocument }>({ method: 'POST', url: '/knowledge', data: form }, auth))
  },
  deleteKnowledge: (auth: ApiAuth, id: number) => request<void>({ method: 'DELETE', url: `/knowledge/${id}` }, auth),

  ask: (auth: ApiAuth, data: { question: string; conversation_id: number | null }) => request<AskResponse>({ method: 'POST', url: '/ai/ask', data }, auth),
  conversations: (auth: ApiAuth, params: { page: number; per_page: number }) => request<Paginated<ConversationSummary>>({ url: '/ai/conversations', params }, auth),
  conversation: (auth: ApiAuth, id: number) => unwrap(request<{ data: Conversation }>({ url: `/ai/conversations/${id}` }, auth)),

  workflows: (auth: ApiAuth) => request<Paginated<Workflow>>({ url: '/workflows', params: { per_page: 100 } }, auth),
  createWorkflow: (auth: ApiAuth, data: WorkflowPayload) => unwrap(request<{ data: Workflow }>({ method: 'POST', url: '/workflows', data }, auth)),
  updateWorkflow: (auth: ApiAuth, id: number, data: Partial<WorkflowPayload>) =>
    unwrap(request<{ data: Workflow }>({ method: 'PUT', url: `/workflows/${id}`, data }, auth)),
  renewWebhook: (auth: ApiAuth, id: number) => unwrap(request<{ data: Workflow }>({ method: 'POST', url: `/workflows/${id}/webhook` }, auth)),
  workflowRuns: (auth: ApiAuth, id: number) => request<Paginated<WorkflowRun>>({ url: `/workflows/${id}/runs` }, auth),
  executeWorkflow: (auth: ApiAuth, id: number, payload: Record<string, unknown>) =>
    unwrap(request<{ data: WorkflowRun }>({ method: 'POST', url: `/workflows/${id}/execute`, data: { payload } }, auth)),

  team: (auth: ApiAuth) => unwrap(request<{ data: TeamMember[] }>({ url: '/team' }, auth)),

  leads: (auth: ApiAuth, filters: LeadFilters) => request<Paginated<Lead>>({ url: '/leads', params: clean(filters) }, auth),
  addLead: (auth: ApiAuth, data: NewLead) => unwrap(request<{ data: Lead }>({ method: 'POST', url: '/leads', data }, auth)),
  updateLead: (auth: ApiAuth, id: number, data: LeadPatch) => unwrap(request<{ data: Lead }>({ method: 'PATCH', url: `/leads/${id}`, data }, auth)),

  analytics: (auth: ApiAuth, days: number) => request<AnalyticsOverview>({ url: '/analytics/overview', params: { days } }, auth),
}
