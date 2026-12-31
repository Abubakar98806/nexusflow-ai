import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Check, Copy, RefreshCw } from 'lucide-react'
import { useState } from 'react'
import { Button, IconButton } from '../../components/ui/Button'
import { TextField } from '../../components/ui/Field'
import { InlineError } from '../../components/ui/States'
import { api } from '../../lib/api'
import { API_BASE_URL } from '../../lib/config'
import { useAccount } from '../../state/session-context'

const COPIED_MS = 1800

/** The address other systems call to start the workflow. */
export function WebhookAddress({ workflowId, token }: { workflowId: number | null; token: string | null | undefined }) {
  const { auth, scope } = useAccount()
  const queryClient = useQueryClient()
  const [isCopied, setCopied] = useState(false)
  const [isConfirming, setConfirming] = useState(false)
  const renew = useMutation({
    mutationFn: () => api.renewWebhook(auth, workflowId!),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: [scope, 'workflows'] })
      setConfirming(false)
    },
  })

  if (!token) {
    return <p className="rounded-lg bg-plane px-3 py-2.5 text-[0.8125rem] text-ink-2">Save the workflow to get its webhook address.</p>
  }

  const address = `${new URL(API_BASE_URL, window.location.origin).href}/hooks/${token}`

  return (
    <div className="space-y-2">
      <TextField
        label="Webhook address"
        readOnly
        value={address}
        onFocus={(event) => event.target.select()}
        className="h-10 w-full rounded-lg border border-line-2 bg-plane pr-10 pl-3 font-mono text-xs text-ink-2"
        hint="Send JSON or a form with POST. Whoever has the address can start the workflow."
        trailing={
          <IconButton
            label={isCopied ? 'Copied' : 'Copy the address'}
            onClick={() => {
              void navigator.clipboard.writeText(address).then(() => {
                setCopied(true)
                window.setTimeout(() => setCopied(false), COPIED_MS)
              })
            }}
          >
            {isCopied ? <Check className="size-4 text-good" /> : <Copy className="size-4" />}
          </IconButton>
        }
      />
      {renew.error && <InlineError error={renew.error} />}
      {isConfirming ? (
        <div className="flex flex-wrap items-center gap-2">
          <p className="w-full text-[0.8125rem] text-ink-2">The current address stops working at once.</p>
          <Button size="sm" busy={renew.isPending} onClick={() => renew.mutate()}>
            Replace it
          </Button>
          <Button size="sm" variant="secondary" onClick={() => setConfirming(false)}>
            Keep it
          </Button>
        </div>
      ) : (
        <Button size="sm" variant="ghost" className="-ml-3" onClick={() => setConfirming(true)}>
          <RefreshCw className="size-3.5" aria-hidden /> Replace the address
        </Button>
      )}
    </div>
  )
}
