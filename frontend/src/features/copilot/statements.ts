/** The list items of an answer that point at one citation, without their markers. The built-in engine quotes them word for word. */
export function statementsCiting(answer: string, index: number): string[] {
  return answer
    .split('\n')
    .filter((line) => /^[-*•]\s+/.test(line) && line.includes(`[${index + 1}]`))
    .map((line) =>
      line
        .replace(/^[-*•]\s+/, '')
        .replace(/\s*\[\d+\]/g, '')
        .trim(),
    )
    .filter(Boolean)
}
