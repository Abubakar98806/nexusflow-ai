const locale = 'en-US'

const whole = new Intl.NumberFormat(locale)
const compact = new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 })
const money = new Intl.NumberFormat(locale, { style: 'currency', currency: 'USD', maximumFractionDigits: 0 })
const compactMoney = new Intl.NumberFormat(locale, { style: 'currency', currency: 'USD', notation: 'compact', maximumFractionDigits: 1 })
const date = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', year: 'numeric' })
const dateTime = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
const time = new Intl.DateTimeFormat(locale, { hour: 'numeric', minute: '2-digit' })
const day = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', timeZone: 'UTC' })

export const formatNumber = (value: number) => whole.format(value)
export const formatCompact = (value: number) => (value < 10_000 ? whole.format(value) : compact.format(value))
export const formatMoney = (value: number) => money.format(value)
export const formatCompactMoney = (value: number) => (value < 10_000 ? money.format(value) : compactMoney.format(value))
export const formatPercent = (value: number | null) => (value === null ? '–' : `${value}%`)
export const formatScore = (value: number) => `${Math.round(value * 100)}%`
export const formatMs = (value: number) => (value < 1000 ? `${whole.format(Math.round(value * 10) / 10)}\u00a0ms` : `${(value / 1000).toFixed(1)}\u00a0s`)
export const formatDate = (iso: string) => date.format(new Date(iso))
export const formatDateTime = (iso: string) => dateTime.format(new Date(iso))
export const formatTime = (iso: string) => time.format(new Date(iso))
/** For the API's plain dates (2026-12-29), which are UTC days. */
export const formatDay = (isoDate: string) => day.format(new Date(`${isoDate}T00:00:00Z`))

/** "lead_created" -> "Lead created" */
export const humanize = (value: string) => {
  const text = value.replaceAll('_', ' ')
  return text.charAt(0).toUpperCase() + text.slice(1)
}

export const initials = (name: string) =>
  name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('')

export const plural = (count: number, one: string, many = `${one}s`) => `${whole.format(count)} ${count === 1 ? one : many}`
