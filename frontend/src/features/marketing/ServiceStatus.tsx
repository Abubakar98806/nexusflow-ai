import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { cn } from '../../lib/cn'

/** The API's real state, from its public ping. */
export function ServiceStatus() {
  const { isSuccess, isError } = useQuery({ queryKey: ['ping'], queryFn: api.ping, refetchInterval: 60_000 })

  return (
    <span className="inline-flex items-center gap-2">
      <span aria-hidden className={cn('size-2 rounded-full', isSuccess ? 'bg-good' : isError ? 'bg-bad' : 'animate-pulse-soft bg-line-2')} />
      {isSuccess ? 'API is responding' : isError ? 'API is not responding' : 'Checking the API'}
    </span>
  )
}
