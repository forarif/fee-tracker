import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test } from 'vitest'
import { mockApi } from '../test/helpers'
import ReminderDraft from './ReminderDraft'

const GET = 'GET /api/students/7/reminder-draft'
const ASK = 'POST /api/students/7/reminder-drafts'
const APPROVE = 'POST /api/reminder-drafts/3/approve'

const ready = {
  id: 3, status: 'ready', language: 'hi', amount_paise: 50000, body: 'Ravi ₹500.00', error: null,
  is_sample: false, input_tokens: 400, output_tokens: 150, cost_micro_usd: 4600,
}

test('staff asks for a draft, waits, edits it and approves it', async () => {
  let draft = null
  let polls = 0
  const api = mockApi({
    [GET]: () => {
      // The worker finishes while the page is waiting.
      if (draft?.status === 'queued' && ++polls > 1) draft = ready
      return [200, { data: draft }]
    },
    [ASK]: () => {
      draft = { ...ready, status: 'queued', body: null }
      return [202, { data: draft }]
    },
    [APPROVE]: ({ body }) => {
      draft = { ...ready, status: 'approved', body }
      return [200, { data: draft }]
    },
  })
  render(<ReminderDraft studentId="7" pendingPaise={50000} />)

  await userEvent.selectOptions(await screen.findByLabelText('Language'), 'Hindi')
  await userEvent.click(screen.getByRole('button', { name: 'Write a draft' }))
  expect(await screen.findByText('Writing the draft…')).toBeInTheDocument()

  const message = await screen.findByLabelText('Message', {}, { timeout: 4000 })
  expect(message).toHaveValue('Ravi ₹500.00')
  expect(screen.getByText('First draft by AI.')).toBeInTheDocument()
  expect(screen.getByText(/550 tokens, \$0\.0046/)).toBeInTheDocument()

  await userEvent.type(message, ' please')
  await userEvent.click(screen.getByRole('button', { name: 'Approve this message' }))

  expect(await screen.findByText(/Nothing was sent/)).toBeInTheDocument()
  expect(screen.getByLabelText('Language')).toHaveValue('hi')
  expect(screen.getByText('Ravi ₹500.00 please')).toBeInTheDocument()
  expect(api.sent(ASK)).toEqual([{ language: 'hi' }])
  expect(api.sent(APPROVE)).toEqual([{ body: 'Ravi ₹500.00 please' }])
})

test('a sample is clearly marked and does not claim to be AI', async () => {
  mockApi({ [GET]: [200, { data: { ...ready, is_sample: true } }] })
  render(<ReminderDraft studentId="7" pendingPaise={50000} />)

  expect(await screen.findByText('Sample text, not written by AI.')).toBeInTheDocument()
  expect(screen.queryByText('First draft by AI.')).not.toBeInTheDocument()
})

test('a failed draft shows the reason and can be asked for again', async () => {
  mockApi({ [GET]: [200, { data: { ...ready, status: 'failed', body: null, error: 'The AI service did not answer.' } }] })
  render(<ReminderDraft studentId="7" pendingPaise={50000} />)

  expect(await screen.findByRole('alert')).toHaveTextContent('The AI service did not answer.')
  expect(screen.getByRole('button', { name: 'Write a new draft' })).toBeEnabled()
})

test('the daily limit message comes from the API', async () => {
  const message = 'You have used all 20 reminder drafts for today. Please try again tomorrow.'
  mockApi({ [GET]: [200, { data: null }], [ASK]: [429, { message }] })
  render(<ReminderDraft studentId="7" pendingPaise={50000} />)

  await userEvent.click(await screen.findByRole('button', { name: 'Write a draft' }))

  expect(await screen.findByRole('alert')).toHaveTextContent(message)
})

test.each(['ready', 'approved'])('a %s draft with an old amount cannot be used', async (status) => {
  mockApi({ [GET]: [200, { data: { ...ready, status } }] })
  render(<ReminderDraft studentId="7" pendingPaise={20000} />)

  expect(await screen.findByText(/The balance has changed/)).toBeInTheDocument()
  expect(screen.queryByText(/₹500/)).not.toBeInTheDocument()
  expect(screen.queryByRole('button', { name: /Approve|Copy/ })).not.toBeInTheDocument()
  expect(screen.getByRole('button', { name: 'Write a new draft' })).toBeEnabled()
})
