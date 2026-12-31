import { useMutation, useQueryClient } from '@tanstack/react-query'
import { ArrowUp, CircleAlert, CircleCheck, History, Lock, SquarePen } from 'lucide-react'
import { useEffect, useRef, useState, type FormEvent } from 'react'
import { Link, useLocation, useSearchParams } from 'react-router'
import { Badge } from '../../components/ui/Badge'
import { Button, IconButton } from '../../components/ui/Button'
import { buttonClass } from '../../components/ui/button-styles'
import { Dialog } from '../../components/ui/Dialog'
import { EmptyState, ErrorState, InlineError, Loading, Skeleton } from '../../components/ui/States'
import { useCountdown } from '../../components/ui/useCountdown'
import { api, ApiError } from '../../lib/api'
import type { Conversation } from '../../lib/types'
import { useMediaQuery } from '../../lib/useMediaQuery'
import { useAccount } from '../../state/session-context'
import { ChooseWorkspace } from '../app/WorkspaceSwitcher'
import { useDocuments } from '../knowledge/useDocuments'
import { ConversationList } from './ConversationList'
import { DocumentInspector } from './DocumentInspector'
import { toExchanges, withAnswer } from './exchanges'
import { ExchangeView, QuestionBubble } from './ExchangeView'
import { useConversation } from './useConversations'

const MAX_QUESTION = 2000

/** First questions to offer, by what the title of a document says it covers. */
const STARTERS = [
  { title: /service level|\bsla\b|support guidelines/i, question: 'What are the first response times?' },
  { title: /refund/i, question: 'What can be refunded?' },
  { title: /rate card/i, question: 'Which fees and discounts apply?' },
  { title: /temperature/i, question: 'What happens when the temperature leaves the agreed range?' },
  { title: /security/i, question: 'Which security certifications do you hold?' },
  { title: /onboarding/i, question: 'How long does onboarding take?' },
  { title: /getting started/i, question: 'How do I add documents?' },
]

export default function CopilotPage() {
  const { can, hasWorkspace } = useAccount()

  if (!can.ask) {
    return <ViewerNotice />
  }

  return hasWorkspace ? <Copilot /> : <ChooseWorkspace purpose="The Copilot answers from one company's documents at a time." />
}

function ViewerNotice() {
  return (
    <main className="grid flex-1 place-items-center px-6 text-center">
      <title>Copilot · NexusFlow AI</title>
      <div>
        <Lock className="mx-auto size-5 text-ink-3" aria-hidden />
        <h1 className="mt-3 text-xl font-semibold tracking-tight">Asking the Copilot needs an agent role</h1>
        <p className="mx-auto mt-2 max-w-sm text-ink-2">As a viewer you can read documents, leads and analytics. Agents and admins can also ask questions.</p>
        <Link to="/app/analytics" className={buttonClass('primary', 'md', 'mt-5')}>
          Go to analytics
        </Link>
      </div>
    </main>
  )
}

