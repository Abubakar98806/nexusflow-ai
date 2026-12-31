import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { ArrowDown, ArrowUp, Plus, Search } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { useSearchParams } from 'react-router'
import { Badge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { FilterSelect } from '../../components/ui/Field'
import { controlClass } from '../../components/ui/control-class'
import { Pager } from '../../components/ui/Pager'
import { Panel } from '../../components/ui/Panel'
import { Segmented } from '../../components/ui/Segmented'
import { EmptyState, ErrorState, Loading } from '../../components/ui/States'
import { api } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDate, formatMoney, humanize, plural } from '../../lib/format'
import type { Lead, LeadFilters } from '../../lib/types'
import { useDebounced } from '../../lib/useDebounced'
import { useAccount } from '../../state/session-context'
import { Page, PageHeader } from '../app/PageHeader'
import { usePlatform } from '../app/usePlatform'
import { AddLeadDialog } from './AddLeadDialog'
import { HOT_SCORE, LEAD_INTENTS, LEAD_SENTIMENTS, LEAD_STATUSES, STATUS_TONE } from './lead-labels'
import { LeadBoard } from './LeadBoard'
import { LeadDrawer } from './LeadDrawer'
import { ScoreMeter, Sentiment } from './LeadParts'

const NO_FILTERS = { search: '', status: '', intent: '', sentiment: '', min_score: '' } satisfies LeadFilters

/** The most the API returns at once. */
const BOARD_SIZE = 100

