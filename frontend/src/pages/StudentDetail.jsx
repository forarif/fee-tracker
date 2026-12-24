import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import PaymentForm from '../components/PaymentForm'
import PaymentTable from '../components/PaymentTable'
import ReminderDraft from '../components/ReminderDraft'
import { ErrorMessage, Loading } from '../components/Status'
import { useAuth } from '../context/AuthContext'
import { useApi } from '../hooks/useApi'
import { formatPaise } from '../utils/money'

export default function StudentDetail() {
  const { id } = useParams()

  // The key starts a fresh page for each student, so no message or typed amount moves to another student.
  return <Details key={id} id={id} />
}

function Details({ id }) {
  const { isAdmin } = useAuth()
  const student = useApi(`/api/students/${id}`)
  const payments = useApi(`/api/students/${id}/payments`)
  const [message, setMessage] = useState(null)

  if (student.loading) return <Loading />
  if (student.error) return <ErrorMessage error={student.error} onRetry={student.reload} />

  const details = student.data.data

  function handleSaved(text) {
    setMessage(text)
    student.reload()
    payments.reload()
  }

  return (
    <>
      <title>{`${details.name} | Fee Tracker`}</title>
      <Link to="/students">All students</Link>
      <div className="page-head">
        <div>
          <h1>{details.name}</h1>
          <p className="muted">
            {details.email}, {details.phone}
          </p>
        </div>
        <Link className="button" to={`/students/${id}/edit`}>
          Edit
        </Link>
      </div>

      <dl className="totals">
        <div className="card">
          <dt>Total fee</dt>
          <dd>{formatPaise(details.total_fee_paise)}</dd>
        </div>
        <div className="card">
          <dt>Paid</dt>
          <dd>{formatPaise(details.paid_paise)}</dd>
        </div>
        <div className="card">
          <dt>Pending</dt>
          <dd>{formatPaise(details.pending_paise)}</dd>
        </div>
      </dl>

      {message && (
        <div className="alert alert-success" role="status">
          {message}
        </div>
      )}

      {details.pending_paise > 0 ? (
        <PaymentForm student={details} onSaved={handleSaved} />
      ) : (
        <p className="card">The fee is fully paid.</p>
      )}

      <h2>Payments</h2>
      {payments.loading && <Loading />}
      {payments.error && <ErrorMessage error={payments.error} onRetry={payments.reload} />}
      {payments.data && <PaymentTable payments={payments.data.data} onCancelled={handleSaved} />}

      {details.pending_paise > 0 && <ReminderDraft studentId={id} pendingPaise={details.pending_paise} />}

      {isAdmin && payments.data && <DeleteStudent student={details} hasPayments={payments.data.data.length > 0} />}
    </>
  )
}

function DeleteStudent({ student, hasPayments }) {
  const navigate = useNavigate()
  const [confirming, setConfirming] = useState(false)
  const [deleting, setDeleting] = useState(false)
  const [error, setError] = useState(null)

  if (hasPayments) {
    return <p className="muted danger-zone">This student has payments, so the record cannot be deleted.</p>
  }

  async function handleDelete() {
    setError(null)
    setDeleting(true)
    try {
      await api(`/api/students/${student.id}`, { method: 'DELETE' })
      navigate('/students', { replace: true })
    } catch (failure) {
      setError(failure)
      setDeleting(false)
    }
  }

  return (
    <div className="danger-zone">
      {error && <ErrorMessage error={error} />}
      {confirming ? (
        <div className="actions">
          <span>Delete {student.name}? This cannot be undone.</span>
          <button type="button" className="button button-danger" disabled={deleting} onClick={handleDelete}>
            {deleting ? 'Deleting…' : 'Yes, delete'}
          </button>
          <button type="button" className="button" autoFocus disabled={deleting} onClick={() => setConfirming(false)}>
            Keep student
          </button>
        </div>
      ) : (
        <button type="button" className="button button-danger" onClick={() => setConfirming(true)}>
          Delete student
        </button>
      )}
    </div>
  )
}
