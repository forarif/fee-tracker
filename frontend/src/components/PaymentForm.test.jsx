import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test, vi } from 'vitest'
import { mockApi } from '../test/helpers'
import PaymentForm from './PaymentForm'

const student = { id: 7, email: 'ravi@example.com' }
const URL = 'POST /api/students/7/payments'

function setup(answer) {
  const api = mockApi({ [URL]: answer })
  const onSaved = vi.fn()
  render(<PaymentForm student={student} onSaved={onSaved} />)

  const pay = async (amount) => {
    await userEvent.clear(screen.getByLabelText('Amount (₹)'))
    await userEvent.type(screen.getByLabelText('Amount (₹)'), amount)
    await userEvent.click(screen.getByRole('button', { name: 'Save payment' }))
  }

  return { api, onSaved, pay }
}

test('rupees are sent as whole paise', async () => {
  const { api, onSaved, pay } = setup([201, { data: {} }])

  await pay('1,500.50')

  expect(api.sent(URL)).toEqual([expect.objectContaining({ amount_paise: 150050, method: 'cash' })])
  expect(onSaved).toHaveBeenCalledWith('Payment of ₹1,500.50 saved. The receipt will be emailed to ravi@example.com.')
  expect(screen.getByLabelText('Amount (₹)')).toHaveValue('')
})

test.each(['', '0', '-5', '10.555', 'abc'])('the amount "%s" is stopped before the API', async (amount) => {
  const { api, pay } = setup([201, {}])

  await (amount ? pay(amount) : userEvent.click(screen.getByRole('button', { name: 'Save payment' })))

  expect(await screen.findByRole('alert')).toHaveTextContent('Enter an amount in rupees')
  expect(api.requests).toHaveLength(0)
})

test('an API error is shown at the amount', async () => {
  const message = 'The payment cannot be more than the pending balance.'
  const { onSaved, pay } = setup([422, { message, errors: { amount_paise: [message] } }])

  await pay('99999')

  expect(await screen.findByText(message)).toBeInTheDocument()
  expect(screen.getByLabelText('Amount (₹)')).toHaveAccessibleDescription(message)
  expect(onSaved).not.toHaveBeenCalled()
})

test('a second try sends the same ID, and the next payment gets a new one', async () => {
  let isDown = true
  const { api, pay } = setup(() => (isDown ? [500, {}] : [201, { data: {} }]))

  await pay('100')
  isDown = false
  await pay('100')
  await pay('100')

  const [first, retry, next] = api.sent(URL).map((body) => body.request_id)
  expect(first).toMatch(/^[0-9a-f-]{36}$/)
  expect(retry).toBe(first)
  expect(next).not.toBe(first)
})
