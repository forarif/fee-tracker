import { useState } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import Field from '../components/Field'
import { ErrorMessage } from '../components/Status'
import { useAuth } from '../context/AuthContext'

export default function Login() {
  const { user, login } = useAuth()
  const location = useLocation()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  // After login, go back to the page the user first asked for.
  if (user) return <Navigate to={location.state?.from ?? '/'} replace />

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)
    setSaving(true)
    try {
      await login({ email, password })
    } catch (failure) {
      setError(failure)
      setSaving(false)
    }
  }

  return (
    <main className="login">
      <title>Log in | Fee Tracker</title>
      <form className="card" onSubmit={handleSubmit} noValidate>
        <h1>Fee Tracker</h1>
        <p className="muted">Log in to manage students and fees.</p>
        {error && error.status !== 422 && <ErrorMessage error={error} />}
        <Field
          label="Email"
          name="email"
          errors={error?.errors}
          type="email"
          autoComplete="username"
          autoFocus
          value={email}
          onChange={(event) => setEmail(event.target.value)}
        />
        <Field
          label="Password"
          name="password"
          errors={error?.errors}
          type="password"
          autoComplete="current-password"
          value={password}
          onChange={(event) => setPassword(event.target.value)}
        />
        <button type="submit" className="button button-primary" disabled={saving}>
          {saving ? 'Logging in…' : 'Log in'}
        </button>
      </form>
    </main>
  )
}
