/**
 * Splits text the way backend/app/Services/Knowledge/DocumentChunker.php does, to preview
 * passages before upload. The chunk_count the API returns is the authority.
 */
export const PASSAGE_CHARACTERS = 900

const LINE_BREAK = /\r\n|\n|\r|\f|\v|\u0085|\u2028|\u2029/
const BLANK_LINE = /(?:\r\n|\n|\r|\f|\v|\u0085|\u2028|\u2029)\s*(?:\r\n|\n|\r|\f|\v|\u0085|\u2028|\u2029)/
const HEADING = /^(#{1,6})\s+(.+?)\s*#*$/u

/** Length in characters rather than UTF-16 units, like mb_strlen. */
const size = (text: string) => (/[\ud800-\udfff]/.test(text) ? [...text].length : text.length)

/** Text without links, emphasis and code marks, as statements are quoted. */
export const plain = (markdown: string) =>
  markdown
    .replace(/!?\[([^\]]*)\]\([^)]*\)/gu, '$1')
    .replace(/\*\*|__|`/g, '')
    .replace(/\s+/gu, ' ')
    .trim()

const sentences = (text: string) =>
  plain(text)
    .split(/(?<=[.!?])\s+(?=[\p{Lu}\p{N}"“(])/u)
    .map((sentence) => sentence.trim())
    .filter(Boolean)

function sections(content: string): Array<{ path: string[]; text: string }> {
  const found: Array<{ path: string[]; text: string }> = []
  let headings: Array<{ level: number; text: string }> = []
  let body: string[] = []
  let insideCode = false

  const close = () => {
    const text = body.join('\n').trim()
    if (text) {
      found.push({ path: headings.map((heading) => heading.text), text })
    }
    body = []
  }

  for (const line of content.split(LINE_BREAK)) {
    if (line.trimStart().startsWith('```')) {
      insideCode = !insideCode
    }

    const match = insideCode ? null : HEADING.exec(line)
    if (match) {
      close()
      const level = match[1].length
      headings = [...headings.filter((heading) => heading.level < level), { level, text: [...match[2]].slice(0, 160).join('') }]
    } else {
      body.push(line.trimEnd())
    }
  }
  close()

  return found
}

function hardWrap(text: string, limit: number): string[] {
  const pieces: string[] = []
  let rest = [...text]

  while (rest.length > limit) {
    const lastSpace = rest.slice(0, limit).lastIndexOf(' ')
    const at = lastSpace > 0 ? lastSpace : limit
    pieces.push(rest.slice(0, at).join('').trim())
    rest = [...rest.slice(at).join('').trim()]
  }

  return rest.length > 0 ? [...pieces, rest.join('')] : pieces
}

function blocks(body: string, limit: number): Array<{ text: string; separator: string }> {
  return body
    .split(BLANK_LINE)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean)
    .flatMap((paragraph) => {
      if (size(paragraph) <= limit) {
        return [{ text: paragraph, separator: '\n\n' }]
      }

      const isMultiline = LINE_BREAK.test(paragraph)
      const parts = isMultiline ? paragraph.split(LINE_BREAK) : sentences(paragraph)

      return parts.flatMap((part, index) =>
        hardWrap(part, limit).map((text) => ({ text, separator: index === 0 ? '\n\n' : isMultiline ? '\n' : ' ' })),
      )
    })
}

function pack(body: string, limit: number): string[] {
  const passages: string[] = []
  let current = ''

  for (const { text, separator } of blocks(body, limit)) {
    let candidate = current === '' ? text : current + separator + text
    if (current !== '' && size(candidate) > limit) {
      passages.push(current)
      candidate = text
    }
    current = candidate
  }

  return current === '' ? passages : [...passages, current]
}

export function chunkDocument(content: string, limit = PASSAGE_CHARACTERS): string[] {
  const chunks = sections(content).flatMap(({ path, text }) => {
    const heading = path.length > 0 ? `# ${path.join(' › ')}\n\n` : ''
    return pack(text, limit).map((passage) => heading + passage)
  })

  return chunks.length > 0 ? chunks : pack(content.trim(), limit)
}

/** Separates the heading path the chunker puts on top of a passage. */
export function splitPassage(passage: string): { heading: string | null; body: string } {
  const match = /^# (.+)\n\n/.exec(passage)
  return match ? { heading: match[1], body: passage.slice(match[0].length) } : { heading: null, body: passage }
}
