import { Frown, Meh, Smile } from 'lucide-react'
import { cn } from '../../lib/cn'
import { humanize } from '../../lib/format'
import type { LeadSentiment } from '../../lib/types'
import { HOT_SCORE } from './lead-labels'

export function ScoreMeter({ score }: { score: number }) {
  return (
    <span className="flex items-center gap-2.5">
      <span className="w-6 text-right font-medium tabular-nums">{score}</span>
      <span aria-hidden className="h-1.5 w-14 rounded-full bg-ink/8">
        <span className="block h-full rounded-full bg-ink" style={{ width: `${score}%` }} />
      </span>
    </span>
  )
}

/** The score alone, for tight places. Hot leads stand out. */
export function ScoreChip({ score }: { score: number }) {
  return (
    <span title={`Score ${score} of 100`} className={cn('rounded-md px-1.5 py-0.5 text-xs font-semibold tabular-nums', score >= HOT_SCORE ? 'bg-ink text-white' : 'bg-ink/6 text-ink-2')}>
      {score}
    </span>
  )
}

const SENTIMENT = {
  positive: { icon: Smile, color: 'text-good' },
  neutral: { icon: Meh, color: 'text-ink-3' },
  negative: { icon: Frown, color: 'text-bad' },
}

export function SentimentIcon({ value }: { value: LeadSentiment }) {
  const { icon: Icon, color } = SENTIMENT[value]

  return <Icon className={cn('size-4', color)} aria-label={`${humanize(value)} message`} />
}

export function Sentiment({ value }: { value: LeadSentiment }) {
  const { icon: Icon, color } = SENTIMENT[value]

  return (
    <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
      <Icon className={`size-4 ${color}`} aria-hidden />
      {humanize(value)}
    </span>
  )
}
