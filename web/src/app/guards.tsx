import type { ReactNode } from 'react'
import { Link, Navigate, Outlet } from 'react-router-dom'
import { useAuth } from './auth-context'

export function RequireAuth() {
  const { loading, isAuthenticated } = useAuth()
  if (loading) return <div className="placeholder">Carregando...</div>
  return isAuthenticated ? <Outlet /> : <Navigate to="/login" replace />
}

export function RequireRole({ role, children }: { role: string; children: ReactNode }) {
  const { isAuthenticated, user } = useAuth()
  if (!isAuthenticated) return <Navigate to="/login" replace />
  if (user?.role !== role) return <section className="permission-state" aria-labelledby="permission-heading"><h1 id="permission-heading">Acesso restrito</h1><p>Esta área está disponível apenas para administradores.</p><Link className="btn btn-secondary" to="/">Voltar ao painel</Link></section>
  return <>{children}</>
}
