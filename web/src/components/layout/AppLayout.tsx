import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../../app/auth-context'

const links = [
  ['/', 'Painel'], ['/products', 'Produtos'], ['/movements', 'Movimentações'],
  ['/reports', 'Relatórios'], ['/users', 'Usuários'],
]

export function AppLayout() {
  const { logout, user } = useAuth()
  const navigate = useNavigate()
  const visibleLinks = links.filter(([to]) => to !== '/users' || user?.role === 'admin')
  return <>
    <header className="topbar">
      <strong className="brand">EstoquePro</strong>
      <nav aria-label="Navegação principal">
        {visibleLinks.map(([to, label]) => <NavLink key={to} to={to} end={to === '/'} className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'}>{label}</NavLink>)}
      </nav>
      <div className="session-user" title={user?.email}>
        <span className="session-avatar" aria-hidden="true">{user?.name?.charAt(0).toUpperCase() ?? 'U'}</span>
        <span className="session-name">{user?.name}</span>
        <button className="logout" onClick={() => { void logout().finally(() => navigate('/login', { replace: true })) }}>Sair</button>
      </div>
    </header>
    <main className="content"><Outlet /></main>
  </>
}
