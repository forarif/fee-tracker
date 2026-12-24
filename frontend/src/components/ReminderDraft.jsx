import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { useApi } from '../hooks/useApi'
import Field from './Field'
import { ErrorMessage, Loading } from './Status'

const POLL_MS = 1500
const SLOW_AFTER_MS = 60000

/** Asks the API for a reminder text, waits for the queue worker, and lets staff edit and approve it. Nothing is sent. */
export default function ReminderDraft({ studentId, pendingPaise }) {
  const { data, error, reload } = useApi(`/api/students/${studentId}/reminder-draft`)
  const draft = data?.data
  const waiting = draft?.status === 'queued'
  const outdated = ['ready', 'approved'].includes(draft?.status) && draft.amount_paise !== pendingPaise

  useEffect(() => {
    if (!waiting) return
    const timer = setInterval(reload, POLL_MS)
    return () => clearInterval(timer)
  }, [waiting, reload])

  return (
    <section className="card" aria-labelledby="reminder-title">
      <h2 id="reminder-title">Fee reminder</h2>
      <p className="muted">
        Write a draft, then read it and change what you like. The app never sends it. Only the first name goes to the AI.
      </p>
      {error && <ErrorMessage error={error} onRetry={reload} />}
      {!error && !data && <Loading />}
      {data && (
        <>
          {waiting && <Waiting key={draft.id} />}
          {draft?.status === 'failed' && <ErrorMessage error={{ message: draft.error }} />}
          {outdated && (
            <p className="notice">The balance has changed, so the last draft shows an old amount. Please write a new one.</p>
          )}
          {draft?.status === 'ready' && !outdated && <ReviewForm key={draft.id} draft={draft} onApproved={reload} />}
          {draft?.status === 'approved' && !outdated && <Approved key={draft.id} draft={draft} />}
          {!waiting && <RequestForm studentId={studentId} lastLanguage={draft?.language} onRequested={reload} />}
        </>
      )}
    </section>
  )
}

function RequestForm({ studentId, lastLanguage, onRequested }) {
  const isFirst = !lastLanguage
  const [language, setLanguage] = useState(lastLanguage ?? 'en')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)
    setSaving(true)
    try {
      await api(`/api/students/${studentId}/reminder-drafts`, { method: 'POST', body: { language } })
      onRequested()
    } catch (failure) {
      setError(failure)
    } finally {
      setSaving(false)
    }
  }

  return (
    <form className="reminder-request" onSubmit={handleSubmit}>
      {error && <ErrorMessage error={error} />}
      <div className="actions actions-end">
        <Field
          label="Language"
          name="language"
          as="select"
          value={language}
          onChange={(event) => setLanguage(event.target.value)}
        >
          <option value="en">English</option>
          <option value="hi">Hindi</option>
        </Field>
        <button type="submit" className={isFirst ? 'button button-primary' : 'button'} disabled={saving}>
          {isFirst ? 'Write a draft' : 'Write a new draft'}
        </button>
      </div>
    </form>
  )
}

function Waiting() {
  const [slow, setSlow] = useState(false)

  useEffect(() => {
    const timer = setTimeout(() => setSlow(true), SLOW_AFTER_MS)
    return () => clearTimeout(timer)
  }, [])

  return (
    <Loading
      text={slow ? 'This takes longer than usual. Please check that the queue worker is running.' : 'Writing the draft…'}
    />
  )
}

function ReviewForm({ draft, onApproved }) {
  const [body, setBody] = useState(draft.body)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)

  async function handleSubmit(event) {
    event.preventDefault()
    setError(null)
    setSaving(true)
    try {
      await api(`/api/reminder-drafts/${draft.id}/approve`, { method: 'POST', body: { body } })
      onApproved()
    } catch (failure) {
      setError(failure)
      setSaving(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <Source draft={draft} />
      {error && error.status !== 422 && <ErrorMessage error={error} />}
      <Field
        label="Message"
        name="body"
        errors={error?.errors}
        as="textarea"
        rows={9}
        maxLength={2000}
        lang={draft.language}
        value={body}
        onChange={(event) => setBody(event.target.value)}
      />
      <button type="submit" className="button button-primary" disabled={saving}>
        {saving ? 'Saving…' : 'Approve this message'}
      </button>
    </form>
  )
}

function Approved({ draft }) {
  const [copied, setCopied] = useState(null)

  async function copy() {
    try {
      await navigator.clipboard.writeText(draft.body)
      setCopied('Copied.')
    } catch {
      setCopied('The browser did not allow copying. Please select the text and copy it.')
    }
  }

  return (
    <div>
      <Source draft={draft} />
      <p>Approved. Nothing was sent. Copy the text and send it yourself.</p>
      <p className="reminder-text" lang={draft.language}>
        {draft.body}
      </p>
      <div className="actions">
        <button type="button" className="button button-primary" onClick={copy}>
          Copy text
        </button>
        <span role="status">{copied}</span>
      </div>
    </div>
  )
}

/** Says clearly where the text came from. */
function Source({ draft }) {
  if (draft.is_sample) {
    return (
      <p className="notice">
        <strong>Sample text, not written by AI.</strong> No API key is set, so this is a fixed example.
      </p>
    )
  }

  const tokens = draft.input_tokens + draft.output_tokens
  const cost = draft.cost_micro_usd === null ? 'cost not known' : `$${(draft.cost_micro_usd / 1e6).toFixed(4)}`

  return (
    <p className="notice">
      <strong>First draft by AI.</strong> Please read it before you use it. {tokens.toLocaleString('en-IN')} tokens, {cost}.
    </p>
  )
}
