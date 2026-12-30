import { CircleAlert } from 'lucide-react'
import { formatMs, formatNumber, formatScore } from '../../lib/format'
import { AnswerText } from './AnswerText'
import type { Exchange } from './exchanges'

/** nexusflow-extractive runs inside the API; everything else is a hosted model. */
const engineName = (provider: string, model: string) => (provider === 'local' ? 'Built-in engine' : model)

export function QuestionBubble({ children }: { children: string }) {
  return <p className="ml-auto w-fit max-w-[85%] rounded-2xl rounded-br-md bg-ink px-4 py-2.5 break-words whitespace-pre-wrap text-white">{children}</p>
}

export function ExchangeView({ exchange, openIndex, onCite }: { exchange: Exchange; openIndex: number | null; onCite: (index: number) => void }) {
  const { question, answer } = exchange

  return (
    <article className="space-y-5">
      <QuestionBubble>{question}</QuestionBubble>
      {answer.grounded ? (
        <AnswerText text={answer.content} citations={answer.citations} openIndex={openIndex} onCite={onCite} />
      ) : (
        <div className="rounded-xl border border-[#f0d3b4] bg-warn-soft px-4 py-3.5">
          <p className="flex items-center gap-2 font-medium text-warn">
            <CircleAlert className="size-4 shrink-0" aria-hidden /> Flagged for a teammate
          </p>
          <p className="mt-1.5 text-ink-2">{answer.content}</p>
        </div>
      )}
      <dl className="flex flex-wrap gap-x-5 gap-y-1 text-[0.8125rem] text-ink-3">
        {[
          ['Match', formatScore(answer.confidence_score)],
          ['Time', formatMs(answer.latency_ms)],
          ['Tokens', formatNumber(answer.usage.total_tokens)],
          ['Answered by', engineName(answer.provider, answer.model)],
        ].map(([label, value]) => (
          <div key={label} className="flex gap-1.5">
            <dt>{label}</dt>
            <dd className="text-ink-2">{value}</dd>
          </div>
        ))}
      </dl>
    </article>
  )
}
