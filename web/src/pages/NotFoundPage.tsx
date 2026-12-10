import { Link } from 'react-router-dom'
import { useAuth } from '../app/auth-context'

export function NotFoundPage() {
  const { isAuthenticated } = useAuth()
  const destination = isAuthenticated ? '/' : '/login'
  const label = isAuthenticated ? 'Voltar ao painel' : 'Ir para entrar'

  return <main className="not-found">
    <p className="not-found-code">404</p>
    <h1>Este endereço não existe</h1>
    <p className="muted">Confira o endereço ou volte para uma área disponível.</p>
    <Link className="btn" to={destination}>{label}</Link>
  </main>
}
