import { useQuery } from '@tanstack/react-query'
import { Menu } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { Logo } from '../../components/Logo'
import { Button, IconButton } from '../../components/ui/Button'
import { api } from '../../lib/api'
import { permissionsFor } from '../../lib/roles'
import { AccountContext, useSession, type AccountValue } from '../../state/session-context'
import { ImpersonationBanner } from './ImpersonationBanner'
import { Sidebar } from './Sidebar'

/** Everything below /app: requires a session and provides the account to the screens. */
export function AppLayout() {
  const { session, auth, ...actions } = useSession()
  const { suspended, login, register, logout, impersonate, stopImpersonation, selectWorkspace } = actions
  const location = useLocation()
  const [isMenuOpen, setMenuOpen] = useState(false)

  const account = useMemo<AccountValue | null>(
    () =>
      session && auth
        ? {
            session,
            auth,
            suspended,
            login,
            register,
            logout,
            impersonate,
            stopImpersonation,
            selectWorkspace,
            can: permissionsFor(session.user.role),
            scope: `${session.user.id}:${auth.slug ?? 'all'}`,
            hasWorkspace: auth.slug !== null,
          }
        : null,
    [session, auth, suspended, login, register, logout, impersonate, stopImpersonation, selectWorkspace],
  )

  // Confirms the stored token is still accepted; a 401 or 402 is handled by the session.
  useQuery({
    queryKey: [account?.scope, 'me', session?.token],
    queryFn: () => api.me(auth!),
    enabled: auth !== null,
    staleTime: 5 * 60_000,
  })

  if (!account) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />
  }

  return (
    <AccountContext value={account}>
      <div className="flex h-dvh flex-col bg-plane">
        <ImpersonationBanner />
        <div className="flex min-h-0 flex-1">
          <Sidebar isOpen={isMenuOpen} onClose={() => setMenuOpen(false)} />
          <div className="flex min-w-0 flex-1 flex-col">
            <div className="flex h-13 shrink-0 items-center gap-2 border-b border-line bg-surface px-3 lg:hidden">
              <IconButton label="Open menu" onClick={() => setMenuOpen(true)}>
                <Menu className="size-5" />
              </IconButton>
              <Logo className="text-sm" />
            </div>
            {suspended ? <SuspendedScreen name={session?.workspace?.name} onSignOut={logout} /> : <Outlet key={account.scope} />}
          </div>
        </div>
      </div>
    </AccountContext>
  )
}

function SuspendedScreen({ name, onSignOut }: { name?: string; onSignOut: () => void }) {
  return (
    <main className="grid flex-1 place-items-center px-6 text-center">
      <title>Workspace suspended · NexusFlow AI</title>
      <div>
        <h1 className="text-xl font-semibold tracking-tight">{name ?? 'This workspace'} is suspended</h1>
        <p className="mx-auto mt-2 max-w-sm text-ink-2">
          Your data is safe, but nobody can open it until the subscription is active again. The workspace owner can settle this.
        </p>
        <Button variant="secondary" className="mt-5" onClick={onSignOut}>
          Sign out
        </Button>
      </div>
    </main>
  )
}
