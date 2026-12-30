import type { AnswerMessage, AskResponse, Conversation, ConversationMessage } from '../../lib/types'

export interface Exchange {
  question: string
  answer: AnswerMessage
}

/** Pairs each answer with the question before it. */
export function toExchanges(messages: ConversationMessage[]): Exchange[] {
  const exchanges: Exchange[] = []
  let question = ''

  for (const message of messages) {
    if (message.role === 'user') {
      question = message.content
    } else {
      exchanges.push({ question, answer: message })
    }
  }

  return exchanges
}

/** The conversation with a fresh answer added, so it shows without reading everything again. */
export function withAnswer(known: Conversation | undefined, question: string, response: AskResponse): Conversation {
  const now = new Date().toISOString()
  const { message_id, answer, grounded, citations, confidence_score, latency_ms, provider, model, usage } = response

  return {
    id: response.conversation_id,
    title: known?.title ?? question,
    status: response.conversation_status,
    messages: [
      ...(known?.messages ?? []),
      // The API does not return the question's own id; the next read replaces this one.
      { id: -message_id, role: 'user', content: question, created_at: now },
      { id: message_id, role: 'assistant', content: answer, grounded, citations, confidence_score, latency_ms, provider, model, usage, created_at: now },
    ],
    created_at: known?.created_at ?? now,
    updated_at: now,
  }
}
