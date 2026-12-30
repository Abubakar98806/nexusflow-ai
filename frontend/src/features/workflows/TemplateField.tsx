import { useRef } from 'react'
import { FieldShell } from '../../components/ui/Field'
import { controlClass } from '../../components/ui/control-class'
import type { Placeholder } from './graph'

interface TemplateFieldProps {
  label: string
  value: string
  onChange: (value: string) => void
  placeholders: Placeholder[]
  rows?: number
  hint?: string
  error?: string
  maxLength?: number
}

/** Text that may contain values from the run, inserted at the cursor. */
export function TemplateField({ label, value, onChange, placeholders, rows = 1, hint, error, maxLength }: TemplateFieldProps) {
  const control = useRef<HTMLTextAreaElement>(null)

  const insert = (token: string) => {
    const start = control.current?.selectionStart ?? value.length
    const end = control.current?.selectionEnd ?? value.length
    onChange(value.slice(0, start) + token + value.slice(end))
    control.current?.focus()
  }

  return (
    <FieldShell label={label} hint={hint} error={error}>
      {({ id, describedBy }) => (
        <>
          <textarea
            ref={control}
            id={id}
            rows={rows}
            maxLength={maxLength}
            aria-describedby={describedBy}
            aria-invalid={Boolean(error)}
            value={value}
            onChange={(event) => onChange(event.target.value)}
            className={controlClass(Boolean(error), 'block field-sizing-content max-h-52 resize-none py-2 leading-relaxed break-words')}
          />
          {placeholders.length > 0 && (
            <select
              aria-label={`Insert a value into ${label.toLowerCase()}`}
              value=""
              onChange={(event) => insert(event.target.value)}
              className="mt-1 h-7 max-w-full rounded text-[0.8125rem] font-medium text-accent disabled:hidden"
            >
              <option value="">Insert a value</option>
              {placeholders.map(({ token, label: name }) => (
                <option key={token} value={token}>
                  {name}
                </option>
              ))}
            </select>
          )}
        </>
      )}
    </FieldShell>
  )
}
