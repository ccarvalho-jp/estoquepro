import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useEffect, useRef, useState } from 'react'
import { useAuth } from '../../app/auth-context'

const links = [
  ['/', 'Painel'], ['/products', 'Produtos'], ['/movements', 'Movimentações'],
  ['/reports', 'Relatórios'], ['/users', 'Usuários'],
]

export function AppLayout() {
  const { logout, user } = useAuth()
  const navigate = useNavigate()
  const [menuOpen, setMenuOpen] = useState(false)
  const menuRef = useRef<HTMLElement>(null)
  const triggerRef = useRef<HTMLButtonElement>(null)
  const visibleLinks = links.filter(([to]) => to !== '/users' || user?.role === 'admin')
  useEffect(() => {
    if (!menuOpen) return
    const focusables = () => menuRef.current?.querySelectorAll<HTMLElement>('a, button:not([disabled])')
    const first = focusables()?.[0]
    first?.focus()
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') { setMenuOpen(false); triggerRef.current?.focus() }
      if (event.key === 'Tab') {
        const elements = focusables()
        if (!elements?.length) return
        const start = elements[0], end = elements[elements.length - 1]
        if (event.shiftKey && document.activeElement === start) { event.preventDefault(); end.focus() }
        else if (!event.shiftKey && document.activeElement === end) { event.preventDefault(); start.focus() }
      }
    }
    document.addEventListener('keydown', onKey)
    return () => document.removeEventListener('keydown', onKey)
  }, [menuOpen])
  return <>
    <header className={`topbar${menuOpen ? ' menu-open' : ''}`}>
      <strong className="brand">EstoquePro</strong>
      <button ref={triggerRef} className="menu-trigger" aria-label="Abrir navegação" aria-expanded={menuOpen} aria-controls="main-navigation" onClick={() => setMenuOpen(!menuOpen)}><span></span><span></span><span></span></button>
      <div className={`nav-backdrop ${menuOpen ? 'open' : ''}`} onClick={() => setMenuOpen(false)} />
      <nav ref={menuRef} id="main-navigation" className={menuOpen ? 'navigation open' : 'navigation'} aria-label="Navegação principal" role={menuOpen ? 'dialog' : undefined} aria-modal={menuOpen ? true : undefined}>
        <div className="drawer-heading"><strong>Menu</strong><button className="drawer-close" aria-label="Fechar navegação" onClick={() => setMenuOpen(false)}>×</button></div>
        {visibleLinks.map(([to, label]) => <NavLink key={to} to={to} end={to === '/'} className={({ isActive }) => isActive ? 'nav-link active' : 'nav-link'} onClick={() => setMenuOpen(false)}>{label}</NavLink>)}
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
