import { Link } from 'react-router'
import { Button } from '../../components/ui/Button'
import { buttonClass } from '../../components/ui/button-styles'

export function RouteErrorPage() {
  return (
    <main className="grid min-h-[70dvh] place-items-center px-6 text-center">
      <div>
        <h1 className="text-xl font-semibold tracking-tight">This page couldn't load</h1>
        <p className="mt-2 max-w-sm text-ink-2">A new version may have been published while the page was open. Reloading usually fixes it.</p>
        <Button className="mt-5" onClick={() => window.location.reload()}>
          Reload page
        </Button>
      </div>
    </main>
  )
}

export function NotFoundPage() {
  return (
    <main className="grid min-h-dvh place-items-center px-6 text-center">
      <title>Page not found · NexusFlow AI</title>
      <div>
        <h1 className="text-xl font-semibold tracking-tight">There is no page at this address</h1>
        <p className="mt-2 text-ink-2">Check the link, or start again from the homepage.</p>
        <Link to="/" className={buttonClass('primary', 'md', 'mt-5')}>
          Go to homepage
        </Link>
      </div>
    </main>
  )
}
