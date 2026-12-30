import { BookOpenText, ChartLine, LayoutDashboard, Lock, LogOut, MessageSquareQuote, Users, Workflow, X } from 'lucide-react'
import { NavLink, useNavigate } from 'react-router'
import { Logo } from '../../components/Logo'
import { IconButton } from '../../components/ui/Button'
import { cn } from '../../lib/cn'
import { humanize, initials } from '../../lib/format'
import { ROLE_LABEL } from '../../lib/roles'
import { useAccount } from '../../state/session-context'
import { WorkspaceSwitcher } from './WorkspaceSwitcher'

const NAV = [
  { to: '/app/overview', label: 'Overview', icon: LayoutDashboard },
  { to: '/app/copilot', label: 'Copilot', icon: MessageSquareQuote },
  { to: '/app/workflows', label: 'Workflows', icon: Workflow },
  { to: '/app/knowledge', label: 'Knowledge', icon: BookOpenText },
  { to: '/app/leads', label: 'Leads', icon: Users },
  { to: '/app/analytics', label: 'Analytics', icon: ChartLine },
]

export function Sidebar({ isOpen, onClose }: { isOpen: boolean; onClose: () => void }) {
  const { session, can, logout } = useAccount()
  const navigate = useNavigate()
  const { user, workspace } = session

  return (
    <>
      {isOpen && <button type="button" aria-label="Close menu" onClick={onClose} className="fixed inset-0 z-30 bg-ink/40 lg:hidden" />}
      <aside
        className={cn(
          'z-40 flex w-60 shrink-0 flex-col border-r border-line bg-surface max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:shadow-pop',
          !isOpen && 'max-lg:hidden',
        )}
      >
        <div className="flex h-15 items-center justify-between px-4">
          <Logo className="text-[0.9375rem]" />
          <IconButton label="Close menu" onClick={onClose} className="lg:hidden">
            <X className="size-4" />
          </IconButton>
        </div>

        <div className="px-3 pb-3">
          {workspace ? (
            <div className="rounded-lg border border-line px-3 py-2">
              <p className="truncate text-sm font-medium">{workspace.name}</p>
              <p className="text-xs text-ink-3">
                {humanize(workspace.plan)} plan{workspace.status === 'trialing' ? ', trial' : ''}
              </p>
            </div>
          ) : (
            <WorkspaceSwitcher />
          )}
        </div>

        <nav aria-label="Main" className="flex-1 space-y-0.5 overflow-y-auto px-3">
          {NAV.map(({ to, label, icon: Icon }) => {
            const isLocked = to === '/app/copilot' && !can.ask
            return (
              <NavLink
                key={to}
                to={to}
                onClick={onClose}
                className={({ isActive }) =>
                  cn(
                    'flex h-9 items-center gap-2.5 rounded-lg px-3 text-sm font-medium transition-colors',
                    isActive ? 'bg-ink/6 text-ink' : 'text-ink-2 hover:bg-ink/4 hover:text-ink',
                  )
                }
              >
                <Icon className="size-4" aria-hidden />
                {label}
                {isLocked && <Lock className="ml-auto size-3.5 text-ink-3" aria-label="Not available for viewers" />}
              </NavLink>
            )
          })}
        </nav>

        <div className="flex items-center gap-2.5 border-t border-line p-3">
          <span aria-hidden className="grid size-8 shrink-0 place-items-center rounded-full bg-ink text-xs font-medium text-white">
            {initials(user.name)}
          </span>
          <div className="min-w-0 flex-1">
            <p className="truncate text-sm font-medium">{user.name}</p>
            <p className="truncate text-xs text-ink-3">{ROLE_LABEL[user.role]}</p>
          </div>
          <IconButton
            label="Sign out"
            onClick={() => {
              logout()
              navigate('/login')
            }}
          >
            <LogOut className="size-4" />
          </IconButton>
        </div>
      </aside>
    </>
  )
}
