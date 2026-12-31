import { useState } from 'react'
import { DailyBars } from '../../components/charts/DailyBars'
import { DailyLine } from '../../components/charts/DailyLine'
import { RankBars } from '../../components/charts/RankBars'
import { StatRow } from '../../components/StatRow'
import { Panel } from '../../components/ui/Panel'
import { Segmented } from '../../components/ui/Segmented'
import { ErrorState, Loading } from '../../components/ui/States'
import { cn } from '../../lib/cn'
import { formatCompact, formatDay, formatMs, formatNumber, formatPercent, formatScore, humanize } from '../../lib/format'
import type { AnalyticsOverview } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { Page, PageHeader } from '../app/PageHeader'
import { LEAD_INTENTS, LEAD_SENTIMENTS, LEAD_STATUSES } from '../leads/lead-labels'
import { changeSince } from './change'
import { byOutcome, OUTCOME_SERIES, useAnalytics } from './useAnalytics'

const PERIODS = [
  { value: 7, label: '7 days' },
  { value: 30, label: '30 days' },
  { value: 90, label: '90 days' },
]

export default function AnalyticsPage() {
  const { session } = useAccount()
  const [days, setDays] = useState(30)
  const [view, setView] = useState<'charts' | 'table'>('charts')
  const { data, isPending, isError, error, refetch, isPlaceholderData } = useAnalytics(days)
  const compared = { since: `the ${data?.period.days} days before` }

  return (
    <Page>
      <PageHeader title="Analytics" detail={session.workspace?.name ?? session.selected?.name ?? 'All workspaces'}>
        <Segmented label="Period" options={PERIODS} value={days} onChange={setDays} />
        <Segmented
          label="View"
          options={[
            { value: 'charts', label: 'Charts' },
            { value: 'table', label: 'Table' },
          ]}
          value={view}
          onChange={setView}
        />
      </PageHeader>

      {isPending && <Loading label="Loading analytics" />}
      {isError && <ErrorState error={error} onRetry={() => void refetch()} />}
      {data && (
        <div className={cn('space-y-5 transition-opacity', isPlaceholderData && 'opacity-60')}>
          <StatRow
            stats={[
              {
                label: 'Resolved by AI',
                value: formatPercent(data.ai.deflection_rate),
                detail: `${formatNumber(data.ai.escalated)} escalated to a person`,
                change: changeSince(data.ai.deflection_rate, data.previous.ai.deflection_rate, { ...compared, isRate: true }),
              },
              {
                label: 'Answers',
                value: formatNumber(data.ai.answers),
                detail: `${formatScore(data.ai.avg_confidence_score)} average match with sources`,
                change: changeSince(data.ai.answers, data.previous.ai.answers, compared),
              },
              {
                label: 'Average response',
                value: formatMs(data.ai.avg_response_latency_ms),
                detail: 'From question to answer',
                change: changeSince(data.ai.avg_response_latency_ms || null, data.previous.ai.avg_response_latency_ms || null, { ...compared, isLowerBetter: true }),
              },
              {
                label: 'Workflow success',
                value: formatPercent(data.workflows.success_rate),
                detail: `${formatNumber(data.workflows.failed)} of ${formatNumber(data.workflows.executions)} runs failed`,
                change: changeSince(data.workflows.success_rate, data.previous.workflows.success_rate, { ...compared, isRate: true }),
              },
            ]}
          />
          {view === 'charts' ? <Charts data={data} /> : <DailyTable data={data} />}
          <div className="grid gap-5 lg:grid-cols-3">
            <Panel title="Leads by status" note="All current leads">
              <RankBars label="Leads by status" rows={LEAD_STATUSES.map((key) => ({ label: humanize(key), value: data.leads.by_status[key] ?? 0 }))} />
            </Panel>
            <Panel title="Leads by intent" note="Read from their message">
              <RankBars label="Leads by intent" rows={LEAD_INTENTS.map((key) => ({ label: humanize(key), value: data.leads.by_intent[key] ?? 0 }))} />
            </Panel>
            <Panel title="Leads by sentiment" note={`Average score ${data.leads.avg_score}`}>
              <RankBars label="Leads by sentiment" rows={LEAD_SENTIMENTS.map((key) => ({ label: humanize(key), value: data.leads.by_sentiment[key] ?? 0 }))} />
            </Panel>
          </div>
        </div>
      )}
    </Page>
  )
}

function Charts({ data }: { data: AnalyticsOverview }) {
  return (
    <>
      <Panel title="Conversations" note="Per day, by who closed them">
        <DailyBars label="Conversations per day" rows={byOutcome(data.daily)} series={[...OUTCOME_SERIES]} height={280} />
      </Panel>
      <div className="grid gap-5 lg:grid-cols-3">
        <Panel title="Response time" note="Daily average">
          {/* A day without answers has no response time; zero would be wrong. */}
          <DailyLine
            label="Average response time per day"
            rows={data.daily.map(({ date, avg_response_latency_ms: value }) => ({ date, value: value || null }))}
            format={formatMs}
            unit="average"
            height={200}
          />
        </Panel>
        <Panel title="Token usage" note={`${formatCompact(data.ai.token_usage.total)} in this period`}>
          <DailyLine label="Tokens per day" rows={data.daily.map(({ date, tokens }) => ({ date, value: tokens }))} format={formatCompact} unit="tokens" height={200} />
        </Panel>
        <Panel title="Workflow runs" note="Per day">
          <DailyBars
            label="Workflow runs per day"
            rows={data.daily}
            series={[{ key: 'workflow_executions', label: 'Runs', color: 'var(--color-series-1)' }]}
            height={200}
          />
        </Panel>
      </div>
    </>
  )
}

function DailyTable({ data }: { data: AnalyticsOverview }) {
  return (
    <Panel flush title="Daily figures">
      <div className="max-h-[34rem] overflow-auto border-t border-line">
        <table className="w-full min-w-2xl text-sm">
          <thead className="sticky top-0 bg-surface text-right text-[0.8125rem] text-ink-3 shadow-[inset_0_-1px_0_var(--color-line)]">
            <tr>
              <th className="px-5 py-2.5 text-left font-medium">Day</th>
              <th className="px-3 py-2.5 font-medium">Conversations</th>
              <th className="px-3 py-2.5 font-medium">Resolved by AI</th>
              <th className="px-3 py-2.5 font-medium">Response time</th>
              <th className="px-3 py-2.5 font-medium">Tokens</th>
              <th className="px-5 py-2.5 font-medium">Workflow runs</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-line text-right tabular-nums">
            {[...data.daily].reverse().map((day) => (
              <tr key={day.date}>
                <td className="px-5 py-2 text-left">{formatDay(day.date)}</td>
                <td className="px-3 py-2">{formatNumber(day.conversations)}</td>
                <td className="px-3 py-2">{formatPercent(day.deflection_rate)}</td>
                <td className="px-3 py-2">{day.avg_response_latency_ms ? formatMs(day.avg_response_latency_ms) : '–'}</td>
                <td className="px-3 py-2">{formatNumber(day.tokens)}</td>
                <td className="px-5 py-2">{formatNumber(day.workflow_executions)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Panel>
  )
}
