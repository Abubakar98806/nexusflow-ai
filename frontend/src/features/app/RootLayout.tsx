import { Outlet, ScrollRestoration, useNavigation } from 'react-router'

export function RootLayout() {
  const isLoading = useNavigation().state === 'loading'

  return (
    <>
      {isLoading && <div role="progressbar" aria-label="Loading page" className="fixed inset-x-0 top-0 z-50 h-0.5 animate-pulse-soft bg-accent" />}
      <Outlet />
      <ScrollRestoration />
    </>
  )
}
