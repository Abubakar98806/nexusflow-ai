/** Worked examples for the homepage. Facts come from the logistics documents the API is seeded with. */
export interface Scenario {
  question: string
  passages: Array<{ document: string; section: string; relevance: number }>
  answer: string
  source: { document: string; before: string; quote: string } | null
  followUp: Array<{ label: string; result: string }>
}

export const SCENARIOS: Scenario[] = [
  {
    question: 'Is a booking refundable if it is cancelled 5 hours before pickup?',
    passages: [
      { document: 'Refund and Cargo Claims Policy', section: 'Cancelling a booking', relevance: 1 },
      { document: 'Freight Service Level Agreement', section: 'Service credits', relevance: 0.44 },
    ],
    answer: 'Yes, at 75%. Bookings cancelled between 24 and 4 hours before pickup are refunded at 75%.',
    source: {
      document: 'Refund and Cargo Claims Policy',
      before: 'Bookings cancelled more than 24 hours before pickup are refunded in full.',
      quote: 'Bookings cancelled between 24 and 4 hours before pickup are refunded at 75%.',
    },
    followUp: [
      { label: 'Read sentiment', result: 'neutral' },
      { label: 'Covered by a policy?', result: 'yes' },
      { label: 'Send reply to agents', result: '2 people' },
    ],
  },
  {
    question: 'Our Priority Express shipment arrived 6 hours late. What do we get back?',
    passages: [
      { document: 'Freight Service Level Agreement', section: 'Service credits for late delivery', relevance: 0.84 },
      { document: 'Freight Service Level Agreement', section: 'Delivery commitments', relevance: 0.52 },
    ],
    answer: 'A credit of 25% of the freight charge, because the shipment was more than 4 hours late.',
    source: {
      document: 'Freight Service Level Agreement',
      before: 'Service credits for late delivery.',
      quote: 'Priority Express shipments that arrive more than 4 hours late receive a credit of 25% of the freight charge.',
    },
    followUp: [
      { label: 'Read sentiment', result: 'negative' },
      { label: 'Covered by a policy?', result: 'yes' },
      { label: 'Send reply to agents', result: '2 people' },
    ],
  },
  {
    question: 'Can the driver assemble the shelving in our showroom?',
    passages: [],
    answer: 'The knowledge base does not cover this question, so it has been flagged for a teammate to follow up.',
    source: null,
    followUp: [
      { label: 'Read sentiment', result: 'neutral' },
      { label: 'Covered by a policy?', result: 'no' },
      { label: 'Escalate to management', result: '1 person' },
    ],
  },
]
