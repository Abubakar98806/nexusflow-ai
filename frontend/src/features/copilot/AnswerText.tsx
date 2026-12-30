import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'
import type { Citation } from '../../lib/types'

interface AnswerTextProps {
  text: string
  citations: Citation[]
  /** Index of the citation open in the inspector, when it belongs to this answer. */
  openIndex: number | null
  onCite: (index: number) => void
}

/** Answers are plain text with "- " lists, **bold** and [n] markers pointing at the n-th citation. */
export function AnswerText({ text, citations, openIndex, onCite }: AnswerTextProps) {
  const inline = (line: string): ReactNode[] =>
    line.split(/(\[\d+\]|\*\*[^*]+\*\*)/).map((part, position) => {
      const marker = /^\[(\d+)\]$/.exec(part)
      const citation = marker ? citations[Number(marker[1]) - 1] : undefined

      if (marker && citation) {
        const index = Number(marker[1]) - 1
        return (
          <button
            key={position}
            type="button"
            onClick={() => onCite(index)}
            aria-label={`Source ${marker[1]}: ${citation.document_title}`}
            aria-pressed={openIndex === index}
            title={citation.document_title}
            className={cn(
              'mx-0.5 inline-grid h-5 min-w-5 place-items-center rounded px-1 align-text-bottom font-mono text-xs font-medium transition-colors',
              openIndex === index ? 'bg-mark text-ink' : 'bg-mark-soft text-ink hover:bg-mark',
            )}
          >
            {marker[1]}
          </button>
        )
      }

      return part.startsWith('**') && part.endsWith('**') && part.length > 4 ? <strong key={position}>{part.slice(2, -2)}</strong> : part
    })

  const groups: Array<{ isList: boolean; lines: string[] }> = []
  for (const line of text.split('\n')) {
    const isList = /^[-*•]\s+/.test(line)
    const last = groups.at(-1)
    if (!line.trim()) {
      groups.push({ isList: false, lines: [] })
    } else if (last && last.isList === isList && last.lines.length > 0) {
      last.lines.push(line)
    } else {
      groups.push({ isList, lines: [line] })
    }
  }

  return (
    <div className="space-y-3 leading-relaxed">
      {groups
        .filter(({ lines }) => lines.length > 0)
        .map(({ isList, lines }, group) =>
          isList ? (
            <ul key={group} className="list-disc space-y-1.5 pl-5 marker:text-ink-3">
              {lines.map((line, index) => (
                <li key={index}>{inline(line.replace(/^[-*•]\s+/, ''))}</li>
              ))}
            </ul>
          ) : (
            <p key={group} className="whitespace-pre-line">
              {inline(lines.join('\n'))}
            </p>
          ),
        )}
    </div>
  )
}
