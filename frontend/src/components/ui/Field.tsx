import { useId, type ComponentProps, type ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { controlClass } from './control-class'

interface FieldShellProps {
  label: string
  hint?: ReactNode
  error?: string
  children: (ids: { id: string; describedBy: string | undefined }) => ReactNode
}

export function FieldShell({ label, hint, error, children }: FieldShellProps) {
  const id = useId()
  const noteId = `${id}-note`

  return (
    <div>
      <label htmlFor={id} className="mb-1.5 block text-[0.8125rem] font-medium text-ink">
        {label}
      </label>
      {children({ id, describedBy: error || hint ? noteId : undefined })}
      {(error || hint) && (
        <p id={noteId} className={cn('mt-1.5 text-[0.8125rem]', error ? 'text-bad' : 'text-ink-3')}>
          {error ?? hint}
        </p>
      )}
    </div>
  )
}

type Shell = Pick<FieldShellProps, 'label' | 'hint' | 'error'>

export function TextField({ label, hint, error, trailing, ...rest }: ComponentProps<'input'> & Shell & { trailing?: ReactNode }) {
  return (
    <FieldShell label={label} hint={hint} error={error}>
      {({ id, describedBy }) => (
        <div className="relative">
          <input
            id={id}
            aria-describedby={describedBy}
            aria-invalid={Boolean(error)}
            className={controlClass(Boolean(error), trailing ? 'h-10 pr-10' : 'h-10')}
            {...rest}
          />
          {trailing && <div className="absolute inset-y-0 right-1 grid place-items-center">{trailing}</div>}
        </div>
      )}
    </FieldShell>
  )
}

export function TextArea({ label, hint, error, className, ...rest }: ComponentProps<'textarea'> & Shell) {
  return (
    <FieldShell label={label} hint={hint} error={error}>
      {({ id, describedBy }) => (
        <textarea
          id={id}
          aria-describedby={describedBy}
          aria-invalid={Boolean(error)}
          className={controlClass(Boolean(error), cn('block py-2 leading-relaxed', className))}
          {...rest}
        />
      )}
    </FieldShell>
  )
}

export function SelectField({ label, hint, error, children, ...rest }: ComponentProps<'select'> & Shell) {
  return (
    <FieldShell label={label} hint={hint} error={error}>
      {({ id, describedBy }) => (
        <select id={id} aria-describedby={describedBy} aria-invalid={Boolean(error)} className={controlClass(Boolean(error), 'h-10 pr-8')} {...rest}>
          {children}
        </select>
      )}
    </FieldShell>
  )
}

/** A select without a visible label, for filter rows. */
export function FilterSelect({ label, children, ...rest }: ComponentProps<'select'> & { label: string }) {
  return (
    <select aria-label={label} className="h-9 rounded-lg border border-line-2 bg-surface px-2.5 pr-8 text-sm text-ink focus:outline-2 focus:outline-accent" {...rest}>
      {children}
    </select>
  )
}
