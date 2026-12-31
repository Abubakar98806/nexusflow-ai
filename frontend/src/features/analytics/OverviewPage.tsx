import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { CircleAlert, CircleCheck } from 'lucide-react'
import { Link } from 'react-router'
import { DailyBars } from '../../components/charts/DailyBars'
import { StatRow } from '../../components/StatRow'
import { Panel } from '../../components/ui/Panel'
import { EmptyState, ErrorState, Loading, Skeleton } from '../../components/ui/States'
import { api } from '../../lib/api'
import { formatCompactMoney, formatDateTime, formatMoney, formatNumber, formatPercent, humanize, plural } from '../../lib/format'
import type { Lead, Workflow } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { Page, PageHeader } from '../app/PageHeader'
import { HOT_SCORE } from '../leads/lead-labels'
import { ScoreMeter } from '../leads/LeadParts'
import { TRIGGERS } from '../workflows/node-catalog'
import { useWorkflows } from '../workflows/useWorkflows'
import { changeSince } from './change'
import { PlatformSection } from './PlatformSection'
import { byOutcome, OUTCOME_SERIES, useAnalytics } from './useAnalytics'

const DAYS = 30
const COMPARED = { since: `the ${DAYS} days before` }

export default function OverviewPage() {
  const { auth, scope, session } = useAccount()
  const analytics = useAnalytics(DAYS)
  const workflows = useWorkflows()
  const hotLeads = useQuery({
    queryKey: [scope, 'leads', 'hot'],
    queryFn: () => api.leads(auth, { min_score: HOT_SCORE, open: 1, sort: 'score', direction: 'desc', per_page: 6 }),
    placeholderData: keepPreviousData,
  })
  const isPlatformOwner = session.user.role === 'super_admin'
  const name = session.workspace?.name ?? session.selected?.name ?? 'All workspaces'
  const data = analytics.data

  return (
    <Page>
      <PageHeader title="Overview" detail={`${name}, last ${DAYS} days`} />

      {isPlatformOwner && <PlatformSection />}
      {isPlatformOwner && <h2 className="pt-3 text-base font-semibold">Activity in {session.selected?.name ?? 'all workspaces'}</h2>}

      {analytics.isError && (
        <Panel>
          <ErrorState error={analytics.error} onRetry={() => void analytics.refetch()} />
        </Panel>
      )}
      {analytics.isPending && <Skeleton className="h-28 w-full rounded-xl" />}
      {data && (
        <StatRow
          stats={[
            {
              label: 'Resolved by AI',
              value: formatPercent(data.ai.deflection_rate),
              detail: `${formatNumber(data.ai.resolved_by_ai)} of ${plural(data.ai.conversations, 'conversation')}`,
              change: changeSince(data.ai.deflection_rate, data.previous.ai.deflection_rate, { ...COMPARED, isRate: true }),
            },
            { label: 'Open pipeline', value: formatCompactMoney(data.leads.open_pipeline), detail: `${formatNumber(data.leads.hot)} hot of ${plural(data.leads.total, 'lead')}` },
            {
              label: 'New leads',
              value: formatNumber(data.leads.added),
              detail: `Average score ${data.leads.avg_score}`,
              change: changeSince(data.leads.added, data.previous.leads.added, COMPARED),
            },
            {
              label: 'Workflow runs',
              value: formatNumber(data.workflows.executions),
              detail: data.workflows.executions > 0 ? `${formatPercent(data.workflows.success_rate)} completed` : 'None in this period',
              change: changeSince(data.workflows.executions, data.previous.workflows.executions, COMPARED),
            },
          ]}
        />
      )}

      <div className="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
        <Panel title="Conversations" note="Per day, by who closed them">
          {analytics.isPending && <Loading />}
          {data &&
            (data.ai.conversations > 0 ? (
              <DailyBars label="Conversations per day" rows={byOutcome(data.daily)} series={[...OUTCOME_SERIES]} height={262} />
            ) : (
              <EmptyState title="No conversations yet">Questions asked in the Copilot are counted here.</EmptyState>
            ))}
        </Panel>

        <Panel
          flush
          title="Hot leads"
          action={
            <Link to="/app/leads" className="text-[0.8125rem] font-medium text-accent hover:underline">
              All leads
            </Link>
          }
        >
          {hotLeads.isPending && <Loading />}
          {hotLeads.isError && <ErrorState error={hotLeads.error} onRetry={() => void hotLeads.refetch()} />}
          {hotLeads.data && <HotLeads leads={hotLeads.data.data} />}
        </Panel>
      </div>

      <Panel
        flush
        title="Workflows"
        action={
          <Link to="/app/workflows" className="text-[0.8125rem] font-medium text-accent hover:underline">
            Open builder
          </Link>
        }
      >
        {workflows.isPending && <Loading />}
        {workflows.isError && <ErrorState error={workflows.error} onRetry={() => void workflows.refetch()} />}
        {workflows.data && <WorkflowTable workflows={workflows.data.data} />}
      </Panel>
    </Page>
  )
}

