import { X } from 'lucide-react'
import { useEffect, useRef, type ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { IconButton } from './Button'

interface DialogProps {
  kind: 'modal' | 'drawer'
  title: ReactNode
  /** Accessible name when the title is not plain text. */
  label?: string
  onClose: () => void
  children: ReactNode
  footer?: ReactNode
  wide?: boolean
}

/** Rendered only while open. The native dialog element provides the focus trap and Escape. */
export function Dialog({ kind, title, label, onClose, children, footer, wide = false }: DialogProps) {
  const ref = useRef<HTMLDialogElement>(null)

  useEffect(() => {
    const dialog = ref.current
    dialog?.showModal()
    return () => dialog?.close()
  }, [])

  return (
    <dialog
      ref={ref}
      data-kind={kind}
      aria-label={label ?? (typeof title === 'string' ? title : undefined)}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      onMouseDown={(event) => {
        if (event.target === ref.current) {
          onClose()
        }
      }}
      className={cn(
        'bg-surface p-0 shadow-pop',
        kind === 'modal'
          ? cn('m-auto max-h-[calc(100dvh-2rem)] rounded-xl', wide ? 'w-[min(60rem,calc(100vw-2rem))]' : 'w-[min(28rem,calc(100vw-2rem))]')
          : cn('mt-0 mr-0 mb-0 ml-auto h-dvh', wide ? 'w-[min(40rem,100vw)]' : 'w-[min(30rem,100vw)]'),
      )}
    >
      <div className={cn('flex flex-col', kind === 'modal' ? 'max-h-[calc(100dvh-2rem)]' : 'h-full')}>
        <header className="flex items-start gap-3 border-b border-line px-5 py-4">
          <div className="min-w-0 flex-1 text-base font-semibold">{title}</div>
          <IconButton label="Close" onClick={onClose} className="-mt-1 -mr-2">
            <X className="size-4" />
          </IconButton>
        </header>
        <div className="min-h-0 flex-1 overflow-y-auto px-5 py-5">{children}</div>
        {footer && <footer className="flex items-center justify-end gap-2 border-t border-line px-5 py-3.5">{footer}</footer>}
      </div>
    </dialog>
  )
}
