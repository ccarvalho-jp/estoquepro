import { useState, type FormEvent } from 'react'
import { Navigate, useNavigate } from 'react-router-dom'
import { ApiError } from '../api/client'
import { useAuth } from '../app/auth-context'

export function LoginPage() {
  const { login, isAuthenticated, loading } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')

  if (loading) return <main className="placeholder" role="status" aria-busy="true">Carregando acesso...</main>
  if (isAuthenticated) return <Navigate to="/" replace />

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSubmitting(true)
    setError('')
    try {
      await login(email, password)
      navigate('/', { replace: true })
    } catch (cause) {
      if (cause instanceof ApiError && (cause.status === 422 || cause.status === 401)) {
        setError('E-mail ou senha inválidos.')
      } else if (cause instanceof TypeError || (cause instanceof ApiError && cause.status >= 500)) {
        setError('Não foi possível conectar ao servidor. Tente novamente.')
      } else {
        setError(cause instanceof Error ? cause.message : 'Não foi possível entrar. Tente novamente.')
      }
    } finally {
      setSubmitting(false)
    }
  }

  return <main className="login-card">
    <h1>Entrar no EstoquePro</h1>
    <p className="muted">Acesse o estoque da sua equipe</p>
    <form className="login-form" onSubmit={handleSubmit}>
      <label htmlFor="email">E-mail</label>
      <input id="email" type="email" autoComplete="username" required value={email} onChange={(event) => setEmail(event.target.value)} />
      <label htmlFor="password">Senha</label>
      <input id="password" type="password" autoComplete="current-password" required value={password} onChange={(event) => setPassword(event.target.value)} />
      {error && <p className="login-error" role="alert">{error}</p>}
      <button type="submit" disabled={submitting}>{submitting ? 'Entrando...' : 'Entrar'}</button>
    </form>
  </main>
}
