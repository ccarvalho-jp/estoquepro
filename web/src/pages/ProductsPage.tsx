import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { ApiError } from '../api/client'
import { useAuth } from '../app/auth-context'
import { listCategories, listProducts, deleteProduct, setProductStatus } from '../features/products/api'
import type { Category, Product, ProductListResponse } from '../features/products/types'
import { formatCents } from '../lib/money'

export function ProductsPage() {
  const admin = useAuth().user?.role === 'admin'
  const [items, setItems] = useState<Product[]>([]), [categories, setCategories] = useState<Category[]>([])
  const [page, setPage] = useState(1), [lastPage, setLastPage] = useState(1), [total, setTotal] = useState(0)
  const [query, setQuery] = useState(''), [search, setSearch] = useState(''), [category, setCategory] = useState(''), [inactive, setInactive] = useState(false)
  const [loading, setLoading] = useState(true), [error, setError] = useState(''), [pending, setPending] = useState<{id:number; action:'delete'|'deactivate'} | null>(null)
  const load = useCallback(async () => {
    setLoading(true)
    try { const result: ProductListResponse = await listProducts({ q: search, category_id: category, include_inactive: inactive, page }); setItems(result.data); setLastPage(result.meta.last_page); setTotal(result.meta.total); setError('') }
    catch { setError('Não foi possível carregar os produtos. Verifique sua conexão e tente novamente.') }
    finally { setLoading(false) }
  }, [search, category, inactive, page])
  useEffect(() => { void listCategories().then(setCategories).catch(() => undefined) }, [])
  useEffect(() => { void Promise.resolve().then(load) }, [load])
  async function act(id: number, action: 'delete'|'deactivate') { try { if (action === 'delete') await deleteProduct(id); else await setProductStatus(id, false); setPending(null); await load() } catch (e) { setError(e instanceof ApiError && e.code === 'PRODUTO_COM_MOVIMENTACOES' ? 'Produto possui movimentações. Inative o produto.' : e instanceof ApiError && e.status === 403 ? 'Sem permissão para realizar esta ação.' : e instanceof ApiError && e.status === 404 ? 'Produto não encontrado.' : 'Não foi possível concluir a ação.') } }
  async function reactivate(id: number) { try { await setProductStatus(id, true); await load() } catch { setError('Não foi possível alterar o status do produto.') } }
  return <main><h1>Produtos</h1>{admin && <p><Link className="btn" to="/products/new">Novo produto</Link></p>}
    <form className="filters" onSubmit={e => { e.preventDefault(); setSearch(query); setPage(1) }}><label>Buscar produtos <input aria-label="Buscar produtos" value={query} onChange={e => setQuery(e.target.value)} /></label><button className="btn">Buscar</button>
      <label>Categoria <select value={category} onChange={e => { setCategory(e.target.value); setPage(1) }}><option value="">Todas as categorias</option>{categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></label>
      <label><input type="checkbox" checked={inactive} onChange={e => { setInactive(e.target.checked); setPage(1) }} /> Incluir inativos</label></form>
    {loading ? <p>Carregando produtos...</p> : error ? <div className="alert alert-error" role="alert"><p>{error}</p><button className="btn btn-secondary" onClick={() => void load()}>Tentar novamente</button></div> : items.length === 0 ? <p>Nenhum produto encontrado.</p> : <div className="table-wrap"><table><thead><tr>{['SKU','Nome','Categoria','Custo','Venda','Mínimo','Saldo','Status'].map(x => <th key={x}>{x}</th>)}{admin && <th>Ações</th>}</tr></thead><tbody>{items.map(p => <tr key={p.id}><td>{p.sku}</td><td>{p.name} {p.is_below_min && <span className="badge badge-low">BAIXO</span>}</td><td>{p.category.name}</td><td>{formatCents(p.cost_price_cents)}</td><td>{formatCents(p.sale_price_cents)}</td><td>{p.min_stock}</td><td>{p.stock_balance}</td><td><span className={`badge ${p.is_active ? 'badge-active' : 'badge-inactive'}`}>{p.is_active ? 'Ativo' : 'Inativo'}</span></td>{admin && <td><div className="actions">{p.is_active && (pending?.id === p.id ? <>{pending.action === 'delete' ? 'Excluir?' : 'Inativar?'} <button className="btn btn-small" onClick={() => void act(p.id, pending.action)}>Confirmar</button> <button className="btn btn-secondary btn-small" onClick={() => setPending(null)}>Cancelar</button></> : <><button className="btn btn-danger btn-small" onClick={() => setPending({id:p.id,action:'delete'})}>Excluir</button><button className="btn btn-secondary btn-small" onClick={() => setPending({id:p.id,action:'deactivate'})}>Inativar</button></>)} {!p.is_active && <button className="btn btn-secondary btn-small" onClick={() => void reactivate(p.id)}>Reativar</button>} <Link className="btn btn-secondary btn-small" to={`/products/${p.id}/edit`}>Editar</Link></div></td>}</tr>)}</tbody></table></div>}
    <div className="pagination"><span>Página {page} de {lastPage} — {total} itens</span><button className="btn btn-secondary" aria-label="Página anterior" disabled={page <= 1} onClick={() => setPage(x => x - 1)}>Anterior</button> <button className="btn btn-secondary" aria-label="Próxima página" disabled={page >= lastPage} onClick={() => setPage(x => x + 1)}>Próxima</button></div>
  </main>
}
