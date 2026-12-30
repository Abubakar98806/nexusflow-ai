import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { Logo } from '../../components/Logo'

/** Split screen: the form on the left, on the right what the product does, shown on one answer. */
export function AuthLayout({ title, intro, children, footer }: { title: string; intro: ReactNode; children: ReactNode; footer?: ReactNode }) {
  return (
    <div className="grid min-h-dvh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
      <div className="flex flex-col px-6 py-6 sm:px-10">
        <Link to="/" className="flex self-start rounded-md">
          <Logo />
        </Link>
        <main className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">
          <h1 className="text-[1.75rem] leading-tight font-semibold tracking-tight">{title}</h1>
          <p className="mt-2 text-ink-2">{intro}</p>
          <div className="mt-8">{children}</div>
        </main>
        <footer className="flex items-center justify-between text-[0.8125rem] text-ink-3">
          <span>© {new Date().getFullYear()} NexusFlow AI</span>
          {footer}
        </footer>
      </div>

      <aside className="hidden items-center bg-ink px-12 text-white lg:flex xl:px-20">
        <figure className="max-w-lg">
          <p className="text-white/60">What is the first response time for a P1 incident?</p>
          <p className="mt-5 text-[1.75rem] leading-[1.35] font-medium tracking-tight">
            P1 incidents get a first response within 15 minutes, day and night.{' '}
            <span className="inline-grid h-7 min-w-7 -translate-y-1 place-items-center rounded-md bg-mark px-1.5 align-middle font-mono text-sm text-ink">1</span>
          </p>
          <figcaption className="mt-10 border-t border-white/15 pt-5 text-sm">
            <div className="flex items-baseline justify-between gap-4">
              <span className="font-medium">Enterprise Client Support SLA</span>
              <span className="text-white/60">Incident severity and response times</span>
            </div>
            <p className="mt-3 leading-7 text-white/75">
              P1 Critical: payments or settlement unavailable.{' '}
              <span className="rounded-sm bg-mark box-decoration-clone px-1 py-0.5 text-ink">First response: 15 minutes, 24/7.</span> Target resolution: 2 hours.
            </p>
          </figcaption>
        </figure>
      </aside>
    </div>
  )
}
