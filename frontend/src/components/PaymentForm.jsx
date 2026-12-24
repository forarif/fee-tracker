import { useState } from 'react'
import { api } from '../api/client'
import { todayInIndia } from '../utils/date'
import { formatPaise, parseRupees } from '../utils/money'
import { PAYMENT_METHODS } from '../utils/paymentMethods'
import Field from './Field'
import { ErrorMessage } from './Status'

export default function PaymentForm({ student, onSaved }) {
  const [amount, setAmount] = useState('')
  const [paidOn, setPaidOn] = useState(todayInIndia)
  const [method, setMethod] = useState('cash')
  // One ID per payment. If the answer is lost and the user tries again, the API sees the same ID and saves it once.
  const [requestId, setRequestId] = useState(() => crypto.randomUUID())
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)

    const paise = parseRupees(amount)
    if (!paise) {
      setError({ errors: { amount_paise: ['Enter an amount in rupees, for example 1500 or 1500.50.'] } })
      return
    }

    setSaving(true)
    try {
      await api(`/api/students/${student.id}/payments`, {
        method: 'POST',
        body: { amount_paise: paise, paid_on: paidOn, method, request_id: requestId },
      })
      setAmount('')
      setRequestId(crypto.randomUUID())
      onSaved(`Payment of ${formatPaise(paise)} saved. The receipt will be emailed to ${student.email}.`)
    } catch (failure) {
      setError(failure)
    } finally {
      setSaving(false)
    }
  }

  return (
    <form className="card" onSubmit={handleSubmit} noValidate>
      <h2>Record a payment</h2>
      {error?.message && !hasFieldErrors(error) && <ErrorMessage error={error} />}
      <div className="form-row">
        <Field
          label="Amount (₹)"
          name="amount_paise"
          errors={error?.errors}
          inputMode="decimal"
          autoComplete="off"
          value={amount}
          onChange={(event) => setAmount(event.target.value)}
        />
        <Field
          label="Payment date"
          name="paid_on"
          errors={error?.errors}
          type="date"
          max={todayInIndia()}
          value={paidOn}
          onChange={(event) => setPaidOn(event.target.value)}
        />
        <Field
          label="Method"
          name="method"
          errors={error?.errors}
          as="select"
          value={method}
          onChange={(event) => setMethod(event.target.value)}
        >
          {Object.entries(PAYMENT_METHODS).map(([value, label]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </Field>
      </div>
      <button type="submit" className="button button-primary" disabled={saving}>
        {saving ? 'Saving…' : 'Save payment'}
      </button>
    </form>
  )
}

function hasFieldErrors(error) {
  return Object.keys(error.errors ?? {}).length > 0
}
