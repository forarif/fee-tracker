/** Today in India as YYYY-MM-DD, the same day the API uses. */
export function todayInIndia() {
  return new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Kolkata' })
}

/** "2026-12-24" becomes "24 Dec 2026" */
export function formatDate(date) {
  return new Date(`${date}T00:00:00Z`).toLocaleDateString('en-IN', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
  })
}

/** "2026-12" becomes "Dec 2026" */
export function formatMonth(month, options = { month: 'short', year: 'numeric' }) {
  return new Date(`${month}-01T00:00:00Z`).toLocaleDateString('en-IN', { ...options, timeZone: 'UTC' })
}

/** "2026-12-24T18:05:00+05:30" becomes "24 Dec 2026, 6:05 pm" in Indian time */
export function formatDateTime(timestamp) {
  return new Date(timestamp).toLocaleString('en-IN', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Kolkata',
  })
}
