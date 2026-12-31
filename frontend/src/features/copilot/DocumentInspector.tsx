import { ArrowUpRight } from 'lucide-react'
import { Link } from 'react-router'
import { PassageText } from '../../components/PassageText'
import { ApiError } from '../../lib/api'
import { cn } from '../../lib/cn'
import { formatDate, formatNumber, formatScore, plural } from '../../lib/format'
import type { Citation } from '../../lib/types'
import { useDocument } from '../knowledge/useDocument'
import { statementsCiting } from './statements'

interface DocumentInspectorProps {
  answer: string
  citations: Citation[]
  index: number
  onSelect: (index: number) => void
}

/** The passage behind a citation, the document it belongs to, and the answer's other sources. */
export function DocumentInspector({ answer, citations, index, onSelect }: DocumentInspectorProps) {
  const citation = citations[index]
  const { data, error } = useDocument(citation.document_id)
  const isDeleted = error instanceof ApiError && error.status === 404
  const document = isDeleted ? undefined : data
  const passage = document?.chunks.find(({ chunk_index }) => chunk_index === citation.chunk_index)

  return (
    <div className="space-y-6">
      <div>
        <h3 className="text-base leading-snug font-semibold">{citation.document_title}</h3>
        {document && (
          <p className="mt-1 text-[0.8125rem] text-ink-3">
            {document.category}, {plural(document.chunk_count, 'passage')}, updated {formatDate(document.updated_at)}
          </p>
        )}
        {isDeleted && <p className="mt-1 text-[0.8125rem] text-ink-3">This document has been deleted. The quote below is what the answer was based on.</p>}
      </div>

      <section>
        <div className="flex items-baseline justify-between gap-3 text-[0.8125rem]">
          <h4 className="font-medium">
            Passage {citation.chunk_index + 1}
            {document && <span className="text-ink-3"> of {document.chunk_count}</span>}
          </h4>
          <span className="text-ink-2">{formatScore(citation.relevance_score)} match</span>
        </div>
        <div className="mt-2 rounded-lg border border-line p-4">
          {passage ? (
            <PassageText text={passage.content} quotes={[citation.snippet, ...statementsCiting(answer, index)]} />
          ) : (
            <p className="leading-loose break-words">
              <mark className="evidence bg-transparent text-ink">{citation.snippet}</mark>
            </p>
          )}
        </div>
      </section>

      {citations.length > 1 && (
        <section>
          <h4 className="text-[0.8125rem] font-medium">Sources for this answer</h4>
          <ul className="mt-2 space-y-1">
            {citations.map((source, position) => (
              <li key={position}>
                <button
                  type="button"
                  aria-pressed={position === index}
                  onClick={() => onSelect(position)}
                  className={cn('flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left', position === index ? 'bg-ink/6' : 'hover:bg-ink/4')}
                >
                  <span
                    className={cn('mt-0.5 grid h-5 min-w-5 shrink-0 place-items-center rounded font-mono text-xs font-medium', position === index ? 'bg-mark' : 'bg-mark-soft')}
                  >
                    {position + 1}
                  </span>
                  <span className="min-w-0">
                    <span className="block truncate text-sm font-medium">{source.document_title}</span>
                    <span className="line-clamp-2 text-[0.8125rem] text-ink-3">{source.snippet}</span>
                  </span>
                </button>
              </li>
            ))}
          </ul>
        </section>
      )}

      {document && (
        <p className="flex items-center justify-between gap-3 border-t border-line pt-4 text-[0.8125rem] text-ink-3">
          {formatNumber(document.token_count)} tokens
          <Link to={`/app/knowledge?document=${document.id}`} className="inline-flex items-center gap-1 font-medium text-accent hover:underline">
            Open in Knowledge <ArrowUpRight className="size-3.5" aria-hidden />
          </Link>
        </p>
      )}
    </div>
  )
}
