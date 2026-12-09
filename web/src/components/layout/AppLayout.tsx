import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../../app/AuthProvider'

const links = [
  ['/', 'Painel'], ['/products', 'Produtos'], ['/movements', 'Movimentações'],
  ['/reports', 'Relatórios'], ['/users', 'Usuários'],
]

export function AppLayout() {
  const { logout } = useAuth()
  const navigate = useNavigate()
  return <>
    <header className="topbar">
      <strong className="brand">EstoquePro</strong>
      <nav aria-label="Navegação principal">
        {links.map(([to, label]) => <NavLink key={to} to={to} end={to === '/'} className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'}>{label}</NavLink>)}
      </nav>
      <button className="logout" onClick={() => { logout(); navigate('/login') }}>Sair</button>
    </header>
    <main className="content"><Outlet /></main>
  </>
}
