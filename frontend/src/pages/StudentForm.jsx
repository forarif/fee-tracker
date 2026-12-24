import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import Field from '../components/Field'
import { ErrorMessage, Loading } from '../components/Status'
import { useApi } from '../hooks/useApi'
import { paiseToInput, parseRupees } from '../utils/money'

const NEW_STUDENT = { name: '', email: '', phone: '', fee: '' }

export default function StudentForm() {
  const { id } = useParams()
  const { data, error, loading, reload } = useApi(id ? `/api/students/${id}` : null)

  return (
    <>
      <title>{id ? 'Edit student | Fee Tracker' : 'Add student | Fee Tracker'}</title>
      <h1>{id ? 'Edit student' : 'Add student'}</h1>
      {loading && <Loading />}
      {error && <ErrorMessage error={error} onRetry={reload} />}
      {!id && <Form initial={NEW_STUDENT} />}
      {id && data && <Form id={id} initial={{ ...data.data, fee: paiseToInput(data.data.total_fee_paise) }} />}
    </>
  )
}

function Form({ id, initial }) {
  const navigate = useNavigate()
  const [values, setValues] = useState(initial)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  function field(name) {
    return {
      name,
      value: values[name],
      errors: error?.errors,
      onChange: (event) => setValues({ ...values, [name]: event.target.value }),
    }
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)

    const totalFeePaise = parseRupees(values.fee)
    if (!totalFeePaise) {
      setError({ status: 422, errors: { fee: ['Enter the fee in rupees, for example 25000 or 25000.50.'] } })
      return
    }

    setSaving(true)
    try {
      const { data: student } = await api(id ? `/api/students/${id}` : '/api/students', {
        method: id ? 'PUT' : 'POST',
        body: { name: values.name, email: values.email, phone: values.phone, total_fee_paise: totalFeePaise },
      })
      navigate(`/students/${student.id}`, { replace: true })
    } catch (failure) {
      // The form shows the fee in rupees, so put the API's paise error on that field.
      failure.errors = { ...failure.errors, fee: failure.errors?.total_fee_paise }
      setError(failure)
      setSaving(false)
    }
  }

  return (
    <form className="card form" onSubmit={handleSubmit} noValidate>
      {error && error.status !== 422 && <ErrorMessage error={error} />}
      <Field label="Name" autoComplete="off" {...field('name')} />
      <Field label="Email (receipts are sent here)" type="email" autoComplete="off" {...field('email')} />
      <Field label="Phone" type="tel" autoComplete="off" {...field('phone')} />
      <Field label="Total fee (₹)" inputMode="decimal" autoComplete="off" {...field('fee')} />
      <div className="actions">
        <button type="submit" className="button button-primary" disabled={saving}>
          {saving ? 'Saving…' : 'Save student'}
        </button>
        <Link className="button" to={id ? `/students/${id}` : '/students'}>
          Cancel
        </Link>
      </div>
    </form>
  )
}
