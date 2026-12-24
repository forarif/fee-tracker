import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import Pagination from '../components/Pagination'
import { Empty, ErrorMessage, Loading } from '../components/Status'
import { useApi } from '../hooks/useApi'
import { formatPaise } from '../utils/money'

const SEARCH_DELAY_MS = 300

export default function Students() {
  // Search and page live in the URL, so the back button and refresh keep them.
  const [params, setParams] = useSearchParams()
  const search = params.get('search') ?? ''
  const page = params.get('page') ?? '1'
  const [text, setText] = useState(search)
  const [lastSearch, setLastSearch] = useState(search)

  // When the URL changes by itself (menu link or back button), show its search in the box.
  if (search !== lastSearch) {
    setLastSearch(search)
    if (search !== text.trim()) setText(search)
  }

  const { data, error, loading, reload } = useApi(`/api/students?${new URLSearchParams({ search, page })}`, {
    keepPrevious: true,
  })

  // Wait until typing stops, so each letter does not send a request.
  useEffect(() => {
    const term = text.trim()
    if (term === search) return

    const timer = setTimeout(() => setParams(term ? { search: term } : {}, { replace: true }), SEARCH_DELAY_MS)
    return () => clearTimeout(timer)
  }, [text, search, setParams])

  function goToPage(next) {
    setParams({ ...(search && { search }), page: String(next) })
  }

  return (
    <>
      <title>Students | Fee Tracker</title>
      <div className="page-head">
        <h1>Students</h1>
        <Link className="button button-primary" to="/students/new">
          Add student
        </Link>
      </div>
      <input
        type="search"
        className="search"
        aria-label="Search students"
        placeholder="Search by name, email or phone"
        maxLength={100}
        value={text}
        onChange={(event) => setText(event.target.value)}
      />
      {loading && !data && <Loading />}
      {error && <ErrorMessage error={error} onRetry={reload} />}
      {data && (
        <div className={loading ? 'refreshing' : undefined} aria-busy={loading}>
          {data.data.length > 0 ? (
            <StudentTable students={data.data} />
          ) : (
            <Empty>{search ? `No students match “${search}”.` : 'There are no students here yet.'}</Empty>
          )}
          <Pagination meta={data.meta} onChange={goToPage} />
        </div>
      )}
    </>
  )
}

function StudentTable({ students }) {
  return (
    <table className="table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Phone</th>
          <th className="number">Total fee</th>
          <th className="number">Paid</th>
          <th className="number">Pending</th>
        </tr>
      </thead>
      <tbody>
        {students.map((student) => (
          <tr key={student.id}>
            <td data-label="Name">
              <span>
                <Link to={`/students/${student.id}`}>{student.name}</Link>
                <span className="muted small">{student.email}</span>
              </span>
            </td>
            <td data-label="Phone">{student.phone}</td>
            <td data-label="Total fee" className="number">
              {formatPaise(student.total_fee_paise)}
            </td>
            <td data-label="Paid" className="number">
              {formatPaise(student.paid_paise)}
            </td>
            <td data-label="Pending" className="number">
              {student.pending_paise === 0 ? (
                <span className="badge badge-paid">Fully paid</span>
              ) : (
                formatPaise(student.pending_paise)
              )}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
