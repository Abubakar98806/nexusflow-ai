import type { Role } from './types'

export const ROLE_LABEL: Record<Role, string> = {
  super_admin: 'Platform owner',
  admin: 'Admin',
  agent: 'Agent',
  viewer: 'Viewer',
}

const HOME: Record<Role, string> = {
  super_admin: '/app/overview',
  admin: '/app/overview',
  agent: '/app/copilot',
  viewer: '/app/analytics',
}

export const homeFor = (role: Role): string => HOME[role]

/** Mirrors the role middleware in backend/routes/api.php. The API enforces it; this keeps the UI honest. */
export const permissionsFor = (role: Role) => {
  const operates = role !== 'viewer'
  const configures = role === 'super_admin' || role === 'admin'

  return {
    ask: operates,
    addKnowledge: operates,
    updateLeads: operates,
    runWorkflows: operates,
    deleteKnowledge: configures,
    editWorkflows: configures,
  }
}

export type Permissions = ReturnType<typeof permissionsFor>
