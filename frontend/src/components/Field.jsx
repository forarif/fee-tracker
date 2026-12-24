/** A label, an input (or select) and its error message, linked for screen readers. */
export default function Field({ label, name, errors, as: Input = 'input', ...props }) {
  const error = errors?.[name]?.[0]

  return (
    <div className="field">
      <label htmlFor={name}>{label}</label>
      <Input
        id={name}
        name={name}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? `${name}-error` : undefined}
        {...props}
      />
      {error && (
        <p className="field-error" id={`${name}-error`} role="alert">
          {error}
        </p>
      )}
    </div>
  )
}
