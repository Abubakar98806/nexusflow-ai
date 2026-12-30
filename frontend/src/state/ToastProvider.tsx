import { CircleAlert, CircleCheck, Info, TriangleAlert, X } from 'lucide-react'
import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react'
import { cn } from '../lib/cn'
import { ToastContext, type ToastInput } from './toast-context'

const VISIBLE_MS = 6000

const TONES = {
  good: { icon: CircleCheck, color: 'text-good' },
  info: { icon: Info, color: 'text-accent' },
  warn: { icon: TriangleAlert, color: 'text-warn' },
  bad: { icon: CircleAlert, color: 'text-bad' },
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Array<ToastInput & { id: number }>>([])
  const nextId = useRef(1)
  const region = useRef<HTMLDivElement>(null)

  const dismiss = useCallback((id: number) => setToasts((all) => all.filter((toast) => toast.id !== id)), [])

  const push = useCallback(
    (toast: ToastInput) => {
      const id = nextId.current++
      setToasts((all) => [...all.slice(-2), { ...toast, id }])
      window.setTimeout(() => dismiss(id), VISIBLE_MS)
    },
    [dismiss],
  )

  // A popover sits in the top layer, so toasts stay visible above open dialogs.
  useEffect(() => {
    const element = region.current
    if (!element?.showPopover) {
      return
    }
    if (element.matches(':popover-open')) {
      element.hidePopover()
    }
    if (toasts.length > 0) {
      element.showPopover()
    }
  }, [toasts])

  return (
    <ToastContext value={push}>
      {children}
      <div
        ref={region}
        popover="manual"
        role="status"
        aria-live="polite"
        className="fixed inset-auto bottom-4 left-4 m-0 max-sm:top-4 max-sm:bottom-auto w-[min(22rem,calc(100vw-2rem))] space-y-2 overflow-visible bg-transparent p-0"
      >
        {toasts.map((toast) => {
          const { icon: Icon, color } = TONES[toast.tone]
          return (
            <div key={toast.id} className="flex animate-rise items-start gap-3 rounded-lg border border-line bg-surface p-3.5 shadow-pop">
              <Icon className={cn('mt-0.5 size-4 shrink-0', color)} aria-hidden />
              <div className="min-w-0 flex-1 text-sm">
                <p className="font-medium text-ink">{toast.title}</p>
                {toast.detail && <p className="mt-0.5 text-ink-2">{toast.detail}</p>}
              </div>
              <button type="button" onClick={() => dismiss(toast.id)} aria-label="Dismiss" className="rounded p-0.5 text-ink-3 hover:text-ink">
                <X className="size-4" />
              </button>
            </div>
          )
        })}
      </div>
    </ToastContext>
  )
}
