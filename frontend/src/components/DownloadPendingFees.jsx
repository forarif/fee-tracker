import { useState } from 'react'
import { download } from '../api/client'
import { todayInIndia } from '../utils/date'
import { ErrorMessage } from './Status'

export default function DownloadPendingFees() {
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  async function handleClick() {
    setError(null)
    setSaving(true)
    try {
      await download('/api/reports/pending-fees.csv', `pending-fees-${todayInIndia()}.csv`)
    } catch (failure) {
      setError(failure)
    } finally {
      setSaving(false)
    }
  }

  return (
    <div>
      <button type="button" className="button" disabled={saving} onClick={handleClick}>
        {saving ? 'Preparing…' : 'Download pending fees (CSV)'}
      </button>
      {error && <ErrorMessage error={error} />}
    </div>
  )
}
