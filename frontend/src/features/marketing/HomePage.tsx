import { ArrowRight, Check } from 'lucide-react'
import { Link } from 'react-router'
import { Logo } from '../../components/Logo'
import { buttonClass } from '../../components/ui/button-styles'
import { cn } from '../../lib/cn'
import { homeFor } from '../../lib/roles'
import { useSession } from '../../state/session-context'
import { ArchitecturePreview } from './ArchitecturePreview'
import { Bento } from './Bento'
import { ServiceStatus } from './ServiceStatus'

/** Monthly list prices, matching WorkspacePlan::listPriceCents() in the API. */
const PLANS = [
  {
    name: 'Starter',
    price: '$49',
    audience: 'For a first team putting its policies to work.',
    features: ['Copilot with cited answers', 'Knowledge base for PDF, Word and text', 'Visual workflow builder', 'Lead scoring'],
  },
  {
    name: 'Pro',
    price: '$299',
    audience: 'For support and sales teams that rely on it daily.',
    features: ['Everything in Starter', 'Priority email support', 'Help connecting OpenAI or Gemini', 'A setup session for your first workflow'],
    isFeatured: true,
  },
  {
    name: 'Enterprise',
    price: '$1,499',
    audience: 'For regulated companies with several departments.',
    features: ['Everything in Pro', 'Onboarding with a named contact', 'Help importing existing documents', 'Annual invoicing'],
  },
]

export default function HomePage() {
  const { session } = useSession()

  return (
    <div className="bg-surface">
      <title>NexusFlow AI: answers with sources, workflows with receipts</title>
      <header className="sticky top-0 z-20 border-b border-line/70 bg-surface/75 backdrop-blur-lg backdrop-saturate-150">
        <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5 sm:px-8">
          <Link to="/" className="flex rounded-md">
            <Logo className="max-sm:text-[0.9375rem]" />
          </Link>
          <nav aria-label="Sections" className="hidden gap-7 text-sm text-ink-2 md:flex">
            <a href="#product" className="hover:text-ink">
              Product
            </a>
            <a href="#pricing" className="hover:text-ink">
              Pricing
            </a>
          </nav>
          <div className="flex items-center gap-2">
            {session ? (
              <Link to={homeFor(session.user.role)} className={buttonClass()}>
                Open workspace
              </Link>
            ) : (
              <>
                <Link to="/login" className={buttonClass('ghost')}>
                  Sign In
                </Link>
                <Link to="/register" className={buttonClass('primary', 'md', 'max-sm:hidden')}>
                  Start Free Trial
                </Link>
              </>
            )}
          </div>
        </div>
      </header>

      <main>
        <section className="mx-auto max-w-7xl px-5 pt-14 sm:px-8 sm:pt-20">
          <div className="grid items-end gap-x-12 gap-y-6 lg:grid-cols-[1.5fr_1fr]">
            <h1 className="text-[2.5rem] leading-[1.05] font-semibold tracking-[-0.035em] sm:text-6xl">
              AI answers you can <span className="evidence mx-[-0.05em] px-[0.05em]">check</span>, and work that follows through
            </h1>
            <div>
              <p className="text-lg leading-relaxed text-ink-2">
                NexusFlow AI answers customers from your own documents, shows the source, and hands the next step to a workflow you can inspect.
              </p>
              <div className="mt-6 flex flex-wrap gap-3">
                <Link to="/register" className={buttonClass('primary', 'lg')}>
                  Start Free Trial <ArrowRight className="size-4" aria-hidden />
                </Link>
                <a href="#product" className={buttonClass('secondary', 'lg')}>
                  See how it works
                </a>
              </div>
            </div>
          </div>
          <div className="mt-12">
            <ArchitecturePreview />
          </div>
        </section>

        <section id="product" className="mx-auto max-w-7xl px-5 pt-24 sm:px-8 sm:pt-32">
          <h2 className="max-w-2xl text-3xl leading-tight font-semibold tracking-tight sm:text-[2.5rem]">Built for teams that have to be right</h2>
          <div className="mt-10">
            <Bento />
          </div>
        </section>

        <section id="pricing" className="mx-auto max-w-7xl px-5 pt-24 sm:px-8 sm:pt-32">
          <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-[2.5rem]">Pricing per workspace, not per seat</h2>
          <p className="mt-3 text-lg text-ink-2">Every workspace starts with a Starter trial. No card needed.</p>
          <div className="mt-10 grid gap-4 lg:grid-cols-3">
            {PLANS.map((plan) => (
              <article key={plan.name} className={cn('flex flex-col rounded-2xl border p-7', plan.isFeatured ? 'border-ink bg-ink text-white' : 'border-line bg-surface')}>
                <h3 className="text-lg font-semibold">{plan.name}</h3>
                <p className={cn('mt-1', plan.isFeatured ? 'text-white/70' : 'text-ink-2')}>{plan.audience}</p>
                <p className="mt-6 flex items-baseline gap-1.5">
                  <span className="text-[2.75rem] leading-none font-semibold tracking-tight">{plan.price}</span>
                  <span className={plan.isFeatured ? 'text-white/70' : 'text-ink-3'}>per month</span>
                </p>
                <ul className="mt-7 mb-8 space-y-2.5">
                  {plan.features.map((feature) => (
                    <li key={feature} className="flex gap-2.5">
                      <Check className={cn('mt-1 size-4 shrink-0', plan.isFeatured ? 'text-mark' : 'text-good')} aria-hidden />
                      {feature}
                    </li>
                  ))}
                </ul>
                <Link
                  to="/register"
                  aria-label={`Start free trial, ${plan.name}`}
                  className={cn(buttonClass('secondary', 'lg', 'mt-auto w-full'), plan.isFeatured && 'border-transparent')}
                >
                  Start Free Trial
                </Link>
              </article>
            ))}
          </div>
        </section>

        <section className="mx-auto max-w-7xl px-5 py-24 sm:px-8 sm:py-32">
          <div className="flex flex-wrap items-end justify-between gap-8 border-t border-line pt-12">
            <h2 className="max-w-xl text-3xl leading-tight font-semibold tracking-tight sm:text-[2.5rem]">Add one policy. Ask it a question.</h2>
            <Link to="/register" className={buttonClass('primary', 'lg')}>
              Start Free Trial <ArrowRight className="size-4" aria-hidden />
            </Link>
          </div>
        </section>
      </main>

      <footer className="border-t border-line">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-ink-3 sm:px-8">
          <span>© {new Date().getFullYear()} NexusFlow AI</span>
          <ServiceStatus />
        </div>
      </footer>
    </div>
  )
}
