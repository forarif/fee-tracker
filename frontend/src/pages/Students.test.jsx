import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test } from 'vitest'
import { mockApi, renderApp, STAFF } from '../test/helpers'

const ravi = {
  id: 1, name: 'Ravi Kumar', email: 'ravi@example.com', phone: '0000012345',
  total_fee_paise: 12345650, paid_paise: 345600, pending_paise: 12000050,
}
const asha = { ...ravi, id: 2, name: 'Asha Rao', paid_paise: 12345650, pending_paise: 0 }
const page = (data, current = 1, last = 1) => [200, { data, meta: { current_page: current, last_page: last } }]

test('the list shows balances in rupees and marks a paid fee', async () => {
  mockApi({ 'GET /api/me': [200, { data: STAFF }], 'GET /api/students?search=&page=1': page([ravi, asha]) })
  renderApp('/students')

  const first = (await screen.findByRole('link', { name: 'Ravi Kumar' })).closest('tr')
  expect(within(first).getByText('₹1,23,456.50')).toBeInTheDocument()
  expect(within(first).getByText('₹1,20,000.50')).toBeInTheDocument()
  expect(within(screen.getByText('Asha Rao').closest('tr')).getByText('Fully paid')).toBeInTheDocument()
})

test('search waits until typing stops, then asks once and can find nothing', async () => {
  const api = mockApi({
    'GET /api/me': [200, { data: STAFF }],
    'GET /api/students?search=&page=1': page([ravi]),
    'GET /api/students?search=zzz&page=1': page([]),
  })
  renderApp('/students')
  await screen.findByText('Ravi Kumar')

  await userEvent.type(screen.getByLabelText('Search students'), 'zzz')

  expect(await screen.findByText('No students match “zzz”.')).toBeInTheDocument()
  expect(api.requests.filter((request) => request.key.includes('search=z'))).toHaveLength(1)
})

test('the next page is loaded from the API', async () => {
  mockApi({
    'GET /api/me': [200, { data: STAFF }],
    'GET /api/students?search=&page=1': page([ravi], 1, 2),
    'GET /api/students?search=&page=2': page([asha], 2, 2),
  })
  renderApp('/students')

  await userEvent.click(await screen.findByRole('button', { name: 'Next' }))

  expect(await screen.findByText('Asha Rao')).toBeInTheDocument()
  expect(screen.getByRole('button', { name: 'Next' })).toBeDisabled()
})

test('an error can be tried again', async () => {
  let isDown = true
  mockApi({
    'GET /api/me': [200, { data: STAFF }],
    'GET /api/students?search=&page=1': () => (isDown ? [500, {}] : page([ravi])),
  })
  renderApp('/students')

  expect(await screen.findByRole('alert')).toHaveTextContent('Something went wrong')
  isDown = false
  await userEvent.click(screen.getByRole('button', { name: 'Try again' }))

  expect(await screen.findByText('Ravi Kumar')).toBeInTheDocument()
})
