import { ChevronLeft, ChevronRight } from 'lucide-react'
import { formatNumber } from '../../lib/format'
import type { Paginated } from '../../lib/types'
import { IconButton } from './Button'

export function Pager({ meta, onPage }: { meta: Paginated<unknown>['meta']; onPage: (page: number) => void }) {
  return (
    <div className="flex items-center justify-between border-t border-line px-5 py-2.5 text-[0.8125rem] text-ink-3">
      <span className="tabular-nums">{meta.total === 0 ? 'No results' : `${meta.from}–${meta.to} of ${formatNumber(meta.total)}`}</span>
      {meta.last_page > 1 && (
        <div className="flex gap-1">
          <IconButton label="Previous page" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>
            <ChevronLeft className="size-4" />
          </IconButton>
          <IconButton label="Next page" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>
            <ChevronRight className="size-4" />
          </IconButton>
        </div>
      )}
    </div>
  )
}
