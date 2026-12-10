import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useEffect, useRef, useState } from 'react'
import { useAuth } from '../../app/auth-context'
import { Icon } from '../Icon'

const links = [
  ['/','Painel','panel'], ['/products','Produtos','products'],
  ['/movements','Movimentações','movement'], ['/reports','Relatórios','report'],
  ['/users','Usuários','users'],
] as const

export function AppLayout() {
  const { logout, user } = useAuth()
  const navigate = useNavigate()
  const [menuOpen, setMenuOpen] = useState(false)
  const drawerRef = useRef<HTMLElement>(null)
  const triggerRef = useRef<HTMLButtonElement>(null)
  const visibleLinks = links.filter(([to]) => to !== '/users' || user?.role === 'admin')

  useEffect(() => {
    if (!menuOpen) return
    const focusables = () => drawerRef.current?.querySelectorAll<HTMLElement>('a, button:not([disabled])')
    const focusTimer = window.setTimeout(() => focusables()?.[0]?.focus(), 0)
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
    document.body.classList.add('drawer-visible')
    return () => { window.clearTimeout(focusTimer); document.removeEventListener('keydown', onKey); document.body.classList.remove('drawer-visible') }
  }, [menuOpen])

  const closeMenu = () => { setMenuOpen(false); if (menuOpen) triggerRef.current?.focus() }
  const navigation = <nav aria-label="Navegação principal">{visibleLinks.map(([to,label,icon]) => <NavLink key={to} to={to} end={to === '/'} className={({isActive}) => `nav-link${isActive ? ' active' : ''}`} onClick={closeMenu}><Icon name={icon}/><span>{label}</span></NavLink>)}</nav>
  const signOut = () => { void logout().finally(() => navigate('/login',{replace:true})) }

  return <div className="app-shell">
    <a className="skip-link" href="#main-content">Pular para o conteúdo</a>
    <button ref={triggerRef} className="menu-trigger" aria-label="Abrir navegação" aria-expanded={menuOpen} aria-controls="mobile-navigation" onClick={() => setMenuOpen(true)}><Icon name="menu"/></button>
    <div className={`nav-backdrop${menuOpen ? ' open' : ''}`} onClick={closeMenu} aria-hidden="true" />
    <aside ref={drawerRef} id="mobile-navigation" className={`sidebar${menuOpen ? ' open' : ''}`} aria-label="Menu do EstoquePro" role={menuOpen ? 'dialog' : 'complementary'} aria-modal={menuOpen || undefined}>
      <div className="brand"><span className="brand-mark" aria-hidden="true">E</span><span>EstoquePro</span></div>
      <div className="nav-caption">Estoque</div>
      {navigation}
      <div className="sidebar-footer"><div className="profile"><span className="session-avatar" aria-hidden="true">{user?.name?.charAt(0).toUpperCase() ?? 'U'}</span><span className="profile-copy"><strong>{user?.name}</strong><small>{user?.role === 'admin' ? 'Administrador' : 'Operador'}</small></span></div><button className="logout" onClick={signOut}>Sair</button></div>
      <button className="drawer-close" aria-label="Fechar navegação" onClick={closeMenu}><Icon name="close"/></button>
    </aside>
    <main className="content" id="main-content" tabIndex={-1}><Outlet /></main>
  </div>
}
