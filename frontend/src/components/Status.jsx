export function Loading({ text = 'Loading…' }) {
  return (
    <p className="status" role="status">
      {text}
    </p>
  )
}

export function ErrorMessage({ error, onRetry }) {
  return (
    <div className="alert alert-error" role="alert">
      <span>{error.message}</span>
      {onRetry && (
        <button type="button" className="button button-small" onClick={onRetry}>
          Try again
        </button>
      )}
    </div>
  )
}

export function Empty({ children }) {
  return <div className="status">{children}</div>
}
