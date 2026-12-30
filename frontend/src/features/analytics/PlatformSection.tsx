import { useMutation } from '@tanstack/react-query'
import { UserRoundCog } from 'lucide-react'
import { useState } from 'react'
import { useNavigate } from 'react-router'
import { RankBars } from '../../components/charts/RankBars'
import { StatRow } from '../../components/StatRow'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { SelectField } from '../../components/ui/Field'
import { Panel } from '../../components/ui/Panel'
import { ErrorState, InlineError, Skeleton } from '../../components/ui/States'
import { formatCompact, formatMoney, formatNumber, humanize } from '../../lib/format'
import { homeFor, ROLE_LABEL } from '../../lib/roles'
import type { PlatformWorkspace } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { usePlatform } from '../app/usePlatform'

const PLANS = ['starter', 'pro', 'enterprise'] as const

/** Revenue across all workspaces and access to each of them. Super admins only. */
export function PlatformSection() {
  const { data: platform, isPending, isError, error, refetch } = usePlatform()
  const [target, setTarget] = useState<PlatformWorkspace | null>(null)

  if (isError) {
    return (
      <Panel>
        <ErrorState error={error} onRetry={() => void refetch()} />
      </Panel>
    )
  }
  if (isPending || !platform) {
    return <Skeleton className="h-28 w-full rounded-xl" />
  }

  return (
    <>
      <StatRow
        stats={[
          { label: 'Monthly recurring revenue', value: formatMoney(platform.mrr), detail: 'All workspaces' },
          { label: 'Annual run rate', value: formatMoney(platform.arr), detail: 'Monthly revenue times 12' },
          { label: 'Paying workspaces', value: formatNumber(platform.workspaces_paying), detail: `Of ${formatNumber(platform.workspaces_total)} in total` },
          { label: 'AI tokens used', value: formatCompact(platform.workspaces.reduce((sum, { token_usage }) => sum + token_usage, 0)), detail: 'All workspaces' },
        ]}
      />
      <div className="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
        <Panel flush title="Workspaces">
          <div className="overflow-x-auto border-t border-line">
            <table className="w-full min-w-2xl text-sm">
              <thead className="border-b border-line text-left text-[0.8125rem] text-ink-3">
                <tr>
                  <th className="px-5 py-2.5 font-medium">Name</th>
                  <th className="px-3 py-2.5 font-medium">Plan</th>
                  <th className="px-3 py-2.5 text-right font-medium">MRR</th>
                  <th className="px-3 py-2.5 text-right font-medium">People</th>
                  <th className="px-3 py-2.5 text-right font-medium">Tokens</th>
                  <th className="px-5 py-2.5">
                    <span className="sr-only">Access</span>
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {platform.workspaces.map((workspace) => (
                  <tr key={workspace.id}>
                    <td className="px-5 py-2.5">
                      <span className="font-medium">{workspace.name}</span>{' '}
                      {workspace.status !== 'active' && <Badge tone={workspace.status === 'suspended' ? 'bad' : 'neutral'}>{humanize(workspace.status)}</Badge>}
                    </td>
                    <td className="px-3 py-2.5 text-ink-2">{humanize(workspace.plan)}</td>
                    <td className="px-3 py-2.5 text-right tabular-nums">{formatMoney(workspace.mrr)}</td>
                    <td className="px-3 py-2.5 text-right tabular-nums">{workspace.users}</td>
                    <td className="px-3 py-2.5 text-right tabular-nums">{formatCompact(workspace.token_usage)}</td>
                    <td className="px-5 py-2.5 text-right">
                      <Button size="sm" variant="secondary" disabled={workspace.status === 'suspended'} onClick={() => setTarget(workspace)}>
                        Impersonate
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Panel>
        <Panel title="Revenue by plan" note="Per month">
          <RankBars label="Monthly revenue by plan" rows={PLANS.map((plan) => ({ label: humanize(plan), value: platform.mrr_by_plan[plan] ?? 0 }))} format={formatMoney} />
        </Panel>
      </div>
      {target && <ImpersonateDialog workspace={target} onClose={() => setTarget(null)} />}
    </>
  )
}

function ImpersonateDialog({ workspace, onClose }: { workspace: PlatformWorkspace; onClose: () => void }) {
  const { impersonate } = useAccount()
  const navigate = useNavigate()
  const [role, setRole] = useState<'admin' | 'agent' | 'viewer'>('admin')
  const start = useMutation({
    mutationFn: () => impersonate(workspace.slug, role),
    onSuccess: (session) => navigate(homeFor(session.user.role)),
  })

  return (
    <Dialog
      kind="modal"
      title={`Impersonate at ${workspace.name}`}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button busy={start.isPending} onClick={() => start.mutate()}>
            <UserRoundCog className="size-4" aria-hidden /> Start impersonation
          </Button>
        </>
      }
    >
      <div className="space-y-4">
        {start.error && <InlineError error={start.error} />}
        <p className="text-sm text-ink-2">
          You'll see and change what this person can. It lasts up to 60 minutes and is written to the audit log under your name.
        </p>
        <SelectField label="Act as" value={role} onChange={(event) => setRole(event.target.value as typeof role)}>
          {(['admin', 'agent', 'viewer'] as const).map((value) => (
            <option key={value} value={value}>
              {ROLE_LABEL[value]}
            </option>
          ))}
        </SelectField>
      </div>
    </Dialog>
  )
}
