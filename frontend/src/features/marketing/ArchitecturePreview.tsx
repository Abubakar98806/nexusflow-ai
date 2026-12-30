import { Check, CircleAlert, Pause, Play } from 'lucide-react'
import { useEffect, useState, type ReactNode } from 'react'
import { IconButton } from '../../components/ui/Button'
import { cn } from '../../lib/cn'
import { formatScore } from '../../lib/format'
import { SCENARIOS } from './scenarios'

const STAGE_MS = 1300
const HOLD_MS = 5200
const LAST_STAGE = 3

const prefersStill = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** One question travelling through the system: retrieval, cited answer, follow-up workflow. */
export function ArchitecturePreview() {
  const [index, setIndex] = useState(0)
  const [stage, setStage] = useState(LAST_STAGE)
  const [isPlaying, setPlaying] = useState(() => !prefersStill())
  const scenario = SCENARIOS[index]

  useEffect(() => {
    if (!isPlaying) {
      return
    }
    const timer = window.setTimeout(
      () => {
        if (stage < LAST_STAGE) {
          setStage(stage + 1)
        } else {
          setIndex((index + 1) % SCENARIOS.length)
          setStage(0)
        }
      },
      stage < LAST_STAGE ? STAGE_MS : HOLD_MS,
    )
    return () => window.clearTimeout(timer)
  }, [isPlaying, stage, index])

  const choose = (next: number) => {
    setIndex(next)
    setStage(isPlaying ? 0 : LAST_STAGE)
  }

  return (
    <section aria-label="How a question is answered" className="overflow-hidden rounded-2xl border border-line-2 bg-plane shadow-pop">
      <div className="flex items-start gap-2 border-b border-line bg-surface p-3 sm:p-4">
        <div className="grid flex-1 gap-2 md:grid-cols-3">
          {SCENARIOS.map(({ question }, position) => (
            <button
              key={question}
              type="button"
              aria-pressed={position === index}
              onClick={() => choose(position)}
              className={cn(
                'rounded-lg border px-3.5 py-2.5 text-left text-sm leading-snug transition-colors',
                position === index ? 'border-ink bg-surface text-ink' : 'border-transparent text-ink-2 hover:bg-plane max-md:hidden',
              )}
            >
              {question}
            </button>
          ))}
        </div>
        <IconButton label={isPlaying ? 'Pause' : 'Play'} onClick={() => setPlaying(!isPlaying)}>
          {isPlaying ? <Pause className="size-4" /> : <Play className="size-4" />}
        </IconButton>
      </div>

      <div className="grid gap-4 p-4 sm:p-6 lg:grid-cols-[1fr_auto_1.35fr_auto_1fr] lg:gap-0">
        <Stage title="Retrieve" note="Passages from your documents" isReached={stage >= 1}>
          {scenario.passages.length === 0 ? (
            <p className="rounded-lg border border-dashed border-line-2 px-3 py-4 text-sm text-ink-2">No passage matches this question.</p>
          ) : (
            <ul className="space-y-2.5">
              {scenario.passages.map((passage) => (
                <li key={passage.section} className="rounded-lg border border-line bg-surface p-3">
                  <p className="text-sm font-medium">{passage.section}</p>
                  <p className="text-xs text-ink-3">{passage.document}</p>
                  <div className="mt-2.5 flex items-center gap-2">
                    <span className="h-1 flex-1 rounded-full bg-ink/8">
                      <span className="block h-full rounded-full bg-ink" style={{ width: formatScore(passage.relevance) }} />
                    </span>
                    <span className="font-mono text-xs text-ink-2">{formatScore(passage.relevance)}</span>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Stage>
        <Connector isActive={stage >= 2} />
        <Stage title="Answer" note="With the source behind it" isReached={stage >= 2}>
          <div className="rounded-lg border border-line bg-surface p-4">
            <p className="leading-relaxed font-medium">
              {scenario.answer}{' '}
              {scenario.source && <span className="inline-grid h-5 min-w-5 place-items-center rounded bg-mark px-1 align-text-bottom font-mono text-xs font-medium">1</span>}
            </p>
            {scenario.source ? (
              <div className="mt-4 border-t border-line pt-3 text-sm">
                <p className="text-xs font-medium text-ink-3">{scenario.source.document}</p>
                <p className="mt-1.5 leading-relaxed text-ink-2">
                  {scenario.source.before} <span className="evidence text-ink">{scenario.source.quote}</span>
                </p>
              </div>
            ) : (
              <p className="mt-4 flex items-center gap-1.5 border-t border-line pt-3 text-sm font-medium text-warn">
                <CircleAlert className="size-4" aria-hidden /> Escalated instead of guessed
              </p>
            )}
          </div>
        </Stage>
        <Connector isActive={stage >= 3} />
        <Stage title="Act" note="A workflow takes it from there" isReached={stage >= 3}>
          <ol className="rounded-lg border border-line bg-surface">
            {scenario.followUp.map((step) => (
              <li key={step.label} className="flex items-center gap-2.5 border-b border-line px-3 py-2.5 text-sm last:border-b-0">
                <span className="grid size-4.5 shrink-0 place-items-center rounded-full bg-good-soft text-good">
                  <Check className="size-3" strokeWidth={3} aria-hidden />
                </span>
                <span className="flex-1">{step.label}</span>
                <span className="font-mono text-xs text-ink-3">{step.result}</span>
              </li>
            ))}
          </ol>
        </Stage>
      </div>
    </section>
  )
}

function Stage({ title, note, isReached, children }: { title: string; note: string; isReached: boolean; children: ReactNode }) {
  return (
    <div className="lg:min-h-64">
      <p className="text-sm font-semibold">{title}</p>
      <p className="mb-3 text-[0.8125rem] text-ink-3">{note}</p>
      <div className={cn('transition-[opacity,translate] duration-500', isReached ? 'opacity-100' : 'translate-y-1 opacity-0')}>{children}</div>
    </div>
  )
}

function Connector({ isActive }: { isActive: boolean }) {
  return (
    <div aria-hidden className="hidden w-14 px-2 pt-[5.5rem] lg:block">
      <div className="relative h-0.5 rounded-full bg-line-2">
        <span className={cn('absolute inset-y-0 left-0 rounded-full bg-ink transition-[width] duration-700', isActive ? 'w-full' : 'w-0')} />
      </div>
    </div>
  )
}
