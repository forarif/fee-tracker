import { Link } from 'react-router-dom'
import DownloadPendingFees from '../components/DownloadPendingFees'
import MonthlyChart from '../components/MonthlyChart'
import { Empty, ErrorMessage, Loading } from '../components/Status'
import { useApi } from '../hooks/useApi'
import { formatPaise } from '../utils/money'

export default function Dashboard() {
  const { data, error, loading, reload } = useApi('/api/dashboard')

  return (
    <>
      <title>Dashboard | Fee Tracker</title>
      <div className="page-head">
        <h1>Dashboard</h1>
        <DownloadPendingFees />
      </div>
      {loading && <Loading />}
      {error && <ErrorMessage error={error} onRetry={reload} />}
      {data && <Totals totals={data.data} />}
    </>
  )
}

function Totals({ totals }) {
  if (totals.total_students === 0) {
    return (
      <Empty>
        <p>There are no students yet.</p>
        <Link className="button button-primary" to="/students/new">
          Add the first student
        </Link>
      </Empty>
    )
  }

  return (
    <>
      <dl className="totals">
        <div className="card">
          <dt>Total students</dt>
          <dd>{totals.total_students.toLocaleString('en-IN')}</dd>
        </div>
        <div className="card">
          <dt>Collected this month</dt>
          <dd>{formatPaise(totals.collected_this_month_paise)}</dd>
        </div>
        <div className="card">
          <dt>Total pending</dt>
          <dd>{formatPaise(totals.total_pending_paise)}</dd>
        </div>
      </dl>
      <MonthlyChart months={totals.monthly_collection} />
    </>
  )
}
