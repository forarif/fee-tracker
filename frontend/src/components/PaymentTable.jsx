import { useState } from 'react'
import { api } from '../api/client'
import { useAuth } from '../context/AuthContext'
import { formatDate, formatDateTime } from '../utils/date'
import { formatPaise } from '../utils/money'
import { PAYMENT_METHODS } from '../utils/paymentMethods'
import Field from './Field'
import { Empty, ErrorMessage } from './Status'

export default function PaymentTable({ payments, onCancelled }) {
  const { isAdmin } = useAuth()
  const [cancelling, setCancelling] = useState(null)

  if (payments.length === 0) return <Empty>No payments yet.</Empty>

  return (
    <>
      {cancelling && (
        <CancelPaymentForm
          key={cancelling.id}
          payment={cancelling}
          onClose={() => setCancelling(null)}
          onCancelled={onCancelled}
        />
      )}
      <table className="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Method</th>
            <th>Recorded by</th>
            <th className="number">Amount</th>
            {isAdmin && <th className="number">Action</th>}
          </tr>
        </thead>
        <tbody>
          {payments.map((payment) => (
            <tr key={payment.id} className={payment.cancellation ? 'cancelled' : undefined}>
              <td data-label="Date" className="nowrap">{formatDate(payment.paid_on)}</td>
              <td data-label="Method">{PAYMENT_METHODS[payment.method]}</td>
              <td data-label="Recorded by">
                <span>
                  {payment.recorded_by}
                  {payment.cancellation && <Cancellation details={payment.cancellation} />}
                </span>
              </td>
              <td data-label="Amount" className="number">
                {payment.cancellation ? (
                  <span>
                    <s>{formatPaise(payment.amount_paise)}</s> <span className="badge badge-cancelled">Cancelled</span>
                  </span>
                ) : (
                  formatPaise(payment.amount_paise)
                )}
              </td>
              {isAdmin && (
                <td data-label="Action" className="number">
                  {payment.cancellation ? (
                    <span className="muted">None</span>
                  ) : (
                    <button
                      type="button"
                      className="button button-small"
                      aria-label={`Cancel payment of ${formatPaise(payment.amount_paise)} on ${formatDate(payment.paid_on)}`}
                      onClick={() => setCancelling(payment)}
                    >
                      Cancel
                    </button>
                  )}
                </td>
              )}
            </tr>
          ))}
        </tbody>
      </table>
    </>
  )
}

function Cancellation({ details }) {
  return (
    <span className="muted small">
      Cancelled by {details.cancelled_by} on {formatDateTime(details.cancelled_at)}. Reason: {details.reason}
    </span>
  )
}

function CancelPaymentForm({ payment, onClose, onCancelled }) {
  const [reason, setReason] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)
  const amount = formatPaise(payment.amount_paise)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)
    setSaving(true)
    try {
      await api(`/api/payments/${payment.id}/cancel`, { method: 'POST', body: { reason } })
      onClose()
      onCancelled(`Payment of ${amount} cancelled. The balance is corrected.`)
    } catch (failure) {
      setError(failure)
      setSaving(false)
    }
  }

  return (
    <form className="card" onSubmit={handleSubmit} noValidate>
      <h3>
        Cancel the payment of {amount} from {formatDate(payment.paid_on)}?
      </h3>
      <p className="muted">The payment stays in the list, marked as cancelled. This cannot be undone.</p>
      {error && error.status !== 422 && <ErrorMessage error={error} />}
      <Field
        label="Reason"
        name="reason"
        errors={error?.errors}
        maxLength={255}
        autoComplete="off"
        autoFocus
        value={reason}
        onChange={(event) => setReason(event.target.value)}
      />
      <div className="actions">
        <button type="submit" className="button button-danger" disabled={saving}>
          {saving ? 'Cancelling…' : 'Cancel this payment'}
        </button>
        <button type="button" className="button" disabled={saving} onClick={onClose}>
          Keep payment
        </button>
      </div>
    </form>
  )
}
