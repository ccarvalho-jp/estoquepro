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
      <article className={`kpi-card${totals.below_min_count > 0 ? ' kpi-warning' : ''}`}><div className="kpi-label">Abaixo do mínimo</div><div className="kpi-value" aria-label={`Abaixo do mínimo: ${totals.below_min_count}`}>{totals.below_min_count}</div></article>
      <article className="kpi-card"><div className="kpi-label">Movimentos hoje</div><div className="kpi-value" aria-label={`Movimentos hoje: ${today.total_count}`}>{today.total_count}</div><div className="kpi-sub">Entradas: {today.entradas_count} ({today.entradas_qty} un.) · Saídas: {today.saidas_count} ({today.saidas_qty} un.)</div></article>
    </div>
    <section>
      <div className="section-head"><h2>Abaixo do mínimo</h2><Link to="/products">Ver produtos</Link></div>
      {data.below_min.length === 0 ? <p className="muted">Nenhum produto abaixo do mínimo.</p> : <div className="table-wrap"><table><thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Saldo</th><th>Mínimo</th><th>Déficit</th></tr></thead><tbody>
        {data.below_min.map(({ product, deficit }) => <tr className="row-warning" key={product.id}><td><Link to="/products">{product.name}</Link></td><td>{product.sku}</td><td>{product.category?.name ?? '—'}</td><td>{product.stock_balance}</td><td>{product.min_stock}</td><td><span className="deficit">{deficit}</span></td></tr>)}
      </tbody></table></div>}
    </section>
    <section>
      <div className="section-head"><h2>Últimos movimentos</h2><Link to="/movements">Ver movimentações</Link></div>
      {data.recent_movements.length === 0 ? <p className="muted">Nenhuma movimentação registrada.</p> : <div className="table-wrap"><table><thead><tr><th>Data/hora</th><th>Produto</th><th>Usuário</th><th>Tipo</th><th>Qtd</th><th>Saldo</th></tr></thead><tbody>
        {data.recent_movements.map(movement => <tr key={movement.id}><td>{dateFormatter.format(new Date(movement.created_at))}</td><td>{movement.product.name} <span className="muted">({movement.product.sku})</span></td><td>{movement.user.name}</td><td><span className={`type-badge ${movement.type}`}>{movement.type === 'entrada' ? 'Entrada' : 'Saída'}</span></td><td>{movement.quantity}</td><td>{movement.balance_after}</td></tr>)}
      </tbody></table></div>}
    </section>
  </>
}
