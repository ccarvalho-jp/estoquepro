import { useCallback, useEffect, useState, type FormEvent } from 'react'
import { ApiError } from '../api/client'
import { createUser, getUser, listUsers, updateUser } from '../features/users/api'
import type { User, UserRole } from '../features/users/types'

type FormMode = 'create' | 'edit'
interface UserForm { name: string; email: string; password: string; role: UserRole | '' }
const emptyForm: UserForm = { name: '', email: '', password: '', role: '' }

function errorMessage(error: unknown): string {
  if (error instanceof ApiError && error.status === 403) return 'Sem permissão para gerenciar usuários.'
  if (error instanceof ApiError) return error.message
  return 'Não foi possível conectar ao servidor. Tente novamente.'
}

export function UsersPage() {
  const [rows, setRows] = useState<User[]>([])
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [total, setTotal] = useState(0)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [loadError, setLoadError] = useState('')
  const [notice, setNotice] = useState('')
  const [mode, setMode] = useState<FormMode | null>(null)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [form, setForm] = useState<UserForm>(emptyForm)
  const [fieldErrors, setFieldErrors] = useState<Partial<Record<keyof UserForm, string>>>({})
  const [formLoading, setFormLoading] = useState(false)
  const [saving, setSaving] = useState(false)

  const loadPage = useCallback(async (requestedPage: number) => {
    setLoading(true)
    setLoadError('')
    try {
      const result = await listUsers(requestedPage)
      setRows(result.data)
      setPage(result.meta.current_page)
      setLastPage(result.meta.last_page)
      setTotal(result.meta.total)
    } catch (cause) {
      setLoadError(errorMessage(cause))
      setRows([])
      setTotal(0)
    } finally { setLoading(false) }
  }, [])

  // Initial network synchronization is intentionally started after mount.
  // eslint-disable-next-line react/set-state-in-effect
  useEffect(() => { void loadPage(1) }, [loadPage])

  const openCreate = () => {
    setNotice(''); setError(''); setMode('create'); setEditingId(null); setForm(emptyForm); setFieldErrors({})
  }
  const closeForm = () => { setMode(null); setEditingId(null); setForm(emptyForm); setFieldErrors({}); setFormLoading(false) }
  const editUser = async (id: number) => {
    setNotice(''); setError(''); setMode('edit'); setEditingId(id); setForm(emptyForm); setFieldErrors({}); setFormLoading(true)
    try {
      const user = await getUser(id)
      setForm({ name: user.name, email: user.email, password: '', role: user.role })
    } catch (cause) {
      setError(cause instanceof ApiError && cause.status === 404 ? 'Usuário não encontrado.' : errorMessage(cause))
      setMode(null); setEditingId(null)
    } finally { setFormLoading(false) }
  }

  const focusFirstError = (errors: Partial<Record<keyof UserForm, string>>) => {
    const first = (['name', 'email', 'password', 'role'] as const).find((key) => errors[key])
    if (first) document.getElementById(`user-${first}`)?.focus()
  }

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const validation: Partial<Record<keyof UserForm, string>> = {}
    if (!form.name.trim()) validation.name = 'Informe o nome.'
    if (!form.email.trim()) validation.email = 'Informe o e-mail.'
    if (!form.role) validation.role = 'Selecione o papel.'
    if (mode === 'create' && form.password.length < 8) validation.password = 'A senha deve ter ao menos 8 caracteres.'
    setFieldErrors(validation)
    if (Object.keys(validation).length) { focusFirstError(validation); return }
    setSaving(true); setError(''); setNotice('')
    try {
      if (mode === 'create') {
        await createUser({ name: form.name.trim(), email: form.email.trim(), password: form.password, role: form.role as UserRole })
        setNotice('Usuário criado.')
        closeForm()
        await loadPage(1)
      } else if (mode === 'edit' && editingId !== null) {
        await updateUser(editingId, { name: form.name.trim(), email: form.email.trim(), role: form.role as UserRole, ...(form.password ? { password: form.password } : {}) })
        setNotice('Usuário atualizado.')
        closeForm()
        await loadPage(page)
      }
    } catch (cause) {
      if (cause instanceof ApiError && cause.code === 'VALIDACAO' && cause.errors) {
        const mapped: Partial<Record<keyof UserForm, string>> = {}
        for (const key of ['name', 'email', 'password', 'role'] as const) {
          const messages = cause.errors[key]
          if (messages?.[0]) mapped[key] = messages[0]
        }
        setFieldErrors(mapped)
        focusFirstError(mapped)
      } else setError(errorMessage(cause))
    } finally { setSaving(false) }
  }

  const field = (key: keyof UserForm, label: string, type: string, required = false) => {
    const id = `user-${key}`
    return <div className="field" key={key}><label htmlFor={id}>{label}</label><input id={id} type={type} value={form[key]} required={required} aria-invalid={Boolean(fieldErrors[key])} aria-describedby={fieldErrors[key] ? `${id}-error` : undefined} onChange={event => { setForm(current => ({ ...current, [key]: event.target.value })); setFieldErrors(current => ({ ...current, [key]: undefined })) }} />{fieldErrors[key] && <small id={`${id}-error`}>{fieldErrors[key]}</small>}{key === 'password' && mode === 'edit' && <small className="muted">Deixe em branco para manter a senha atual.</small>}</div>
  }

  return <>
    <div className="section-head"><h1>Usuários</h1>{!mode && <button className="btn" onClick={openCreate}>Novo usuário</button>}</div>
    {notice && <div className="alert success" role="status">{notice}</div>}
    {loadError && <div className="alert alert-error" role="alert" aria-live="polite">{loadError}{!mode && <button className="btn btn-secondary btn-small" onClick={() => void loadPage(page)}>Tentar novamente</button>}</div>}
    {error && <div className="alert alert-error" role="alert">{error}</div>}
    {mode && <section className="form-card" aria-busy={formLoading}>
      <h2>{mode === 'create' ? 'Novo usuário' : 'Editar usuário'}</h2>
      {formLoading ? <p>Carregando usuário...</p> : <form onSubmit={event => void submit(event)} noValidate>
        {field('name', 'Nome *', 'text', true)}
        {field('email', 'E-mail *', 'email', true)}
        {field('password', mode === 'create' ? 'Senha *' : 'Senha', 'password', mode === 'create')}
        <div className="field"><label htmlFor="user-role">Papel *</label><select id="user-role" value={form.role} aria-invalid={Boolean(fieldErrors.role)} aria-describedby={fieldErrors.role ? 'user-role-error' : undefined} onChange={event => { setForm(current => ({ ...current, role: event.target.value as UserRole | '' })); setFieldErrors(current => ({ ...current, role: undefined })) }}><option value="">Selecione</option><option value="admin">Admin</option><option value="operador">Operador</option></select>{fieldErrors.role && <small id="user-role-error">{fieldErrors.role}</small>}</div>
        <div className="actions"><button className="btn" type="submit" disabled={saving}>{saving ? 'Salvando...' : 'Salvar'}</button><button className="btn btn-secondary" type="button" onClick={closeForm} disabled={saving}>Cancelar</button></div>
      </form>}
    </section>}
    {loading ? <p role="status" aria-live="polite">Carregando usuários...</p> : loadError ? null : <>
      <div className="table-wrap desktop-users"><table><thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Papel</th><th scope="col">Ações</th></tr></thead><tbody>
        {rows.length === 0 ? <tr><td colSpan={4}>Nenhum usuário encontrado.</td></tr> : rows.map(user => <tr key={user.id}><td>{user.name}</td><td>{user.email}</td><td><span className={`badge ${user.role === 'admin' ? 'badge-active' : 'badge-inactive'}`}>{user.role === 'admin' ? 'Admin' : 'Operador'}</span></td><td><button className="btn btn-secondary btn-small" onClick={() => void editUser(user.id)}>Editar</button></td></tr>)}
      </tbody></table></div>
      <div className="user-cards">{rows.length===0?<p className="empty-state">Nenhum usuário encontrado.</p>:rows.map(user=><article className="user-card" key={user.id}><div><strong>{user.name}</strong><span>{user.email}</span></div><span className={`badge ${user.role==='admin'?'badge-active':'badge-inactive'}`}>{user.role==='admin'?'Admin':'Operador'}</span><button className="btn btn-secondary btn-small" onClick={()=>void editUser(user.id)}>Editar</button></article>)}</div>
      <div className="pagination"><button className="btn btn-secondary" aria-label="Anterior" disabled={page <= 1} onClick={() => void loadPage(page - 1)}>Anterior</button><span>Página {page} de {lastPage} — {total} usuários</span><button className="btn btn-secondary" aria-label="Próxima" disabled={page >= lastPage} onClick={() => void loadPage(page + 1)}>Próxima</button></div>
    </>}
  </>
}
