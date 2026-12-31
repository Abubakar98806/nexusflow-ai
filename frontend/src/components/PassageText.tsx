import { Fragment } from 'react'
import { cn } from '../lib/cn'
import { findQuotes, parsePassage } from '../lib/passage'

/** A stored passage with its section path, and the quoted statements highlighted. */
export function PassageText({ text, quotes = [] }: { text: string; quotes?: string[] }) {
  const { heading, blocks } = parsePassage(text)

  return (
    <div className="space-y-2.5 text-sm leading-relaxed break-words">
      {heading && <p className="text-[0.8125rem] font-medium text-ink-3">{heading}</p>}
      {blocks.map((block, position) => {
        switch (block.kind) {
          case 'text':
            return (
              <p key={position} className="whitespace-pre-line">
                <Quoted text={block.text} quotes={quotes} />
              </p>
            )
          case 'code':
            return (
              <pre key={position} className="overflow-x-auto rounded-md bg-plane p-3 font-mono text-xs">
                {block.text}
              </pre>
            )
          case 'list': {
            const List = block.items[0].number === null ? 'ul' : 'ol'
            return (
              <List key={position} className={cn('space-y-1 pl-5 marker:text-ink-3', List === 'ul' ? 'list-disc' : 'list-decimal')}>
                {block.items.map((item, index) => (
                  <li key={index} value={item.number ?? undefined}>
                    <Quoted text={item.text} quotes={quotes} />
                  </li>
                ))}
              </List>
            )
          }
          case 'table':
            return (
              <div key={position} className="overflow-x-auto">
                <table className="w-full text-left text-[0.8125rem] leading-snug">
                  {block.header && (
                    <thead className="text-ink-3">
                      <tr>
                        {block.header.map((cell, index) => (
                          <th key={index} className="py-1.5 pr-2 pl-1.5 align-bottom font-medium">
                            {cell}
                          </th>
                        ))}
                      </tr>
                    </thead>
                  )}
                  <tbody>
                    {block.rows.map(({ cells, statement }, row) => {
                      const isQuoted = statement !== null && findQuotes(statement, quotes).length > 0
                      return (
                        <tr key={row} className={cn('border-t border-line', isQuoted && 'bg-mark')}>
                          {cells.map((cell, index) => (
                            <td key={index} className="py-1.5 pr-2 pl-1.5 align-top">
                              {isQuoted ? <mark className="bg-transparent text-ink">{cell}</mark> : cell}
                            </td>
                          ))}
                        </tr>
                      )
                    })}
                  </tbody>
                </table>
              </div>
            )
        }
      })}
    </div>
  )
}

function Quoted({ text, quotes }: { text: string; quotes: string[] }) {
  const ranges = findQuotes(text, quotes)

  return (
    <>
      {ranges.map(([start, end], index) => (
        <Fragment key={start}>
          {text.slice(ranges[index - 1]?.[1] ?? 0, start)}
          <mark className="evidence bg-transparent text-ink">{text.slice(start, end)}</mark>
        </Fragment>
      ))}
      {text.slice(ranges.at(-1)?.[1] ?? 0)}
    </>
  )
}
