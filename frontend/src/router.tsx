import { createBrowserRouter } from 'react-router'
import { AppLayout } from './features/app/AppLayout'
import { HomeRedirect } from './features/app/HomeRedirect'
import { NotFoundPage, RouteErrorPage } from './features/app/RouteErrorPage'
import { RootLayout } from './features/app/RootLayout'

const page = (load: () => Promise<{ default: React.ComponentType }>) => async () => ({ Component: (await load()).default })

export const router = createBrowserRouter([
  {
    Component: RootLayout,
    ErrorBoundary: RouteErrorPage,
    // The first page's code is still loading; index.html is blank until then.
    HydrateFallback: () => null,
    children: [
      { path: '/', lazy: page(() => import('./features/marketing/HomePage')) },
      { path: '/login', lazy: page(() => import('./features/auth/LoginPage')) },
      { path: '/register', lazy: page(() => import('./features/auth/RegisterPage')) },
      {
        path: '/app',
        Component: AppLayout,
        children: [
          { index: true, Component: HomeRedirect },
          {
            // Keeps the sidebar in place when one screen fails.
            ErrorBoundary: RouteErrorPage,
            children: [
              { path: 'overview', lazy: page(() => import('./features/analytics/OverviewPage')) },
              { path: 'analytics', lazy: page(() => import('./features/analytics/AnalyticsPage')) },
              { path: 'copilot', lazy: page(() => import('./features/copilot/CopilotPage')) },
              { path: 'workflows', lazy: page(() => import('./features/workflows/WorkflowsPage')) },
              { path: 'knowledge', lazy: page(() => import('./features/knowledge/KnowledgePage')) },
              { path: 'leads', lazy: page(() => import('./features/leads/LeadsPage')) },
            ],
          },
        ],
      },
      { path: '*', Component: NotFoundPage },
    ],
  },
])
