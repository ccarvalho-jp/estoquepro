import { Fragment, useCallback, useEffect, useState, type FormEvent } from 'react'
import { createMovement, listMovements, movementErrorMessage, reverseMovement } from '../features/movements/api'
import type { Movement, MovementListResponse } from '../features/movements/types'
import { listAllProducts } from '../features/products/api'
import type { Product } from '../features/products/types'

function ReversalForm({id,reason,setReason,error,busy,cancel,submit}:{id:number;reason:string;setReason:(v:string)=>void;error:string;busy:boolean;cancel:()=>void;submit:()=>void}) { return <div className="inline-reversal"><label htmlFor={`reversal-reason-${id}`}>Motivo do estorno</label><textarea id={`reversal-reason-${id}`} value={reason} onChange={e=>setReason(e.target.value)} required aria-invalid={Boolean(error)} aria-describedby={error ? `reversal-error-${id}` : undefined} /><div className="actions"><button className="btn" disabled={busy} onClick={submit}>Confirmar estorno</button><button className="btn btn-secondary" onClick={cancel}>Cancelar</button></div>{error&&<p className="login-error" id={`reversal-error-${id}`} role="alert">{error}</p>}</div> }

export function MovementsPage() {
  const [products, setProducts] = useState<Product[]>([])
  const [rows, setRows] = useState<MovementListResponse | null>(null)
  const [productId, setProductId] = useState(''); const [type, setType] = useState('')
  const [from, setFrom] = useState(''); const [to, setTo] = useState(''); const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true); const [loadError, setLoadError] = useState('')
  const [alert, setAlert] = useState<{ message: string; success: boolean } | null>(null)
  const [selected, setSelected] = useState(''); const [kind, setKind] = useState<'entrada' | 'saida'>('entrada')
  const [quantity, setQuantity] = useState('1'); const [reason, setReason] = useState(''); const [formError, setFormError] = useState('')
  const [reversalId, setReversalId] = useState<number | null>(null); const [reversalReason, setReversalReason] = useState(''); const [reversalError, setReversalError] = useState('')
  const [busy, setBusy] = useState(false)
  useEffect(() => { void listAllProducts(true).then(setProducts).catch(() => setProducts([])) }, [])
  const reload = useCallback(async (targetPage = page) => {
    setLoading(true); setLoadError('')
    try { setRows(await listMovements({ product_id: productId ? Number(productId) : '', type: type as 'entrada' | 'saida' | '', from, to, page: targetPage })) }
    catch (error) { setLoadError(movementErrorMessage(error)); setRows(null) }
    finally { setLoading(false) }
  }, [page, productId, type, from, to])
  useEffect(() => { void Promise.resolve().then(() => reload()) }, [reload])
  const filtersChanged = (setter: (value: string) => void) => (event: React.ChangeEvent<HTMLSelectElement | HTMLInputElement>) => { setter(event.target.value); setPage(1) }
  async function submit(event: FormEvent) {
    event.preventDefault(); setFormError(''); setAlert(null)
    const amount = Number(quantity)
    if (!Number.isInteger(amount) || amount < 1 || amount > 1000000) { setFormError('Informe uma quantidade inteira entre 1 e 1.000.000.'); return }
    if (kind === 'saida' && reason.trim().length < 3) { setFormError('Informe um motivo com pelo menos 3 caracteres.'); return }
    if (!selected) { setFormError('Selecione um produto.'); return }
    setBusy(true)
    try { const result = await createMovement({ product_id: Number(selected), type: kind, quantity: amount, ...(reason.trim() ? { reason: reason.trim() } : {}) }); setAlert({ message: `Movimentação registrada. Saldo atual: ${result.stock_balance}.`, success: true }); setQuantity('1'); setReason(''); setPage(1); await reload(1) }
    catch (error) { setAlert({ message: movementErrorMessage(error), success: false }) }
    finally { setBusy(false) }
  }
  async function submitReversal(id: number) {
    setReversalError(''); if (reversalReason.trim().length < 3) { setReversalError('Informe um motivo com pelo menos 3 caracteres.'); return }
    setBusy(true)
    try { const result = await reverseMovement(id, reversalReason.trim()); setAlert({ message: `Estorno registrado. Saldo atual: ${result.stock_balance}.`, success: true }); setReversalId(null); setReversalReason(''); await reload() }
    catch (error) { setReversalError(movementErrorMessage(error)) }
    finally { setBusy(false) }
  }
  const date = (value: string) => new Date(value).toLocaleString('pt-BR')
  const inactive = (p: Product) => !p.is_active
  return <main><div className="section-head page-head"><div><h1>Movimentações</h1><p className="muted">Registre entradas, saídas e consulte o histórico</p></div></div>
    <section className="form-card"><h2>Registrar movimentação</h2><form className="movement-form" onSubmit={submit}>
      <div className="field"><label htmlFor="movement-product">Produto</label><select id="movement-product" required value={selected} onChange={e => setSelected(e.target.value)}><option value="">Selecione</option>{products.filter(p => p.is_active).map(p => <option key={p.id} value={p.id}>{p.name} ({p.sku})</option>)}</select></div>
      <div className="field"><label htmlFor="movement-type">Tipo</label><select id="movement-type" value={kind} onChange={e => setKind(e.target.value as 'entrada' | 'saida')}><option value="entrada">Entrada</option><option value="saida">Saída</option></select></div>
      <div className="field"><label htmlFor="movement-quantity">Quantidade</label><input id="movement-quantity" type="number" min="1" max="1000000" step="1" value={quantity} onChange={e => setQuantity(e.target.value)} required /></div>
      <div className="field"><label htmlFor="movement-reason">Motivo{kind === 'saida' ? ' *' : ''}</label><input id="movement-reason" value={reason} onChange={e => setReason(e.target.value)} /></div>
      <button className="btn" disabled={busy}>{busy ? 'Registrando...' : `Registrar ${kind === 'entrada' ? 'entrada' : 'saída'}`}</button>
    </form>{formError && <p className="login-error" role="alert">{formError}</p>}</section>
    {alert && <div className={`alert ${alert.success ? 'success' : 'alert-error'}`} role="status">{alert.message}</div>}
    <div className="section-head"><h2>Histórico de movimentações</h2></div><div className="filters"><label>Produto <select aria-label="Filtrar por produto" value={productId} onChange={filtersChanged(setProductId)}><option value="">Todas</option>{products.map(p => <option key={p.id} value={p.id}>{p.name} ({p.sku}){inactive(p) ? ' (inativo)' : ''}</option>)}</select></label>
      <label>Tipo <select aria-label="Filtrar por tipo" value={type} onChange={filtersChanged(setType)}><option value="">Todos</option><option value="entrada">Entrada</option><option value="saida">Saída</option></select></label>
      <label>De <input aria-label="Data inicial" type="date" value={from} onChange={filtersChanged(setFrom)} /></label><label>Até <input aria-label="Data final" type="date" value={to} onChange={filtersChanged(setTo)} /></label>
      <button className="btn btn-secondary" onClick={() => { setProductId(''); setType(''); setFrom(''); setTo(''); setPage(1) }}>Limpar filtros</button></div>
     {loading ? <p className="muted" role="status" aria-busy="true">Carregando movimentações…</p> : loadError ? <div className="alert alert-error" role="alert">{loadError === 'A data inicial deve ser anterior ou igual à data final.' ? loadError : 'Não foi possível carregar as movimentações.'} <button className="btn btn-secondary" onClick={() => void reload()}>Tentar novamente</button></div> : rows?.data.length === 0 ? <p className="empty-state">Nenhuma movimentação encontrada.</p> : <>
        <div className="table-wrap desktop-only"><table><thead><tr><th scope="col">Data e hora</th><th scope="col">Produto</th><th scope="col">Tipo</th><th scope="col">Quantidade</th><th scope="col">Usuário</th><th scope="col">Motivo</th><th scope="col">Saldo</th><th scope="col">Estorno</th><th scope="col">Ações</th></tr></thead><tbody>{rows?.data.map((m: Movement) => <Fragment key={m.id}><tr><td>{date(m.created_at)}</td><td>{m.product.name}<br /><span className="muted">{m.product.sku}</span></td><td><span className={`type-badge ${m.type}`}>{m.type === 'entrada' ? 'Entrada' : 'Saída'}</span></td><td>{m.quantity}</td><td>{m.user.name}</td><td>{m.reason ?? '—'}</td><td>{m.balance_after}</td><td>{m.reversal_of_id !== null ? `Estorno de #${m.reversal_of_id}` : m.reversed_by_id !== null ? `Estornado (#${m.reversed_by_id})` : '—'}</td><td>{m.reversal_of_id === null && m.reversed_by_id === null && <button className="btn btn-small btn-secondary" onClick={() => { setReversalId(reversalId === m.id ? null : m.id); setReversalReason(''); setReversalError('') }}>{reversalId === m.id ? 'Cancelar estorno' : 'Estornar movimento'}</button>}</td></tr>{reversalId === m.id && <tr key={`rev-${m.id}`}><td colSpan={9}><ReversalForm id={m.id} reason={reversalReason} setReason={setReversalReason} error={reversalError} busy={busy} cancel={()=>setReversalId(null)} submit={()=>void submitReversal(m.id)}/></td></tr>}</Fragment>)}</tbody></table></div>
        <div className="movement-cards">{rows?.data.map(m=><article className="movement-card" key={m.id}><div className="card-line"><strong>{m.product.name}</strong><span className={`type-badge ${m.type}`}>{m.type==='entrada'?'Entrada':'Saída'} · {m.quantity}</span></div><span className="muted">{m.product.sku} · {date(m.created_at)}</span><dl><div><dt>Usuário</dt><dd>{m.user.name}</dd></div><div><dt>Motivo</dt><dd>{m.reason??'—'}</dd></div><div><dt>Saldo após</dt><dd>{m.balance_after}</dd></div></dl>{m.reversal_of_id!==null?<p className="reversal-status">Estorno de #{m.reversal_of_id}</p>:m.reversed_by_id!==null?<p className="reversal-status">Estornado por #{m.reversed_by_id}</p>:<button className="btn btn-secondary btn-small" onClick={()=>{setReversalId(reversalId===m.id?null:m.id);setReversalReason('');setReversalError('')}}>{reversalId === m.id ? 'Cancelar estorno' : 'Estornar movimento'}</button>}{reversalId===m.id&&<ReversalForm id={m.id} reason={reversalReason} setReason={setReversalReason} error={reversalError} busy={busy} cancel={()=>setReversalId(null)} submit={()=>void submitReversal(m.id)}/>}</article>)}</div>
      <div className="pagination"><span>Página {rows?.meta.current_page} de {rows?.meta.last_page} — {rows?.meta.total} itens</span><button className="btn btn-secondary" aria-label="Página anterior" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button><button className="btn btn-secondary" aria-label="Próxima página" disabled={!rows || page >= rows.meta.last_page} onClick={() => setPage(page + 1)}>Próxima</button></div></>}
  </main>
}