export default function LeadsPage() {
  const { auth, scope, can, hasWorkspace } = useAccount()
  const [filters, setFilters] = useState<LeadFilters>(NO_FILTERS)
  const [sort, setSort] = useState<Pick<LeadFilters, 'sort' | 'direction'>>({ sort: 'score', direction: 'desc' })
  const [page, setPage] = useState(1)
  const [params, setParams] = useSearchParams()
  const [opened, setOpened] = useState<Lead | null>(null)
  const [isAdding, setAdding] = useState(false)
  const view = params.get('view') === 'table' ? 'table' : 'board'
  const search = useDebounced(filters.search?.trim())
  const platform = usePlatform().data

  const query = view === 'board' ? { ...filters, status: '' as const, search, per_page: BOARD_SIZE } : { ...filters, ...sort, search, page, per_page: 15 }
  const queryKey = [scope, 'leads', query]
  const leads = useQuery({ queryKey, queryFn: () => api.leads(auth, query), placeholderData: keepPreviousData })
  const rows = leads.data?.data ?? []
  const openId = opened?.id ?? Number(params.get('lead'))
  const lead = rows.find(({ id }) => id === openId) ?? opened
  const isFiltered = Object.values(filters).some(Boolean)

  const filter = (change: LeadFilters) => {
    setFilters({ ...filters, ...change })
    setPage(1)
  }

  const header = (label: string, field: LeadFilters['sort'], className?: string): ReactNode => {
    const isActive = sort.sort === field
    const Arrow = sort.direction === 'asc' ? ArrowUp : ArrowDown
    return (
      <th className={cn('px-3 py-2.5 font-medium', className)} aria-sort={isActive ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined}>
        <button
          type="button"
          className={cn('inline-flex items-center gap-1 hover:text-ink', isActive && 'text-ink')}
          onClick={() => {
            setSort({ sort: field, direction: isActive ? (sort.direction === 'desc' ? 'asc' : 'desc') : field === 'name' ? 'asc' : 'desc' })
            setPage(1)
          }}
        >
          {label}
          {isActive && <Arrow className="size-3.5" aria-hidden />}
        </button>
      </th>
    )
  }

  return (
    <Page>
      <PageHeader title="Leads" detail={leads.data ? `${plural(leads.data.meta.total, 'lead')}${isFiltered ? ' match these filters' : ', scored from what they wrote'}` : 'Scored from what they wrote'}>
        <Segmented
          label="View"
          options={[
            { value: 'board', label: 'Board' },
            { value: 'table', label: 'Table' },
          ]}
          value={view}
          onChange={(next) => {
            setParams(next === 'board' ? {} : { view: next }, { replace: true })
            setPage(1)
          }}
        />
        {can.updateLeads && (
          <Button onClick={() => setAdding(true)} disabled={!hasWorkspace} title={hasWorkspace ? undefined : 'Choose a workspace first'}>
            <Plus className="size-4" aria-hidden /> Add lead
          </Button>
        )}
      </PageHeader>

      <div className="flex flex-wrap gap-2">
        <div className="relative w-full sm:w-72">
          <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-ink-3" aria-hidden />
          <input
            type="search"
            aria-label="Search leads"
            placeholder="Search name, company or email"
            value={filters.search}
            onChange={(event) => filter({ search: event.target.value })}
            className={controlClass(false, 'h-9 pl-9')}
          />
        </div>
        {view === 'table' && (
          <FilterSelect label="Status" value={filters.status} onChange={(event) => filter({ status: event.target.value as LeadFilters['status'] })}>
            <option value="">Any status</option>
            {LEAD_STATUSES.map((value) => (
              <option key={value} value={value}>
                {humanize(value)}
              </option>
            ))}
          </FilterSelect>
        )}
        <FilterSelect label="Intent" value={filters.intent} onChange={(event) => filter({ intent: event.target.value as LeadFilters['intent'] })}>
          <option value="">Any intent</option>
          {LEAD_INTENTS.map((value) => (
            <option key={value} value={value}>
              {humanize(value)}
            </option>
          ))}
        </FilterSelect>
        <FilterSelect label="Sentiment" value={filters.sentiment} onChange={(event) => filter({ sentiment: event.target.value as LeadFilters['sentiment'] })}>
          <option value="">Any sentiment</option>
          {LEAD_SENTIMENTS.map((value) => (
            <option key={value} value={value}>
              {humanize(value)}
            </option>
          ))}
        </FilterSelect>
        <FilterSelect label="Score" value={filters.min_score} onChange={(event) => filter({ min_score: event.target.value ? Number(event.target.value) : '' })}>
          <option value="">Any score</option>
          <option value={HOT_SCORE}>Hot, {HOT_SCORE} and up</option>
          <option value={40}>40 and up</option>
        </FilterSelect>
        {isFiltered && (
          <Button variant="ghost" onClick={() => filter(NO_FILTERS)}>
            Clear
          </Button>
        )}
      </div>

      {view === 'board' && rows.length > 0 && leads.data && (
        <div className={cn('transition-opacity', leads.isPlaceholderData && 'opacity-60')}>
          <LeadBoard leads={rows} queryKey={queryKey} onOpen={setOpened} />
          {leads.data.meta.total > rows.length && (
            <p className="mt-2 text-[0.8125rem] text-ink-3">
              The board shows the {BOARD_SIZE} highest scores of {plural(leads.data.meta.total, 'lead')}. The table has all of them.
            </p>
          )}
        </div>
      )}

      {(view === 'table' || rows.length === 0) && (
        <Panel flush className="overflow-hidden">
          {leads.isPending && <Loading label="Loading leads" />}
          {leads.isError && <ErrorState error={leads.error} onRetry={() => void leads.refetch()} />}
          {leads.data && rows.length === 0 && (
            <EmptyState title={isFiltered ? 'No lead matches these filters' : 'No leads yet'}>
              {isFiltered ? 'Remove a filter to see more.' : 'Leads show up here with their score as soon as they reach this workspace.'}
            </EmptyState>
          )}
          {view === 'table' && rows.length > 0 && leads.data && (
            <div className={cn('transition-opacity', leads.isPlaceholderData && 'opacity-60')}>
              <div className="overflow-x-auto">
                <table className="w-full min-w-5xl text-sm">
                  <thead className="border-b border-line text-left text-[0.8125rem] text-ink-3">
                    <tr>
                      {header('Score', 'score', 'pl-5')}
                      {header('Lead', 'name')}
                      {!hasWorkspace && <th className="px-3 py-2.5 font-medium">Workspace</th>}
                      <th className="px-3 py-2.5 font-medium">Intent</th>
                      <th className="px-3 py-2.5 font-medium">Sentiment</th>
                      <th className="px-3 py-2.5 font-medium">Status</th>
                      {header('Deal value', 'deal_value_cents', 'text-right')}
                      <th className="px-3 py-2.5 font-medium">Assigned to</th>
                      {header('Last activity', 'last_activity_at', 'pr-5')}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-line">
                    {rows.map((row) => (
                      <tr key={row.id} className="cursor-pointer hover:bg-plane" onClick={() => setOpened(row)}>
                        <td className="py-2.5 pr-3 pl-5">
                          <ScoreMeter score={row.score} />
                        </td>
                        <td className="px-3 py-2.5">
                          <button type="button" className="block text-left font-medium hover:underline">
                            {row.name}
                          </button>
                          <span className="text-[0.8125rem] text-ink-3">{row.company}</span>
                        </td>
                        {!hasWorkspace && <td className="px-3 py-2.5 text-ink-2">{platform?.workspaces.find(({ id }) => id === row.workspace_id)?.name ?? '–'}</td>}
                        <td className="px-3 py-2.5">{humanize(row.intent)}</td>
                        <td className="px-3 py-2.5">
                          <Sentiment value={row.sentiment} />
                        </td>
                        <td className="px-3 py-2.5">
                          <Badge tone={STATUS_TONE[row.status]}>{humanize(row.status)}</Badge>
                        </td>
                        <td className="px-3 py-2.5 text-right tabular-nums">{formatMoney(row.deal_value)}</td>
                        <td className="px-3 py-2.5 whitespace-nowrap text-ink-2">{row.assigned_agent?.name ?? <span className="text-ink-3">Unassigned</span>}</td>
                        <td className="py-2.5 pr-5 pl-3 whitespace-nowrap text-ink-2">{row.last_activity_at ? formatDate(row.last_activity_at) : '–'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <Pager meta={leads.data.meta} onPage={setPage} />
            </div>
          )}
        </Panel>
      )}

      {isAdding && (
        <AddLeadDialog
          onClose={() => setAdding(false)}
          onAdded={(added) => {
            setAdding(false)
            setOpened(added)
          }}
        />
      )}
      {lead && (
        <LeadDrawer
          key={lead.id}
          lead={lead}
          onSaved={setOpened}
          onClose={() => {
            setOpened(null)
            setParams(view === 'board' ? {} : { view }, { replace: true })
          }}
        />
      )}
    </Page>
  )
}
