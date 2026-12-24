import { useCallback, useEffect, useState } from 'react'
import { api } from '../api/client'

const EMPTY = { path: null, data: null, error: null }

/**
 * Load data from the API. Pass null to load nothing.
 *
 * With keepPrevious, the old data stays while a new path loads, so a list does not flicker during a search.
 * It is off by default, so a page never shows one student's data under another student's address.
 */
export function useApi(path, { keepPrevious = false } = {}) {
  const [result, setResult] = useState(EMPTY)
  const [version, setVersion] = useState(0)

  useEffect(() => {
    if (!path) return

    // Cancel the old request, so a slow answer cannot replace a newer one.
    const controller = new AbortController()

    api(path, { signal: controller.signal })
      .then((data) => {
        if (!controller.signal.aborted) setResult({ path, data, error: null })
      })
      .catch((error) => {
        if (!controller.signal.aborted) setResult({ path, data: null, error })
      })

    return () => controller.abort()
  }, [path, version])

  const reload = useCallback(() => {
    setResult((current) => (current.error ? EMPTY : current))
    setVersion((current) => current + 1)
  }, [])

  const loading = Boolean(path) && result.path !== path

  const data = loading && !keepPrevious ? null : result.data

  return { data, error: loading ? null : result.error, loading, reload }
}
