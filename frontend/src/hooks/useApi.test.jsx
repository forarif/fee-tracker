import { renderHook, waitFor } from '@testing-library/react'
import { expect, test } from 'vitest'
import { mockApi } from '../test/helpers'
import { useApi } from './useApi'

test('the data of one student is never shown under the address of another', async () => {
  mockApi({ 'GET /api/students/1': [200, { data: 'Ravi' }], 'GET /api/students/2': [200, { data: 'Asha' }] })
  const { result, rerender } = renderHook(({ path }) => useApi(path), { initialProps: { path: '/api/students/1' } })
  await waitFor(() => expect(result.current.data).toEqual({ data: 'Ravi' }))

  rerender({ path: '/api/students/2' })

  expect(result.current).toMatchObject({ data: null, loading: true })
  await waitFor(() => expect(result.current.data).toEqual({ data: 'Asha' }))
})
