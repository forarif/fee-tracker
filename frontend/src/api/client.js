export class ApiError extends Error {
  constructor(status, message, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

let onUnauthorized = () => {}

/** AuthContext uses this to log the user out when the session has ended. */
export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

function csrfToken() {
  const cookie = document.cookie.split('; ').find((row) => row.startsWith('XSRF-TOKEN='))
  return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : null
}

function send(path, { method, body, signal }) {
  const headers = { Accept: 'application/json' }
  if (body) headers['Content-Type'] = 'application/json'
  if (method !== 'GET') headers['X-XSRF-TOKEN'] = csrfToken() ?? ''

  return fetch(path, { method, headers, signal, body: body && JSON.stringify(body) })
}

function messageFor(status, payload) {
  if (status === 429) return 'Too many attempts. Please wait a minute and try again.'
  if (status === 404) return 'This record was not found.'
  if (status >= 500) return 'Something went wrong. Please try again.'
  return payload?.message ?? 'The request failed. Please try again.'
}

/** One place for every API call: CSRF token, JSON and errors. */
export async function api(path, { method = 'GET', body, signal } = {}) {
  const request = { method, body, signal }
  let response

  try {
    if (method !== 'GET' && !csrfToken()) await fetch('/sanctum/csrf-cookie', { signal })
    response = await send(path, request)

    // 419 means the CSRF token is old. Laravel did nothing yet, so it is safe to try once more.
    if (response.status === 419) {
      await fetch('/sanctum/csrf-cookie', { signal })
      response = await send(path, request)
    }
  } catch (error) {
    if (error.name === 'AbortError') throw error
    throw new ApiError(0, 'Cannot reach the server. Check your connection and try again.')
  }

  const payload = response.status === 204 ? null : await response.json().catch(() => null)
  if (response.ok) return payload

  if (response.status === 401) onUnauthorized()
  throw new ApiError(response.status, messageFor(response.status, payload), payload?.errors)
}
