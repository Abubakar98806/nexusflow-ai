import { useMutation } from '@tanstack/react-query'
import { useState, type ChangeEvent, type FormEvent } from 'react'
import { Link, Navigate } from 'react-router'
import { Button } from '../../components/ui/Button'
import { SelectField, TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { useCountdown } from '../../components/ui/useCountdown'
import { ApiError } from '../../lib/api'
import { homeFor } from '../../lib/roles'
import { useSession } from '../../state/session-context'
import { AuthLayout } from './AuthLayout'
import { PasswordField } from './PasswordField'

const INDUSTRIES = ['Financial Services', 'Freight and Logistics', 'Healthcare', 'Manufacturing', 'Professional Services', 'Retail and E-commerce', 'Software', 'Other']

const EMPTY = { workspace_name: '', industry: '', name: '', email: '', password: '' }

export default function RegisterPage() {
  const { session, register } = useSession()
  const [form, setForm] = useState(EMPTY)
  const [waitSeconds, startWait] = useCountdown()
  const create = useMutation({
    mutationFn: register,
    onError: (error) => {
      if (error instanceof ApiError && error.retryAfter) {
        startWait(error.retryAfter)
      }
    },
  })

  if (session) {
    return <Navigate to={homeFor(session.user.role)} replace />
  }

  const error = create.error
  const fieldErrors = error instanceof ApiError && error.status === 422 ? error : null
  const bind = (name: keyof typeof EMPTY) => ({
    name,
    value: form[name],
    onChange: (event: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => setForm({ ...form, [name]: event.target.value }),
    error: fieldErrors?.field(name),
  })

  const submit = (event: FormEvent) => {
    event.preventDefault()
    create.mutate({
      ...form,
      email: form.email.trim(),
      industry: form.industry || undefined,
      timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
    })
  }

  return (
    <AuthLayout
      title="Create your workspace"
      intro={
        <>
          Already have one?{' '}
          <Link to="/login" className="font-medium text-accent hover:underline">
            Sign in
          </Link>
        </>
      }
    >
      <title>Create a workspace · NexusFlow AI</title>
      <form onSubmit={submit} className="space-y-4">
        {error && !fieldErrors && waitSeconds === 0 && !(error instanceof ApiError && error.status === 429) && <InlineError error={error} />}
        {waitSeconds > 0 && (
          <p role="alert" className="rounded-lg bg-warn-soft px-3 py-2.5 text-sm text-warn">
            Too many sign-ups from this network. You can try again in {waitSeconds} seconds.
          </p>
        )}
        <TextField label="Company name" autoComplete="organization" autoFocus required minLength={2} maxLength={120} {...bind('workspace_name')} />
        <SelectField label="Industry (optional)" {...bind('industry')}>
          <option value="">Choose an industry</option>
          {INDUSTRIES.map((industry) => (
            <option key={industry}>{industry}</option>
          ))}
        </SelectField>
        <TextField label="Your name" autoComplete="name" required maxLength={120} {...bind('name')} />
        <TextField label="Work email" type="email" autoComplete="username" required {...bind('email')} />
        <PasswordField label="Password" autoComplete="new-password" required minLength={8} maxLength={72} hint="At least 8 characters" {...bind('password')} />
        <Button type="submit" size="lg" className="w-full" busy={create.isPending} disabled={waitSeconds > 0}>
          Create workspace
        </Button>
        <p className="text-[0.8125rem] text-ink-3">
          You start on a Starter trial as the workspace admin, with two guides already in your knowledge base. No card needed.
        </p>
      </form>
    </AuthLayout>
  )
}
