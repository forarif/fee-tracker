import { render } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { vi } from 'vitest'
import { AppRoutes } from '../App'
import AuthProvider from '../context/AuthProvider'

export const STAFF = { id: 2, name: 'Demo Staff', email: 'staff@example.com', role: 'staff' }

/**
 * Replace the network with prepared answers, for example { 'GET /api/me': [401, {}] }.
 * An answer can be a function of the request body. A request without an answer fails the test.
 */
export function mockApi(answers) {
  const requests = []

  document.cookie = 'XSRF-TOKEN=test'
  vi.stubGlobal(
    'fetch',
    vi.fn(async (path, { method = 'GET', body } = {}) => {
      const key = `${method} ${path}`
      const json = body && JSON.parse(body)
      requests.push({ key, body: json })

      if (!(key in answers)) throw new Error(`No answer prepared for ${key}`)
      const answer = answers[key]
      const [status, data] = typeof answer === 'function' ? answer(json) : answer
      return new Response(status === 204 ? null : JSON.stringify(data), { status })
    }),
  )

  return { requests, sent: (key) => requests.filter((request) => request.key === key).map((request) => request.body) }
}

/** The whole app at one address, so the tests use the same routes and login check as a user. */
export function renderApp(path) {
  return render(
    <MemoryRouter initialEntries={[path]}>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </MemoryRouter>,
  )
}
