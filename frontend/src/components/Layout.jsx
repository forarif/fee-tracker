import { useState } from 'react'
import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { ErrorMessage } from './Status'

export default function Layout() {
  const { user, logout } = useAuth()
  const [error, setError] = useState(null)

  async function handleLogout() {
    setError(null)
    try {
      await logout()
    } catch (failure) {
      setError(failure)
    }
  }

  return (
    <>
      <header className="topbar">
        <div className="topbar-inner">
          <span className="brand">Fee Tracker</span>
          <nav aria-label="Main">
            <NavLink to="/" end>
              Dashboard
            </NavLink>
            <NavLink to="/students">Students</NavLink>
          </nav>
          <div className="topbar-user">
            <span>
              {user.name} <span className="badge">{user.role}</span>
            </span>
            <button type="button" className="button button-small" onClick={handleLogout}>
              Log out
            </button>
          </div>
        </div>
      </header>
      <main>
        {error && <ErrorMessage error={error} />}
        <Outlet />
      </main>
    </>
  )
}
