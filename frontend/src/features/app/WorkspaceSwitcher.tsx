import { ArrowRight } from 'lucide-react'
import { useLocation, useNavigate } from 'react-router'
import { controlClass } from '../../components/ui/control-class'
import { ErrorState, Loading } from '../../components/ui/States'
import { humanize, plural } from '../../lib/format'
import { useAccount } from '../../state/session-context'
import { usePlatform } from './usePlatform'

/** Super admins: choose which workspace the X-Workspace-Slug header names, or none for all of them. */
export function WorkspaceSwitcher() {
  const { session, selectWorkspace } = useAccount()
  const { data: platform } = usePlatform()
  const { pathname, search } = useLocation()
  const navigate = useNavigate()
  const { selected } = session
  const workspaces = platform?.workspaces ?? (selected ? [selected] : [])

  return (
    <select
      aria-label="Workspace"
      className={controlClass(false, 'h-10 font-medium')}
      value={selected?.slug ?? ''}
      onChange={(event) => {
        const workspace = workspaces.find(({ slug }) => slug === event.target.value)
        selectWorkspace(workspace ? { slug: workspace.slug, name: workspace.name } : null)
        // The query names a record of the workspace being left.
        if (search) {
          navigate(pathname, { replace: true })
        }
      }}
    >
      <option value="">All workspaces</option>
      {workspaces.map(({ slug, name }) => (
        <option key={slug} value={slug}>
          {name}
        </option>
      ))}
    </select>
  )
}

/** Stands in for a screen that works inside one workspace while a super admin is looking at all of them. */
export function ChooseWorkspace({ purpose }: { purpose: string }) {
  const { selectWorkspace } = useAccount()
  const { data: platform, error, refetch } = usePlatform()

  return (
    <main className="grid flex-1 place-items-center overflow-y-auto px-6 py-12">
      <div className="w-full max-w-md">
        <h1 className="text-xl font-semibold tracking-tight">Choose a workspace</h1>
        <p className="mt-1.5 text-ink-2">{purpose}</p>
        {error && <ErrorState error={error} onRetry={() => void refetch()} />}
        {!platform && !error && <Loading />}
        {platform && (
          <ul className="mt-5 divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
            {platform.workspaces.map((workspace) => (
              <li key={workspace.id}>
                <button
                  type="button"
                  onClick={() => selectWorkspace({ slug: workspace.slug, name: workspace.name })}
                  className="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-plane"
                >
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium">{workspace.name}</span>
                    <span className="text-[0.8125rem] text-ink-3">
                      {humanize(workspace.plan)} plan, {plural(workspace.users, 'person', 'people')}
                    </span>
                  </span>
                  <ArrowRight className="size-4 text-ink-3" aria-hidden />
                </button>
              </li>
            ))}
          </ul>
        )}
      </div>
    </main>
  )
}
