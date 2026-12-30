import { createContext, useContext } from 'react'
import type { ApiAuth } from '../lib/api'
import type { Permissions } from '../lib/roles'
import type { Impersonation, RegisterPayload, Role, User, Workspace } from '../lib/types'

export interface StoredSession {
  token: string
  expiresAt: string
  user: User
  /** The user's own workspace; null for a super admin. */
  workspace: Workspace | null
  /** Super admins only: the workspace they are working in, or null for all of them. */
  selected: { slug: string; name: string } | null
  impersonation: Impersonation | null
  /** While impersonating: the super admin's own session, which ends the impersonation and is restored after it. */
  origin: StoredSession | null
}

export interface SessionValue {
  session: StoredSession | null
  suspended: boolean
  login: (credentials: { email: string; password: string }) => Promise<StoredSession>
  register: (payload: RegisterPayload) => Promise<StoredSession>
  logout: () => void
  impersonate: (workspaceSlug: string, role: Exclude<Role, 'super_admin'>) => Promise<StoredSession>
  stopImpersonation: () => Promise<StoredSession | null>
  selectWorkspace: (workspace: StoredSession['selected']) => void
  auth: ApiAuth | null
}

export const SessionContext = createContext<SessionValue | null>(null)

export function useSession(): SessionValue {
  const value = useContext(SessionContext)
  if (!value) {
    throw new Error('useSession must be used inside <SessionProvider>')
  }

  return value
}

export interface AccountValue extends Omit<SessionValue, 'session' | 'auth'> {
  session: StoredSession
  auth: ApiAuth
  can: Permissions
  /** Identifies the person and workspace behind cached data, so nothing carries over between accounts. */
  scope: string
  /** False only for a super admin who has not chosen a workspace; the API then refuses changes. */
  hasWorkspace: boolean
}

export const AccountContext = createContext<AccountValue | null>(null)

/** The signed-in account. For screens below /app. */
export function useAccount(): AccountValue {
  const value = useContext(AccountContext)
  if (!value) {
    throw new Error('useAccount must be used below /app')
  }

  return value
}
