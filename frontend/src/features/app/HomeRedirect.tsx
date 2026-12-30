import { Navigate } from 'react-router'
import { homeFor } from '../../lib/roles'
import { useAccount } from '../../state/session-context'

export function HomeRedirect() {
  return <Navigate to={homeFor(useAccount().session.user.role)} replace />
}
