import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test } from 'vitest'
import { mockApi, renderApp, STAFF } from '../test/helpers'

async function fillAndSubmit(password) {
  await userEvent.type(await screen.findByLabelText('Email'), 'staff@example.com')
  await userEvent.type(screen.getByLabelText('Password'), password)
  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))
}

test('after login the user returns to the page they asked for', async () => {
  const api = mockApi({
    'GET /api/me': [401, { message: 'Unauthenticated.' }],
    'POST /api/login': [200, { data: STAFF }],
    'GET /api/students?search=asha&page=1': [200, { data: [], meta: { current_page: 1, last_page: 1 } }],
  })
  renderApp('/students?search=asha')

  await fillAndSubmit('password')

  expect(await screen.findByRole('heading', { name: 'Students' })).toBeInTheDocument()
  expect(screen.getByText('Demo Staff')).toBeInTheDocument()
  expect(api.sent('POST /api/login')).toEqual([{ email: 'staff@example.com', password: 'password' }])
})

test('a wrong password shows the error at the field and keeps the form usable', async () => {
  mockApi({
    'GET /api/me': [401, {}],
    'POST /api/login': [422, { message: 'Wrong.', errors: { email: ['These credentials do not match our records.'] } }],
  })
  renderApp('/login')

  await fillAndSubmit('wrong')

  expect(await screen.findByText('These credentials do not match our records.')).toBeInTheDocument()
  expect(screen.getByLabelText('Email')).toBeInvalid()
  expect(screen.getByRole('button', { name: 'Log in' })).toBeEnabled()
})

test('too many attempts show the message of the API', async () => {
  mockApi({
    'GET /api/me': [401, {}],
    'POST /api/login': [429, { message: 'Too many attempts. Please wait a minute and try again.' }],
  })
  renderApp('/login')

  await fillAndSubmit('wrong')

  expect(await screen.findByRole('alert')).toHaveTextContent('Too many attempts. Please wait a minute')
})

test('after "Log out" the next person starts at the dashboard, not at the last page', async () => {
  mockApi({
    'GET /api/me': [200, { data: STAFF }],
    'GET /api/students?search=&page=1': [200, { data: [], meta: { current_page: 1, last_page: 1 } }],
    'POST /api/logout': [204],
    'POST /api/login': [200, { data: STAFF }],
    'GET /api/dashboard': [200, { data: { total_students: 0 } }],
  })
  renderApp('/students')

  await userEvent.click(await screen.findByRole('button', { name: 'Log out' }))
  await fillAndSubmit('password')

  expect(await screen.findByRole('heading', { name: 'Dashboard' })).toBeInTheDocument()
})
