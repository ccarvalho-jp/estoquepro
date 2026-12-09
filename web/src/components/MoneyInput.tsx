import { formatCentsForInput, parseMoneyToCents } from '../lib/money'

interface Props { id: string; label: string; value: string; onChange: (value: string) => void; error?: string; required?: boolean; disabled?: boolean }
export function MoneyInput({ id, label, value, onChange, error, required, disabled }: Props) {
  return <div className="field"><label htmlFor={id}>{label}{required ? ' *' : ''}</label><div className="money-control"><span aria-hidden="true">R$</span><input id={id} type="text" inputMode="decimal" value={value} required={required} disabled={disabled} aria-invalid={Boolean(error)} aria-describedby={error ? `${id}-error` : undefined} onChange={e => onChange(e.target.value)} onBlur={() => { const cents = parseMoneyToCents(value); if (cents !== null) onChange(formatCentsForInput(cents)) }} /></div>{error && <small id={`${id}-error`}>{error}</small>}</div>
}
