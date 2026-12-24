import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { ErrorMessage } from './Status'

export default function Layout() {
  const { user, logout } = useAuth()
  const [error, setError] = useState(null)
  const { pathname } = useLocation()
  const main = useRef(null)
  const lastPathname = useRef(pathname)

  // After a page change, move the focus to the new page, so keyboard and screen reader users do not start at the menu.
  useEffect(() => {
    if (lastPathname.current !== pathname) main.current.focus()
    lastPathname.current = pathname
  }, [pathname])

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
      <a className="skip-link" href="#main">
        Skip to content
      </a>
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
      <main id="main" ref={main} tabIndex={-1}>
        {error && <ErrorMessage error={error} />}
        <Outlet />
      </main>
    </>
  )
}