function Copilot() {
  const { auth, scope } = useAccount()
  const queryClient = useQueryClient()
  const documents = useDocuments()
  const isWide = useMediaQuery('(min-width: 80rem)')
  const { key: place } = useLocation()
  const [params, setParams] = useSearchParams()
  const [draft, setDraft] = useState('')
  const [open, setOpen] = useState<{ messageId: number; index: number } | null>(null)
  const [isHistoryOpen, setHistoryOpen] = useState(false)
  const [waitSeconds, startWait] = useCountdown()
  const end = useRef<HTMLDivElement>(null)
  // The page someone is on when an answer arrives; they may have opened another conversation meanwhile.
  const here = useRef(place)
  useEffect(() => {
    here.current = place
  }, [place])

  const ask = useMutation({
    mutationFn: ({ question, conversation_id }: { question: string; conversation_id: number | null; place: string }) => api.ask(auth, { question, conversation_id }),
    onSuccess: async (response, asked) => {
      const queryKey = [scope, 'conversations', response.conversation_id]
      await queryClient.cancelQueries({ queryKey })
      queryClient.setQueryData<Conversation>(queryKey, (known) => (known || !asked.conversation_id ? withAnswer(known, asked.question, response) : undefined))
      void queryClient.invalidateQueries({ queryKey: [scope, 'conversations', 'list'] })

      if (here.current === asked.place) {
        setOpen(null)
        if (!asked.conversation_id) {
          void setParams({ conversation: String(response.conversation_id) }, { replace: true })
        }
      }
    },
    onError: (error, asked) => {
      if (here.current === asked.place) {
        setDraft((current) => current || asked.question)
      }
      if (error instanceof ApiError && error.retryAfter) {
        startWait(error.retryAfter)
      }
      if (error instanceof ApiError && error.status === 404 && asked.conversation_id) {
        void queryClient.invalidateQueries({ queryKey: [scope, 'conversations', asked.conversation_id] })
      }
    },
  })

  const isAskedHere = ask.variables?.place === place
  const isPending = ask.isPending && isAskedHere
  // A new conversation gets its address just after its first answer.
  const activeId = Number(params.get('conversation')) || (isAskedHere && ask.data?.conversation_id) || null
  const conversation = useConversation(activeId)
  const active = activeId ? conversation.data : undefined
  const exchanges = active ? toExchanges(active.messages) : []
  const isGone = conversation.error instanceof ApiError && conversation.error.status === 404

  useEffect(() => {
    end.current?.scrollIntoView({ block: 'end' })
  }, [activeId, exchanges.length, isPending])

  const isBlocked = isPending || waitSeconds > 0 || (activeId !== null && !active)
  const send = (question: string) => {
    const text = question.trim()
    if (text.length < 2 || isBlocked) {
      return
    }
    setDraft('')
    ask.mutate({ question: text, conversation_id: activeId, place })
  }

  const show = (id: number | null) => {
    void setParams(id ? { conversation: String(id) } : {}, { replace: id === activeId })
    setHistoryOpen(false)
  }

  const latest = exchanges.at(-1)?.answer
  // With room for it, the first source of the latest answer is open until someone picks another one.
  const opened =
    open && exchanges.some(({ answer }) => answer.id === open.messageId)
      ? open
      : isWide && latest && latest.citations.length > 0
        ? { messageId: latest.id, index: 0 }
        : null
  const inspected = opened && exchanges.find(({ answer }) => answer.id === opened.messageId)?.answer
  const inspector = opened && inspected && (
    <DocumentInspector answer={inspected.content} citations={inspected.citations} index={opened.index} onSelect={(index) => setOpen({ ...opened, index })} />
  )
  const starters = STARTERS.flatMap(({ title, question }) => {
    const source = documents.data?.data.find((document) => title.test(document.title))
    return source ? [{ question, source: source.title }] : []
  })
  // The countdown explains a 429.
  const problem = isAskedHere && !(ask.error instanceof ApiError && ask.error.status === 429) ? ask.error : null

  return (
    <div className="flex min-h-0 flex-1">
      <title>Copilot · NexusFlow AI</title>

      <aside aria-label="Conversations" className="hidden w-56 shrink-0 flex-col border-r border-line bg-surface p-3 min-[1400px]:flex">
        <Button variant="secondary" className="mb-3 w-full" onClick={() => show(null)}>
          <SquarePen className="size-4" aria-hidden /> New conversation
        </Button>
        <div className="min-h-0 flex-1 overflow-y-auto">
          <ConversationList activeId={activeId} onOpen={show} />
        </div>
      </aside>

      <main className="flex min-w-0 flex-1 flex-col bg-surface">
        <header className="flex h-14 shrink-0 items-center gap-3 border-b border-line px-5">
          <h1 className="min-w-0 truncate font-semibold tracking-tight">{active && !isGone ? active.title : 'Copilot'}</h1>
          {active &&
            !isGone &&
            (active.status === 'escalated' ? (
              <Badge tone="warn">
                <CircleAlert aria-hidden /> Escalated
              </Badge>
            ) : (
              <Badge tone="good">
                <CircleCheck aria-hidden /> Resolved by AI
              </Badge>
            ))}
          <div className="ml-auto flex min-[1400px]:hidden">
            <IconButton label="Conversations" onClick={() => setHistoryOpen(true)}>
              <History className="size-4" />
            </IconButton>
            <IconButton label="New conversation" onClick={() => show(null)}>
              <SquarePen className="size-4" />
            </IconButton>
          </div>
        </header>

        <div className="min-h-0 flex-1 overflow-y-auto">
          <div className="mx-auto max-w-[44rem] space-y-10 px-5 py-8">
            {isGone ? (
              <EmptyState title="This conversation isn't available" action={<Button onClick={() => show(null)}>Start a new one</Button>}>
                It was removed, or it belongs to someone else.
              </EmptyState>
            ) : activeId !== null && !active ? (
              conversation.error ? (
                <ErrorState error={conversation.error} onRetry={() => void conversation.refetch()} />
              ) : (
                <Loading label="Opening the conversation" />
              )
            ) : null}
            {activeId === null && !isPending && (
              <div className="pt-[8vh]">
                <h2 className="text-2xl font-semibold tracking-tight">Ask about your documents</h2>
                <p className="mt-2 text-ink-2">Answers quote your knowledge base and link to the passage. Questions it can't answer go to a teammate.</p>
                {documents.data?.meta.total === 0 ? (
                  <p className="mt-6">
                    <Link to="/app/knowledge" className="font-medium text-accent hover:underline">
                      Add a first document
                    </Link>{' '}
                    to start.
                  </p>
                ) : documents.isPending ? (
                  <div className="mt-6 space-y-3">
                    {[0, 1, 2].map((row) => (
                      <Skeleton key={row} className="h-9 w-full" />
                    ))}
                  </div>
                ) : starters.length === 0 ? null : (
                  <ul className="mt-6 divide-y divide-line border-y border-line">
                    {starters.map(({ question, source }) => (
                      <li key={question}>
                        <button type="button" onClick={() => send(question)} className="flex w-full items-center justify-between gap-4 py-3 text-left hover:text-accent">
                          {question}
                          <span className="truncate text-[0.8125rem] text-ink-3">{source}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            )}
            {!isGone &&
              exchanges.map((exchange) => (
                <ExchangeView
                  key={exchange.answer.id}
                  exchange={exchange}
                  openIndex={opened?.messageId === exchange.answer.id ? opened.index : null}
                  onCite={(index) => setOpen({ messageId: exchange.answer.id, index })}
                />
              ))}
            {isPending && ask.variables && (
              <div className="space-y-5">
                <QuestionBubble>{ask.variables.question}</QuestionBubble>
                <p role="status" className="animate-pulse-soft text-ink-3">
                  Searching your documents
                </p>
              </div>
            )}
            <div ref={end} />
          </div>
        </div>

        <div className="shrink-0 px-5 pb-5">
          <div className="mx-auto max-w-[44rem] space-y-3">
            {waitSeconds > 0 && (
              <p role="alert" className="rounded-lg bg-warn-soft px-3 py-2.5 text-sm text-warn">
                You're asking faster than the limit allows. You can send again in {waitSeconds} seconds.
              </p>
            )}
            {problem && !isGone && <InlineError error={problem} />}
            {!isGone && <Composer value={draft} onChange={setDraft} onSend={() => send(draft)} isBlocked={isBlocked} />}
          </div>
        </div>
      </main>

      {isWide ? (
        <aside aria-label="Document inspector" className="w-88 shrink-0 overflow-y-auto border-l border-line bg-surface">
          <h2 className="flex h-14 items-center border-b border-line px-5 text-sm font-semibold">Document inspector</h2>
          <div className="p-5">
            {inspector || <p className="text-sm text-ink-3">Select a number in an answer to read the passage behind it.</p>}
          </div>
        </aside>
      ) : (
        inspector && (
          <Dialog kind="drawer" title="Document inspector" onClose={() => setOpen(null)}>
            {inspector}
          </Dialog>
        )
      )}

      {isHistoryOpen && (
        <Dialog kind="drawer" title="Conversations" onClose={() => setHistoryOpen(false)}>
          <ConversationList activeId={activeId} onOpen={show} />
        </Dialog>
      )}
    </div>
  )
}

function Composer({ value, onChange, onSend, isBlocked }: { value: string; onChange: (value: string) => void; onSend: () => void; isBlocked: boolean }) {
  const submit = (event: FormEvent) => {
    event.preventDefault()
    onSend()
  }

  return (
    <form onSubmit={submit} className="flex items-end gap-2 rounded-2xl border border-line-2 bg-surface p-2 focus-within:border-ink">
      <textarea
        aria-label="Question"
        placeholder="Ask a question"
        rows={1}
        maxLength={MAX_QUESTION}
        value={value}
        autoFocus
        onChange={(event) => onChange(event.target.value)}
        onKeyDown={(event) => {
          if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) {
            event.preventDefault()
            onSend()
          }
        }}
        className="field-sizing-content max-h-40 min-h-9 flex-1 resize-none bg-transparent px-2.5 py-1.5 leading-relaxed outline-none placeholder:text-ink-3"
      />
      <button
        type="submit"
        aria-label="Send question"
        disabled={isBlocked || value.trim().length < 2}
        className="grid size-9 shrink-0 place-items-center rounded-xl bg-ink text-white transition-colors hover:bg-[#2a313b] disabled:cursor-not-allowed disabled:bg-ink/25"
      >
        <ArrowUp className="size-4" aria-hidden />
      </button>
    </form>
  )
}
