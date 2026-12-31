import { plain, splitPassage } from './chunker'

export interface TableRow {
  cells: string[]
  /** How the API words this row when it quotes it. Null for the row it reads as the header. */
  statement: string | null
}

export type PassageBlock =
  | { kind: 'text'; text: string }
  | { kind: 'code'; text: string }
  | { kind: 'list'; items: Array<{ number: number | null; text: string }> }
  | { kind: 'table'; header: string[] | null; rows: TableRow[] }

const TABLE_RULE = /^[|\s:-]+$/
const LIST_ITEM = /^(?:[-*+]|(\d+)[.)])\s+(.*)$/u

const toCells = (line: string) =>
  line
    .replace(/^[| ]+|[| ]+$/g, '')
    .split('|')
    .map((cell) => cell.trim())

function toTable(lines: string[]): PassageBlock {
  const [first, ...others] = lines.filter((line) => !TABLE_RULE.test(line)).map(toCells)
  if (!first) {
    return { kind: 'text', text: lines.join('\n') }
  }

  const rows = others.map((cells) => {
    const pairs = cells.slice(1).map((cell, index) => (first[index + 1] === undefined ? cell : `${first[index + 1]}: ${cell}`))
    return { cells: cells.map(plain), statement: plain(pairs.length > 0 ? `${cells[0]} – ${pairs.join('; ')}` : cells[0]) }
  })
  // A long table continues in the next passage without its header.
  const hasHeader = lines[1] !== undefined && TABLE_RULE.test(lines[1])

  return hasHeader
    ? { kind: 'table', header: first.map(plain), rows }
    : { kind: 'table', header: null, rows: [{ cells: first.map(plain), statement: null }, ...rows] }
}

/** Reads a passage the way backend/app/Services/Knowledge/TextAnalyzer.php splits it into statements, so quotes can be found in it. */
export function parsePassage(passage: string): { heading: string | null; blocks: PassageBlock[] } {
  const { heading, body } = splitPassage(passage)
  const blocks: PassageBlock[] = []
  let table: string[] = []
  let text: string[] = []
  let code: string[] | null = null

  const close = () => {
    if (table.length > 0) {
      blocks.push(toTable(table))
    }
    if (text.length > 0) {
      blocks.push({ kind: 'text', text: text.map(plain).join('\n') })
    }
    table = []
    text = []
  }

  for (const line of body.split(/\r?\n/)) {
    const trimmed = line.trim()
    const item = LIST_ITEM.exec(trimmed)

    if (trimmed.startsWith('```')) {
      close()
      if (code) {
        blocks.push({ kind: 'code', text: code.join('\n') })
      }
      code = code ? null : []
    } else if (code) {
      code.push(line)
    } else if (trimmed.startsWith('|')) {
      if (table.length === 0) {
        close()
      }
      table.push(trimmed)
    } else if (item) {
      close()
      const entry = { number: item[1] ? Number(item[1]) : null, text: plain(item[2]) }
      const last = blocks.at(-1)
      if (last?.kind === 'list' && (last.items[0].number === null) === (entry.number === null)) {
        last.items.push(entry)
      } else {
        blocks.push({ kind: 'list', items: [entry] })
      }
    } else if (trimmed === '') {
      close()
    } else {
      if (table.length > 0) {
        close()
      }
      text.push(trimmed)
    }
  }
  close()
  if (code) {
    blocks.push({ kind: 'code', text: code.join('\n') })
  }

  return { heading, blocks }
}

/** Where the quotes are in a text, in reading order. Quotes that overlap become one. */
export function findQuotes(text: string, quotes: string[]): Array<[start: number, end: number]> {
  const found = quotes
    .map((quote) => findQuote(text, quote))
    .filter((range) => range !== null)
    .sort((a, b) => a[0] - b[0])
  const ranges: Array<[start: number, end: number]> = []

  for (const [start, end] of found) {
    const last = ranges.at(-1)
    if (last && start <= last[1]) {
      last[1] = Math.max(last[1], end)
    } else {
      ranges.push([start, end])
    }
  }

  return ranges
}

/** Where a quote starts and ends in a text, whatever its line breaks. Long quotes are cut with "...". */
function findQuote(text: string, quote: string): [start: number, end: number] | null {
  const words = quote
    .replace(/\.\.\.$/, '')
    .trim()
    .split(/\s+/)
    .map((word) => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
  const match = words[0] ? new RegExp(words.join('\\s+'), 'u').exec(text) : null

  return match && [match.index, match.index + match[0].length]
}
