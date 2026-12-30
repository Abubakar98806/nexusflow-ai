import { useQueryClient } from '@tanstack/react-query'
import { useCallback, useMemo, useRef, useState, type ReactNode } from 'react'
import { api, ApiError, type ApiAuth } from '../lib/api'
import { describeError } from '../lib/errors'
import type { SessionResponse } from '../lib/types'
import { SessionContext, type SessionValue, type StoredSession } from './session-context'
import { useToast } from './toast-context'

const STORAGE_KEY = 'nexusflow.session'

const isLive = (session: StoredSession | null | undefined): session is StoredSession =>
  Boolean(session?.user?.role) && new Date(session!.expiresAt).getTime() > Date.now()

function readSession(): StoredSession | null {
  try {
    const stored = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? 'null') as StoredSession | null
    if (isLive(stored)) {
      return stored
    }
    const origin = (stored as StoredSession | null)?.origin
    return isLive(origin) ? origin : null
  } catch {
    return null
  }
}

function writeSession(session: StoredSession | null) {
  try {
    if (session) {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(session))
    } else {
      window.localStorage.removeItem(STORAGE_KEY)
    }
  } catch {
    // Storage is blocked: the session lasts until the page is closed.
  }
}

const toSession = (response: SessionResponse, origin: StoredSession | null = null): StoredSession => ({
  token: response.token,
  expiresAt: response.expires_at,
  user: response.user,
  workspace: response.workspace,
  selected: null,
  impersonation: response.impersonation,
  origin,
})

export function SessionProvider({ children }: { children: ReactNode }) {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [session, setSession] = useState<StoredSession | null>(readSession)
  const [suspendedToken, setSuspendedToken] = useState<string | null>(null)
  const current = useRef(session)

  const commit = useCallback(
    (next: StoredSession | null) => {
      current.current = next
      writeSession(next)
      setSession(next)
      if (!next) {
        queryClient.clear()
      }
    },
    [queryClient],
  )

  /** A 401: this token is no longer valid. A super admin falls back to their own session. */
  const expire = useCallback(
    (token: string) => {
      const expired = current.current
      if (expired?.token !== token) {
        return
      }

      commit(isLive(expired.origin) ? expired.origin : null)
      toast(
        expired.impersonation
          ? { tone: 'info', title: 'Impersonation ended', detail: 'You are back in your own account.' }
          : { tone: 'warn', title: 'Your session has ended', detail: 'Sign in again to continue.' },
      )
    },
    [commit, toast],
  )

  const toAuth = useCallback(
    (source: StoredSession): ApiAuth => ({
      token: source.token,
      slug: source.user.role === 'super_admin' ? (source.selected?.slug ?? null) : (source.workspace?.slug ?? null),
      onExpired: () => expire(source.token),
      onSuspended: () => setSuspendedToken(source.token),
    }),
    [expire],
  )

  const login = useCallback<SessionValue['login']>(
    async (credentials) => {
      const next = toSession(await api.login(credentials))
      commit(next)
      return next
    },
    [commit],
  )

  const register = useCallback<SessionValue['register']>(
    async (payload) => {
      const next = toSession(await api.register(payload))
      commit(next)
      return next
    },
    [commit],
  )

  const logout = useCallback(() => {
    const active = current.current
    commit(null)
    for (const token of [active?.token, active?.origin?.token]) {
      if (token) {
        // Best effort: the local session is gone either way, and tokens expire on their own.
        void api.logout({ token, slug: null }).catch(() => undefined)
      }
    }
  }, [commit])

  const impersonate = useCallback<SessionValue['impersonate']>(
    async (workspaceSlug, role) => {
      const admin = current.current
      if (admin?.user.role !== 'super_admin') {
        throw new Error('Only a platform owner can impersonate.')
      }

      const next = toSession(await api.impersonate(toAuth(admin), { workspace_slug: workspaceSlug, role }), admin)
      commit(next)
      return next
    },
    [commit, toAuth],
  )

  const stopImpersonation = useCallback<SessionValue['stopImpersonation']>(async () => {
    const active = current.current
    if (!active?.impersonation || !active.origin) {
      return active
    }

    try {
      // The API accepts this call only with the super admin's own token.
      await api.stopImpersonation({ token: active.origin.token, slug: null }, active.impersonation.id)
      commit(active.origin)
      return active.origin
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        commit(null)
        toast({ tone: 'warn', title: 'Your session has ended', detail: 'Sign in again to continue.' })
        return null
      }

      // The impersonation token is still valid, so do not pretend it was revoked.
      toast({ tone: 'bad', title: "Couldn't exit impersonation", detail: describeError(error).detail })
      return active
    }
  }, [commit, toast])

  const selectWorkspace = useCallback<SessionValue['selectWorkspace']>(
    (selected) => {
      if (current.current?.user.role === 'super_admin') {
        commit({ ...current.current, selected })
      }
    },
    [commit],
  )

  const value = useMemo<SessionValue>(
    () => ({
      session,
      suspended: session !== null && suspendedToken === session.token,
      auth: session ? toAuth(session) : null,
      login,
      register,
      logout,
      impersonate,
      stopImpersonation,
      selectWorkspace,
    }),
    [session, suspendedToken, toAuth, login, register, logout, impersonate, stopImpersonation, selectWorkspace],
  )

  return <SessionContext value={value}>{children}</SessionContext>
}
