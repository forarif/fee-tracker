// Money is always whole paise. These helpers never use decimal numbers, so nothing is rounded.

/** 12345650 becomes "₹1,23,456.50" */
export function formatPaise(paise) {
  return `₹${Math.trunc(paise / 100).toLocaleString('en-IN')}.${lastTwoDigits(paise)}`
}

/** For chart lines only: 15000000 becomes "₹1.5L" (L is lakh, Cr is crore) */
export function formatShortRupees(paise) {
  const rupees = paise / 100
  if (rupees >= 1e7) return `₹${rupees / 1e7}Cr`
  if (rupees >= 1e5) return `₹${rupees / 1e5}L`
  if (rupees >= 1e3) return `₹${rupees / 1e3}K`
  return `₹${rupees}`
}

/** 150050 becomes "1500.50", for showing in an input */
export function paiseToInput(paise) {
  return `${Math.trunc(paise / 100)}.${lastTwoDigits(paise)}`
}

/** "1,500.5" becomes 150050. Returns null when the text is not a valid amount. */
export function parseRupees(text) {
  const match = /^(\d{1,10})(?:\.(\d{1,2}))?$/.exec(text.replaceAll(',', '').trim())
  if (!match) return null

  const [, rupees, paise = ''] = match
  return Number(rupees) * 100 + Number(paise.padEnd(2, '0'))
}

function lastTwoDigits(paise) {
  return String(paise % 100).padStart(2, '0')
}
