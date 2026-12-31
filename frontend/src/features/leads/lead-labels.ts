import type { Tone } from '../../components/ui/Badge'
import type { LeadIntent, LeadSentiment, LeadStatus } from '../../lib/types'

/** Scores from here up count as hot in the API's analytics. */
export const HOT_SCORE = 70

export const LEAD_STATUSES: LeadStatus[] = ['new', 'contacted', 'qualified', 'proposal', 'won', 'lost']
export const LEAD_INTENTS: LeadIntent[] = ['purchase', 'pricing', 'integration', 'support', 'cancellation', 'information']
export const LEAD_SOURCES = ['website', 'referral', 'partner', 'email_campaign', 'linkedin', 'trade_show', 'phone']
export const LEAD_SENTIMENTS: LeadSentiment[] = ['positive', 'neutral', 'negative']

export const STATUS_TONE: Record<LeadStatus, Tone> = {
  new: 'accent',
  contacted: 'neutral',
  qualified: 'neutral',
  proposal: 'neutral',
  won: 'good',
  lost: 'bad',
}
