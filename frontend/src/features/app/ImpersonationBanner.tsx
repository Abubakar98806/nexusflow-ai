import { ShieldAlert } from 'lucide-react'
import { useState } from 'react'
import { useNavigate } from 'react-router'
import { Button } from '../../components/ui/Button'
import { formatTime } from '../../lib/format'
import { ROLE_LABEL } from '../../lib/roles'
import { useAccount } from '../../state/session-context'

/** Shown only while a platform owner is working as somebody else. */
export function ImpersonationBanner() {
  const { session, stopImpersonation } = useAccount()
  const navigate = useNavigate()
  const [isLeaving, setLeaving] = useState(false)

  if (!session.impersonation || session.origin?.user.role !== 'super_admin') {
    return null
  }

  const leave = async () => {
    setLeaving(true)
    const restored = await stopImpersonation()
    setLeaving(false)
    if (restored && !restored.impersonation) {
      navigate('/app/overview', { state: { leave: true } })
    }
  }

  return (
    <div role="region" aria-label="Impersonation" className="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-2 bg-[#5c1a12] px-4 py-2.5 text-sm text-white">
      <ShieldAlert className="size-4 shrink-0" aria-hidden />
      <p className="min-w-0 flex-1 basis-72">
        <span className="font-semibold">
          You are acting as {session.user.name}, {ROLE_LABEL[session.user.role].toLowerCase()} at {session.workspace?.name}.
        </span>{' '}
        <span className="text-white/80">
          Your changes are logged under {session.impersonation.impersonator.name}. Access ends at {formatTime(session.expiresAt)}; exiting uses your own
          platform session.
        </span>
      </p>
      <Button size="sm" variant="secondary" className="border-transparent" busy={isLeaving} onClick={() => void leave()}>
        Exit Impersonation
      </Button>
    </div>
  )
}
