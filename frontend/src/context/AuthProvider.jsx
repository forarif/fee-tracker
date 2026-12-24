import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, setUnauthorizedHandler } from '../api/client'
import { AuthContext } from './AuthContext'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [status, setStatus] = useState('loading')

  // The session cookie is hidden from JavaScript, so ask the API who is logged in.
  const checkSession = useCallback(
    () =>
      api('/api/me').then(
        ({ data }) => {
          setUser(data)
          setStatus('ready')
        },
        (error) => {
          setUser(null)
          setStatus(error.status === 401 ? 'ready' : 'error')
        },
      ),
    [],
  )

  useEffect(() => {
    setUnauthorizedHandler(() => setUser(null))
    checkSession()
  }, [checkSession])

  const value = useMemo(
    () => ({
      user,
      status,
      isAdmin: user?.role === 'admin',
      retry() {
        setStatus('loading')
        checkSession()
      },
      async login(credentials) {
        setUser((await api('/api/login', { method: 'POST', body: credentials })).data)
        setStatus('ready')
      },
      async logout() {
        await api('/api/logout', { method: 'POST' })
        setUser(null)
        setStatus('logged-out')
      },
    }),
    [user, status, checkSession],
  )

  return <AuthContext value={value}>{children}</AuthContext>
}