function HotLeads({ leads }: { leads: Lead[] }) {
  if (leads.length === 0) {
    return <EmptyState title="No hot leads right now" />
  }

  return (
    <ul className="divide-y divide-line border-t border-line">
      {leads.map((lead) => (
        <li key={lead.id}>
          <Link to={`/app/leads?lead=${lead.id}`} className="flex items-center gap-4 px-5 py-2.5 text-sm hover:bg-plane">
            <span className="min-w-0 flex-1">
              <span className="block truncate font-medium">{lead.name}</span>
              <span className="block truncate text-[0.8125rem] text-ink-3">{lead.company}</span>
            </span>
            <span className="tabular-nums">{formatMoney(lead.deal_value)}</span>
            <ScoreMeter score={lead.score} />
          </Link>
        </li>
      ))}
    </ul>
  )
}

function WorkflowTable({ workflows }: { workflows: Workflow[] }) {
  if (workflows.length === 0) {
    return <EmptyState title="No workflows yet">Build one to route leads or answer complaints.</EmptyState>
  }

  return (
    <div className="overflow-x-auto border-t border-line">
      <table className="w-full min-w-2xl text-sm">
        <thead className="border-b border-line text-left text-[0.8125rem] text-ink-3">
          <tr>
            <th className="px-5 py-2.5 font-medium">Name</th>
            <th className="px-3 py-2.5 font-medium">Trigger</th>
            <th className="px-3 py-2.5 text-right font-medium">Runs</th>
            <th className="px-3 py-2.5 font-medium">Last result</th>
            <th className="px-5 py-2.5 font-medium">Last run</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-line">
          {workflows.map((workflow) => (
            <tr key={workflow.id}>
              <td className="px-5 py-3">
                <Link to={`/app/workflows?id=${workflow.id}`} className="font-medium hover:underline">
                  {workflow.name}
                </Link>
                {!workflow.is_active && <span className="ml-2 text-[0.8125rem] text-ink-3">Paused</span>}
              </td>
              <td className="px-3 py-3 text-ink-2">{TRIGGERS[workflow.trigger_type]}</td>
              <td className="px-3 py-3 text-right tabular-nums">{formatNumber(workflow.runs_count)}</td>
              <td className="px-3 py-3">
                {workflow.last_run === null ? (
                  <span className="text-ink-3">–</span>
                ) : workflow.last_run.status === 'failed' ? (
                  <span className="inline-flex items-center gap-1.5 text-bad">
                    <CircleAlert className="size-4" aria-hidden /> Failed
                  </span>
                ) : (
                  <span className="inline-flex items-center gap-1.5 text-good">
                    <CircleCheck className="size-4" aria-hidden /> {humanize(workflow.last_run.status)}
                  </span>
                )}
              </td>
              <td className="px-5 py-3 whitespace-nowrap text-ink-2">{workflow.last_run_at ? formatDateTime(workflow.last_run_at) : 'Never'}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
