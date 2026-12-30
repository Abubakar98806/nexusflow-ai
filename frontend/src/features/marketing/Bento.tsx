import { Check, CircleAlert, Minus } from 'lucide-react'
import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

function Cell({ title, text, className, children }: { title: string; text: string; className?: string; children: ReactNode }) {
  return (
    <article className={cn('flex min-w-0 flex-col rounded-2xl border border-line bg-surface p-6', className)}>
      <h3 className="text-lg font-semibold tracking-tight">{title}</h3>
      <p className="mt-1.5 max-w-md text-ink-2">{text}</p>
      <div className="mt-6 flex flex-1 flex-col justify-end">{children}</div>
    </article>
  )
}

const FACTORS = [
  ['Starting score', 20],
  ['Intent: purchase', 30],
  ['Deal value', 12],
  ['Decision maker', 10],
  ['Company size', 8],
  ['Time pressure', 6],
] as const

const TRACE = [
  ['New lead arrives', 1.1],
  ['Read sentiment and intent', 0.4],
  ['Score is 70 or higher', 0.1],
  ['Assign to available agent', 6.2],
  ['Notify the agent', 4.8],
] as const

const ROLES = [
  { label: 'Read documents, leads and analytics', admin: true, agent: true, viewer: true },
  { label: 'Ask the Copilot, run workflows', admin: true, agent: true, viewer: false },
  { label: 'Edit workflows, delete documents', admin: true, agent: false, viewer: false },
]

export function Bento() {
  return (
    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-6">
      <Cell
        className="lg:col-span-4"
        title="Open any citation and read the passage"
        text="Every statement links to the document and passage it came from, so checking an answer takes one click."
      >
        <div className="grid gap-3 rounded-xl bg-plane p-4 sm:grid-cols-[1fr_1.1fr]">
          <div className="rounded-lg border border-line bg-surface p-4 text-sm leading-relaxed">
            Refund requests must arrive within 90 days of the statement date.{' '}
            <span className="inline-grid h-5 min-w-5 place-items-center rounded bg-mark px-1 font-mono text-xs">1</span> Approved refunds are posted within 5
            business days. <span className="inline-grid h-5 min-w-5 place-items-center rounded bg-ink/8 px-1 font-mono text-xs">2</span>
          </div>
          <div className="rounded-lg border border-line bg-surface p-4 text-sm">
            <p className="font-medium">Fee Refund and Dispute Policy</p>
            <p className="text-xs text-ink-3">How to request a refund</p>
            <p className="mt-3 leading-relaxed text-ink-2">
              Send the request to the relationship manager with the account number.{' '}
              <span className="evidence text-ink">Requests must arrive within 90 days of the statement date.</span>
            </p>
          </div>
        </div>
      </Cell>

      <Cell className="lg:col-span-2" title="It says when it doesn't know" text="Questions your documents don't cover go to a person. No invented answers.">
        <div className="rounded-xl bg-warn-soft p-4 text-sm">
          <p className="flex items-center gap-1.5 font-medium text-warn">
            <CircleAlert className="size-4" aria-hidden /> Flagged for a teammate
          </p>
          <p className="mt-2 font-medium">Do you offer warehouse robotics leasing?</p>
          <p className="mt-1 text-ink-2">The knowledge base does not cover this question, so a teammate will follow up.</p>
        </div>
      </Cell>

      <Cell className="lg:col-span-3" title="See what every step of a workflow did" text="Build the flow on a canvas. Each run records what a step received, returned and how long it took.">
        <ol className="rounded-xl bg-plane p-2 font-mono text-[0.8125rem]">
          {TRACE.map(([label, duration], index) => (
            <li key={label} className="flex items-center gap-3 px-3 py-1.5">
              <span className="w-3 text-ink-3">{index + 1}</span>
              <Check className="size-3.5 shrink-0 text-good" strokeWidth={3} aria-label="Completed" />
              <span className="min-w-0 flex-1 truncate">{label}</span>
              <span className="text-ink-3">{duration} ms</span>
            </li>
          ))}
        </ol>
      </Cell>

      <Cell className="lg:col-span-3" title="Lead scores that show their working" text="Scores come from what a lead wrote and who they are. You see the points behind each one.">
        <dl className="grid grid-cols-[1fr_auto] gap-x-6 gap-y-1.5 rounded-xl bg-plane p-4 text-sm">
          {FACTORS.map(([label, points]) => (
            <div key={label} className="contents">
              <dt className="text-ink-2">{label}</dt>
              <dd className="text-right font-mono">+{points}</dd>
            </div>
          ))}
          <div className="contents font-semibold">
            <dt className="border-t border-line-2 pt-2">Score</dt>
            <dd className="border-t border-line-2 pt-2 text-right font-mono">86</dd>
          </div>
        </dl>
      </Cell>

      <Cell className="lg:col-span-2" title="Bring a model, or don't" text="Connect OpenAI or Gemini. Without a key, the built-in engine quotes your documents directly.">
        <ul className="divide-y divide-line rounded-xl border border-line text-sm">
          {[
            ['OpenAI', 'Your API key'],
            ['Google Gemini', 'Your API key'],
            ['Built-in engine', 'No key, no usage fees'],
          ].map(([name, note]) => (
            <li key={name} className="flex justify-between gap-3 px-4 py-2.5">
              <span className="font-medium">{name}</span>
              <span className="text-right text-ink-3">{note}</span>
            </li>
          ))}
        </ul>
      </Cell>

      <Cell className="lg:col-span-4" title="Each company sees only its own data" text="Workspaces are separated on every request, and roles decide who can change what. Changes are written to an audit log.">
        <div className="overflow-x-auto rounded-xl border border-line">
          <table className="w-full text-sm">
            <thead className="text-left text-[0.8125rem] text-ink-3">
              <tr>
                <th className="px-4 py-2 font-medium">What a role can do</th>
                {['Admin', 'Agent', 'Viewer'].map((role) => (
                  <th key={role} className="w-14 px-1 py-2 text-center font-medium sm:w-20">
                    {role}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-line border-t border-line">
              {ROLES.map(({ label, ...access }) => (
                <tr key={label}>
                  <td className="px-4 py-2.5">{label}</td>
                  {Object.entries(access).map(([role, isAllowed]) => (
                    <td key={role} className="px-2 text-center">
                      {isAllowed ? <Check className="mx-auto size-4 text-good" aria-label="Yes" /> : <Minus className="mx-auto size-4 text-ink-3" aria-label="No" />}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Cell>
    </div>
  )
}
