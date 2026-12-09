import type { ReactNode } from 'react'
import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from './auth-context'

export function RequireAuth() {
  const { loading, isAuthenticated } = useAuth()
  if (loading) return <div className="placeholder">Carregando...</div>
  return isAuthenticated ? <Outlet /> : <Navigate to="/login" replace />
}

export function RequireRole({ role, children }: { role: string; children: ReactNode }) {
  const { isAuthenticated, user } = useAuth()
  if (!isAuthenticated) return <Navigate to="/login" replace />
  if (user?.role !== role) return <Navigate to="/" replace />
  return <>{children}</>
}
