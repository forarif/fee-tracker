export default function Pagination({ meta, onChange }) {
  if (meta.last_page <= 1 && meta.current_page === 1) return null

  return (
    <nav className="pagination" aria-label="Pages">
      <button
        type="button"
        className="button"
        disabled={meta.current_page <= 1}
        onClick={() => onChange(Math.min(meta.current_page - 1, meta.last_page))}
      >
        Previous
      </button>
      <span>
        Page {meta.current_page} of {meta.last_page}
      </span>
      <button
        type="button"
        className="button"
        disabled={meta.current_page >= meta.last_page}
        onClick={() => onChange(meta.current_page + 1)}
      >
        Next
      </button>
    </nav>
  )
}
