import type { ReactNode } from 'react'

export function PageHeader({ title, detail, children }: { title: string; detail?: ReactNode; children?: ReactNode }) {
  return (
    <header className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
      <title>{`${title} · NexusFlow AI`}</title>
      <div>
        <h1 className="text-[1.375rem] font-semibold tracking-tight">{title}</h1>
        {detail && <p className="mt-0.5 text-sm text-ink-2">{detail}</p>}
      </div>
      {children && <div className="flex flex-wrap items-center gap-2">{children}</div>}
    </header>
  )
}

/** Scrolling page body shared by the list and dashboard screens. */
export function Page({ children }: { children: ReactNode }) {
  return (
    <main className="min-h-0 flex-1 overflow-y-auto">
      <div className="mx-auto max-w-[84rem] space-y-5 px-4 py-6 sm:px-7">{children}</div>
    </main>
  )
}
