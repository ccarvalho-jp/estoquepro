import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { getDashboard } from '../features/dashboard/api'
import type { DashboardData } from '../features/dashboard/types'
import { formatCents } from '../lib/money'

async function fetchDashboard(): Promise<DashboardData> { return getDashboard() }

export function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)
  const load = useCallback(async (showLoading = true) => {
    if (showLoading) setLoading(true)
    setError(false)
    try { setData(await getDashboard()) } catch { setError(true) } finally { setLoading(false) }
  }, [])
  useEffect(() => {
    let active = true
    void fetchDashboard().then(result => { if (active) setData(result) }).catch(() => { if (active) setError(true) }).finally(() => { if (active) setLoading(false) })
    return () => { active = false }
  }, [])

  if (loading) return <><h1>Painel</h1><p>Carregando painel...</p></>
  if (error || !data) return <><h1>Painel</h1><div className="alert alert-error" role="alert">Não foi possível carregar o painel. <button className="btn" onClick={() => void load()}>Tentar novamente</button></div></>

  const { totals } = data
  const today = totals.movements_today
  const dateFormatter = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' })
  return <>
    <h1>Painel</h1>
    <div className="kpi-grid">
      <article className="kpi-card"><div className="kpi-label">Produtos ativos</div><div className="kpi-value" aria-label={`Produtos ativos: ${totals.active_products}`}>{totals.active_products}</div></article>
      <article className="kpi-card"><div className="kpi-label">Valor em estoque</div><div className="kpi-value" aria-label={`Valor em estoque: ${totals.stock_value_cents} centavos`}>{formatCents(totals.stock_value_cents)}</div></article>
      <article className={`kpi-card${totals.below_min_count > 0 ? ' kpi-warning' : ''}`}><div className="kpi-label">Estoque baixo</div><div className="kpi-value" aria-label={`Estoque baixo: ${totals.below_min_count}`}>{totals.below_min_count}</div></article>
      <article className="kpi-card"><div className="kpi-label">Movimentos hoje</div><div className="kpi-value" aria-label={`Movimentos hoje: ${today.total_count}`}>{today.total_count}</div><div className="kpi-sub">Entradas: {today.entradas_count} ({today.entradas_qty} un.) · Saídas: {today.saidas_count} ({today.saidas_qty} un.)</div></article>
    </div>
    <section>
      <div className="section-head"><h2>Estoque baixo</h2><Link to="/products">Ver produtos</Link></div>
       {data.below_min.length === 0 ? <p className="empty-state">Nenhum produto abaixo do mínimo.</p> : <><div className="table-wrap desktop-only"><table><thead><tr><th scope="col">Produto</th><th scope="col">SKU</th><th scope="col">Categoria</th><th scope="col">Saldo</th><th scope="col">Mínimo</th><th scope="col">Déficit</th></tr></thead><tbody>
        {data.below_min.map(({ product, deficit }) => <tr className="row-warning" key={product.id}><td><Link to="/products">{product.name}</Link></td><td>{product.sku}</td><td>{product.category?.name ?? '—'}</td><td>{product.stock_balance}</td><td>{product.min_stock}</td><td><span className="deficit">{deficit===0?'No limite':deficit}</span></td></tr>)}
       </tbody></table></div><div className="dashboard-cards">{data.below_min.map(({product,deficit})=><article className="dashboard-card warning" key={product.id}><strong>{product.name}</strong><span className="muted">{product.sku} · {product.category?.name??'Sem categoria'}</span><span>Saldo <b>{product.stock_balance}</b> / mínimo {product.min_stock}</span><span className="deficit">{deficit===0?'No limite':`Faltam ${deficit}`}</span></article>)}</div></>}
    </section>
    <section>
      <div className="section-head"><h2>Últimos movimentos</h2><Link to="/movements">Ver movimentações</Link></div>
       {data.recent_movements.length === 0 ? <p className="empty-state">Nenhuma movimentação registrada.</p> : <><div className="table-wrap desktop-only"><table><thead><tr><th scope="col">Data/hora</th><th scope="col">Produto</th><th scope="col">Usuário</th><th scope="col">Tipo</th><th scope="col">Qtd</th><th scope="col">Saldo</th></tr></thead><tbody>
        {data.recent_movements.map(movement => <tr key={movement.id}><td>{dateFormatter.format(new Date(movement.created_at))}</td><td>{movement.product.name} <span className="muted">({movement.product.sku})</span></td><td>{movement.user.name}</td><td><span className={`type-badge ${movement.type}`}>{movement.type === 'entrada' ? 'Entrada' : 'Saída'}</span></td><td>{movement.quantity}</td><td>{movement.balance_after}</td></tr>)}
       </tbody></table></div><div className="dashboard-cards">{data.recent_movements.map(m=><article className="dashboard-card" key={m.id}><div className="card-line"><strong>{m.product.name}</strong><span className={`type-badge ${m.type}`}>{m.type==='entrada'?'Entrada':'Saída'} · {m.quantity}</span></div><span className="muted">{m.product.sku} · {m.user.name}</span><span className="muted">{dateFormatter.format(new Date(m.created_at))} · saldo {m.balance_after}</span></article>)}</div></>}
    </section>
  </>
}
