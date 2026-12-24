import { formatMonth } from '../utils/date'
import { formatPaise, formatShortRupees } from '../utils/money'

/** Columns for the money collected in each of the last 12 months. */
export default function MonthlyChart({ months }) {
  const top = Math.max(...months.map((month) => month.amount_paise))
  const step = niceStep(top)
  const max = step * Math.max(Math.ceil(top / step), 1)
  const ticks = []
  for (let value = 0; value <= max; value += step) ticks.push(value)

  return (
    <section className="card" aria-labelledby="chart-title">
      <h2 id="chart-title">Collected per month</h2>
      {top === 0 ? (
        <p className="muted">No payments in the last 12 months.</p>
      ) : (
        <>
          {/* Screen readers get the table below instead of the drawing. */}
          <div className="chart" aria-hidden="true">
            {ticks.map((value) => (
              <div key={value} className="chart-line" style={{ bottom: `${(value / max) * 100}%` }}>
                <span>{formatShortRupees(value)}</span>
              </div>
            ))}
            <div className="chart-columns">
              {months.map((month) => (
                <div key={month.month} className="chart-column">
                  <div className="chart-bar" style={{ height: `${(month.amount_paise / max) * 100}%` }} />
                  <span className="chart-month">{formatMonth(month.month, { month: 'short' })}</span>
                  <span className="chart-tip">
                    {formatMonth(month.month)}
                    <strong>{formatPaise(month.amount_paise)}</strong>
                  </span>
                </div>
              ))}
            </div>
          </div>
          <details>
            <summary>Show as a table</summary>
            <table className="table chart-table">
              <thead>
                <tr>
                  <th>Month</th>
                  <th className="number">Collected</th>
                </tr>
              </thead>
              <tbody>
                {months.map((month) => (
                  <tr key={month.month}>
                    <td data-label="Month">{formatMonth(month.month)}</td>
                    <td data-label="Collected" className="number">
                      {formatPaise(month.amount_paise)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </details>
        </>
      )}
    </section>
  )
}

/** A round step (1, 2 or 5 with zeros) that gives at most 5 lines. */
function niceStep(top) {
  const rough = Math.max(top, 100) / 5
  const power = 10 ** Math.floor(Math.log10(rough))
  return [1, 2, 5, 10].map((size) => size * power).find((size) => size >= rough)
}
