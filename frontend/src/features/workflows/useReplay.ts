import { useEffect, useState } from 'react'
import type { TraceStep, WorkflowRun } from '../../lib/types'

const STEP_MS = 420

/** Reveals a finished run's trace step by step, so the path through the graph can be followed. */
export function useReplay() {
  const [run, setRun] = useState<WorkflowRun | null>(null)
  const [count, setCount] = useState(0)
  const total = run?.execution_trace.length ?? 0

  useEffect(() => {
    if (count >= total) {
      return
    }
    const timer = window.setTimeout(() => setCount(count + 1), STEP_MS)
    return () => window.clearTimeout(timer)
  }, [count, total])

  const show = (next: WorkflowRun | null, replay = true) => {
    const isStill = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    setRun(next)
    setCount(next && (!replay || isStill) ? next.execution_trace.length : 0)
  }

  const steps: TraceStep[] = run?.execution_trace.slice(0, count) ?? []

  return { run, steps, next: run?.execution_trace[count] ?? null, show }
}
