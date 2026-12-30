import { useMutation } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link, Navigate, useLocation } from 'react-router'
import { Button } from '../../components/ui/Button'
import { TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { useCountdown } from '../../components/ui/useCountdown'
import { ApiError } from '../../lib/api'
import { APP_VERSION, SIGN_IN_SHORTCUT } from '../../lib/config'
import { homeFor } from '../../lib/roles'
import { useSession } from '../../state/session-context'
import { AuthLayout } from './AuthLayout'
import { PasswordField } from './PasswordField'

export default function LoginPage() {
  const { session, login } = useSession()
  const location = useLocation()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [waitSeconds, startWait] = useCountdown()
  const signIn = useMutation({
    mutationFn: login,
    onError: (error) => {
      if (error instanceof ApiError && error.retryAfter) {
        startWait(error.retryAfter)
      }
    },
  })

  if (session) {
    const from = (location.state as { from?: string } | null)?.from
    // A viewer has no Copilot, so do not send them back to it.
    const isReachable = from?.startsWith('/app/') && !(session.user.role === 'viewer' && from === '/app/copilot')
    return <Navigate to={isReachable ? from! : homeFor(session.user.role)} replace />
  }

  const shortcut = SIGN_IN_SHORTCUT
  const error = signIn.error
  const fieldErrors = error instanceof ApiError && error.status === 422 ? error : null

  const submit = (event: FormEvent) => {
    event.preventDefault()
    signIn.mutate({ email: email.trim(), password })
  }

  return (
    <AuthLayout
      title="Sign in"
      intro={
        <>
          New to NexusFlow?{' '}
          <Link to="/register" className="font-medium text-accent hover:underline">
            Create a workspace
          </Link>
        </>
      }
      footer={
        shortcut ? (
          <button
            type="button"
            tabIndex={-1}
            className="cursor-default font-mono text-xs"
            onClick={() => {
              setEmail(shortcut.email)
              setPassword(shortcut.password)
            }}
          >
            {APP_VERSION}
          </button>
        ) : (
          <span className="font-mono text-xs">{APP_VERSION}</span>
        )
      }
    >
      <title>Sign in · NexusFlow AI</title>
      <form onSubmit={submit} className="space-y-4">
        {error && !fieldErrors && waitSeconds === 0 && !(error instanceof ApiError && error.status === 429) && <InlineError error={error} />}
        {waitSeconds > 0 && (
          <p role="alert" className="rounded-lg bg-warn-soft px-3 py-2.5 text-sm text-warn">
            Too many attempts for this account. You can try again in {waitSeconds} seconds.
          </p>
        )}
        <TextField
          label="Work email"
          type="email"
          name="email"
          autoComplete="username"
          autoFocus
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={fieldErrors?.field('email')}
        />
        <PasswordField
          label="Password"
          name="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          error={fieldErrors?.field('password')}
        />
        <Button type="submit" size="lg" className="w-full" busy={signIn.isPending} disabled={waitSeconds > 0}>
          Sign in
        </Button>
      </form>
    </AuthLayout>
  )
}
