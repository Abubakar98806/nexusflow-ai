import { createContext } from 'react'
import type { TraceStep } from '../../lib/types'

export type StepState = TraceStep['status'] | 'running'

/** Run progress and save problems, shown on the nodes without being part of the graph. */
export const CanvasContext = createContext<{ states: Map<string, StepState>; problems: Map<string, unknown> }>({ states: new Map(), problems: new Map() })
