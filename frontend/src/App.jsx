import { BrowserRouter, Link, Navigate, Route, Routes, useLocation } from 'react-router-dom'
import Layout from './components/Layout'
import { Empty, ErrorMessage, Loading } from './components/Status'
import { useAuth } from './context/AuthContext'
import AuthProvider from './context/AuthProvider'
import Dashboard from './pages/Dashboard'
import Login from './pages/Login'
import StudentDetail from './pages/StudentDetail'
import StudentForm from './pages/StudentForm'
import Students from './pages/Students'

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </BrowserRouter>
  )
}

/** Exported without the router, so tests can start at any address. */
export function AppRoutes() {
  const { status, retry } = useAuth()

  if (status === 'loading') return <Loading />
  if (status === 'error') {
    return (
      <main>
        <ErrorMessage error={{ message: 'Cannot reach the server.' }} onRetry={retry} />
      </main>
    )
  }

  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route element={<RequireLogin />}>
        <Route index element={<Dashboard />} />
        <Route path="students" element={<Students />} />
        <Route path="students/new" element={<StudentForm key="new" />} />
        <Route path="students/:id" element={<StudentDetail />} />
        <Route path="students/:id/edit" element={<StudentForm key="edit" />} />
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}

/** This only hides the screens. The API checks login and role again on every request. */
function RequireLogin() {
  const { user, status } = useAuth()
  const location = useLocation()

  if (!user) {
    // Come back to this page after login, but not after "Log out": the next person may be someone else.
    const from = status === 'logged-out' ? '/' : location.pathname + location.search
    return <Navigate to="/login" replace state={{ from }} />
  }

  return <Layout />
}

function NotFound() {
  return (
    <Empty>
      <p>This page does not exist.</p>
      <Link to="/">Go to the dashboard</Link>
    </Empty>
  )
}
