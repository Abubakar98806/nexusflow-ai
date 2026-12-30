import { Plus, Search } from 'lucide-react'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { Button } from '../../components/ui/Button'
import { FilterSelect } from '../../components/ui/Field'
import { controlClass } from '../../components/ui/control-class'
import { Pager } from '../../components/ui/Pager'
import { Panel } from '../../components/ui/Panel'
import { EmptyState, ErrorState, Loading } from '../../components/ui/States'
import { cn } from '../../lib/cn'
import { formatCompact, formatDate, plural } from '../../lib/format'
import { useDebounced } from '../../lib/useDebounced'
import { useAccount } from '../../state/session-context'
import { Page, PageHeader } from '../app/PageHeader'
import { usePlatform } from '../app/usePlatform'
import { DocumentDrawer } from './DocumentDrawer'
import { UploadDialog } from './UploadDialog'
import { useDocuments } from './useDocuments'

export default function KnowledgePage() {
  const { can, hasWorkspace } = useAccount()
  const [search, setSearch] = useState('')
  const [category, setCategory] = useState('')
  const [page, setPage] = useState(1)
  const [isUploading, setUploading] = useState(false)
  const [params, setParams] = useSearchParams()
  const platform = usePlatform().data
  const settledSearch = useDebounced(search.trim())
  const all = useDocuments()
  const list = useDocuments({ search: settledSearch, category, page, per_page: 12 })

  const documents = all.data?.data ?? []
  const categories = [...new Set(documents.map((document) => document.category))].sort()
  const openId = Number(params.get('document'))
  const listed = [...documents, ...(list.data?.data ?? [])].find(({ id }) => id === openId)
  const open = (id: number | null) => setParams(id ? { document: String(id) } : {}, { replace: true })
  const isFiltered = settledSearch !== '' || category !== ''
  const isComplete = all.data !== undefined && all.data.meta.last_page === 1
  const passages = documents.reduce((sum, document) => sum + document.chunk_count, 0)

  return (
    <Page>
      <PageHeader
        title="Knowledge"
        detail={isComplete ? `${plural(documents.length, 'document')}, ${plural(passages, 'passage')} the Copilot can quote` : 'What the Copilot answers from'}
      >
        {can.addKnowledge && (
          <Button onClick={() => setUploading(true)} disabled={!hasWorkspace} title={hasWorkspace ? undefined : 'Choose a workspace first'}>
            <Plus className="size-4" aria-hidden /> Add document
          </Button>
        )}
      </PageHeader>

      <div className="flex flex-wrap gap-2">
        <div className="relative w-full sm:w-72">
          <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-ink-3" aria-hidden />
          <input
            type="search"
            aria-label="Search documents"
            placeholder="Search by title"
            value={search}
            onChange={(event) => {
              setSearch(event.target.value)
              setPage(1)
            }}
            className={controlClass(false, 'h-9 pl-9')}
          />
        </div>
        <FilterSelect
          label="Category"
          value={category}
          onChange={(event) => {
            setCategory(event.target.value)
            setPage(1)
          }}
        >
          <option value="">All categories</option>
          {categories.map((name) => (
            <option key={name}>{name}</option>
          ))}
        </FilterSelect>
      </div>

      <Panel flush className="overflow-hidden">
        {list.isPending && <Loading label="Loading documents" />}
        {list.isError && <ErrorState error={list.error} onRetry={() => void list.refetch()} />}
        {list.data && list.data.data.length === 0 && (
          <EmptyState
            title={isFiltered ? 'No document matches' : 'No documents yet'}
            action={
              isFiltered ? (
                <Button
                  variant="secondary"
                  onClick={() => {
                    setSearch('')
                    setCategory('')
                  }}
                >
                  Clear filters
                </Button>
              ) : (
                can.addKnowledge && hasWorkspace && <Button onClick={() => setUploading(true)}>Add document</Button>
              )
            }
          >
            {isFiltered ? 'Try another title or category.' : 'Add a policy, price list or how-to, and the Copilot can answer from it right away.'}
          </EmptyState>
        )}
        {list.data && list.data.data.length > 0 && (
          <div className={cn('transition-opacity', list.isPlaceholderData && 'opacity-60')}>
            <div className="overflow-x-auto">
              <table className="w-full min-w-3xl text-sm">
                <thead className="border-b border-line text-left text-[0.8125rem] text-ink-3">
                  <tr>
                    <th className="px-5 py-2.5 font-medium">Title</th>
                    {!hasWorkspace && <th className="px-3 py-2.5 font-medium">Workspace</th>}
                    <th className="px-3 py-2.5 font-medium">Category</th>
                    <th className="px-3 py-2.5 text-right font-medium">Passages</th>
                    <th className="px-3 py-2.5 text-right font-medium">Tokens</th>
                    <th className="px-3 py-2.5 font-medium">Added by</th>
                    <th className="px-5 py-2.5 font-medium">Updated</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {list.data.data.map((document) => (
                    <tr key={document.id} className="cursor-pointer hover:bg-plane" onClick={() => open(document.id)}>
                      <td className="px-5 py-3">
                        <button type="button" className="text-left font-medium hover:underline">
                          {document.title}
                        </button>
                        {document.status === 'processing' && <span className="ml-2 text-[0.8125rem] text-warn">Being indexed</span>}
                      </td>
                      {!hasWorkspace && <td className="px-3 py-3 text-ink-2">{platform?.workspaces.find(({ id }) => id === document.workspace_id)?.name ?? '–'}</td>}
                      <td className="px-3 py-3 text-ink-2">{document.category}</td>
                      <td className="px-3 py-3 text-right tabular-nums">{document.chunk_count}</td>
                      <td className="px-3 py-3 text-right tabular-nums">{formatCompact(document.token_count)}</td>
                      <td className="px-3 py-3 text-ink-2">{document.created_by?.name ?? '–'}</td>
                      <td className="px-5 py-3 whitespace-nowrap text-ink-2">{formatDate(document.updated_at)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <Pager meta={list.data.meta} onPage={setPage} />
          </div>
        )}
      </Panel>

      {openId > 0 && <DocumentDrawer key={openId} id={openId} listed={listed} onClose={() => open(null)} />}
      {isUploading && (
        <UploadDialog
          categories={categories}
          onClose={() => setUploading(false)}
          onAdded={(document) => {
            setUploading(false)
            open(document.id)
          }}
        />
      )}
    </Page>
  )
}
