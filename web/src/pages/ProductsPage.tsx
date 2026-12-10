import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { ApiError } from '../api/client'
import { useAuth } from '../app/auth-context'
import { listCategories, listProducts, deleteProduct, setProductStatus } from '../features/products/api'
import type { Category, Product, ProductListResponse } from '../features/products/types'
import { formatCents } from '../lib/money'
import { Icon } from '../components/Icon'

export function ProductsPage() {
  const admin = useAuth().user?.role === 'admin'
   const [items, setItems] = useState<Product[]>([]), [categories, setCategories] = useState<Category[]>([])
   const [categoryError, setCategoryError] = useState(false)
  const [page, setPage] = useState(1), [lastPage, setLastPage] = useState(1), [total, setTotal] = useState(0)
  const [query, setQuery] = useState(''), [search, setSearch] = useState(''), [category, setCategory] = useState(''), [inactive, setInactive] = useState(false)
  const [loading, setLoading] = useState(true), [error, setError] = useState(''), [actionError, setActionError] = useState(''), [pending, setPending] = useState<{id:number; action:'delete'|'deactivate'} | null>(null)
  const load = useCallback(async () => {
    setLoading(true)
    try { const result: ProductListResponse = await listProducts({ q: search, category_id: category, include_inactive: inactive, page }); setItems(result.data); setLastPage(result.meta.last_page); setTotal(result.meta.total); setError('') }
    catch { setError('Não foi possível carregar os produtos. Verifique sua conexão e tente novamente.') }
    finally { setLoading(false) }
  }, [search, category, inactive, page])
   const loadCategories = useCallback(async () => { try { setCategories(await listCategories()); setCategoryError(false) } catch { setCategoryError(true) } }, [])
   useEffect(() => { void Promise.resolve().then(loadCategories) }, [loadCategories])
  useEffect(() => { void Promise.resolve().then(load) }, [load])
  async function act(id: number, action: 'delete'|'deactivate') { setActionError(''); try { if (action === 'delete') await deleteProduct(id); else await setProductStatus(id, false); setPending(null); await load() } catch (e) { setPending(null); setActionError(e instanceof ApiError && e.code === 'PRODUTO_COM_MOVIMENTACOES' ? 'Produto possui movimentações. Inative o produto.' : e instanceof ApiError && e.status === 403 ? 'Sem permissão para realizar esta ação.' : e instanceof ApiError && e.status === 404 ? 'Produto não encontrado.' : 'Não foi possível concluir a ação.') } }
  async function reactivate(id: number) { setActionError(''); try { await setProductStatus(id, true); await load() } catch { setActionError('Não foi possível alterar o status do produto.') } }
   return <main><div className="section-head page-head"><div><h1>Produtos</h1><p className="muted">{total} produtos cadastrados</p></div>{admin && <Link className="btn" to="/products/new">Novo produto</Link>}</div>
     {categoryError && <div className="alert"><span role="status" aria-live="polite">Produtos carregados. A lista de categorias não está disponível; a busca por nome e SKU continua ativa.</span> <button className="btn btn-secondary btn-small" onClick={() => void loadCategories()}>Tentar carregar categorias</button></div>}
     {actionError && <div className="alert alert-error" role="alert" aria-live="polite">{actionError} <button className="btn btn-secondary btn-small" onClick={() => setActionError('')}>Fechar</button></div>}
    <form className="filters" onSubmit={e => { e.preventDefault(); setSearch(query); setPage(1) }}><label>Buscar produtos <input value={query} onChange={e => setQuery(e.target.value)} /></label><button className="btn">Buscar</button>
      <label>Categoria <select value={category} onChange={e => { setCategory(e.target.value); setPage(1) }}><option value="">Todas as categorias</option>{categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></label>
      <label><input type="checkbox" checked={inactive} onChange={e => { setInactive(e.target.checked); setPage(1) }} /> Incluir inativos</label></form>
     {loading ? <div className="skeleton-list" aria-label="Carregando produtos"><i/><i/><i/></div> : error ? <div className="alert alert-error" role="alert"><p>{error}</p><button className="btn btn-secondary" onClick={() => void load()}>Tentar novamente</button></div> : items.length === 0 ? <p className="empty-state">Nenhum produto encontrado.</p> : <>
        <div className="table-wrap desktop-products"><table><thead><tr>{['SKU','Nome','Categoria','Custo','Venda','Mínimo','Saldo','Situação'].map(x => <th scope="col" key={x}>{x}</th>)}{admin && <th scope="col">Ações</th>}</tr></thead><tbody>{items.map(p => <tr key={p.id}><td>{p.sku}</td><td>{p.name} {p.is_below_min && <span className="badge badge-low">Abaixo do mínimo</span>}</td><td>{p.category.name}</td><td>{formatCents(p.cost_price_cents)}</td><td>{formatCents(p.sale_price_cents)}</td><td>{p.min_stock}</td><td>{p.stock_balance}</td><td><span className={`badge ${p.is_active ? 'badge-active' : 'badge-inactive'}`}>{p.is_active ? 'Ativo' : 'Inativo'}</span></td>{admin && <td><ProductActions product={p} pending={pending} setPending={setPending} act={act} reactivate={reactivate}/></td>}</tr>)}</tbody></table></div>
       <div className="product-cards">{items.map(p=><article className="product-card" key={p.id}><div className="product-card-head"><div><span className="product-sku">{p.sku}</span><h2>{p.name}</h2><span className="muted">{p.category.name}</span></div><div className="badge-stack"><span className={`badge ${p.is_active?'badge-active':'badge-inactive'}`}>{p.is_active?'Ativo':'Inativo'}</span>{p.is_below_min&&<span className="badge badge-low">Estoque baixo</span>}</div></div><div className="product-prices"><span><small>Custo</small>{formatCents(p.cost_price_cents)}</span><span><small>Venda</small>{formatCents(p.sale_price_cents)}</span></div><div className="product-stock"><span>Saldo <b>{p.stock_balance}</b></span><span>Mínimo <b>{p.min_stock}</b></span></div>{admin&&<ProductActions product={p} pending={pending} setPending={setPending} act={act} reactivate={reactivate}/>}</article>)}</div>
     </>}
    <div className="pagination"><span>Página {page} de {lastPage} — {total} itens</span><button className="btn btn-secondary" aria-label="Página anterior" disabled={page <= 1} onClick={() => setPage(x => x - 1)}>Anterior</button> <button className="btn btn-secondary" aria-label="Próxima página" disabled={page >= lastPage} onClick={() => setPage(x => x + 1)}>Próxima</button></div>
  </main>
}

function ProductActions({product:p,pending,setPending,act,reactivate}:{product:Product;pending:{id:number;action:'delete'|'deactivate'}|null;setPending:(p:{id:number;action:'delete'|'deactivate'}|null)=>void;act:(id:number,action:'delete'|'deactivate')=>Promise<void>;reactivate:(id:number)=>Promise<void>}) {
  return <details className="product-actions"><summary aria-label={`Ações de ${p.name}`}><Icon name="more"/></summary><div className="actions-menu">{pending?.id===p.id?<><strong>{pending.action==='delete'?'Excluir produto?':'Inativar produto?'}</strong><button className="btn btn-danger btn-small" onClick={()=>void act(p.id,pending.action)}>Confirmar</button><button className="btn btn-secondary btn-small" onClick={()=>setPending(null)}>Cancelar</button></>:p.is_active?<><Link className="menu-action" to={`/products/${p.id}/edit`}>Editar</Link><button className="menu-action" onClick={()=>setPending({id:p.id,action:'deactivate'})}>Inativar</button><button className="menu-action destructive" onClick={()=>setPending({id:p.id,action:'delete'})}>Excluir</button></>:<><Link className="menu-action" to={`/products/${p.id}/edit`}>Editar</Link><button className="menu-action" onClick={()=>void reactivate(p.id)}>Reativar</button></>}</div></details>
}
