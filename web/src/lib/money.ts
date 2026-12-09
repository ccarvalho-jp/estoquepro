const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const inputFormatter = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
export function formatCents(cents: number): string { return brl.format(cents / 100) }
export function formatCentsForInput(cents: number): string { return inputFormatter.format(cents / 100) }
export function parseMoneyToCents(text: string): number | null {
  let value = text.trim().replace(/^R\$\s*/i, '').replace(/\s/g, '')
  if (!value || value.startsWith('-') || !/^(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2}|\.\d{1,2})?$/.test(value)) return null
  // "1.234" / "12.345" sem vírgula são milhares pt-BR, não centavos decimais.
  if (!value.includes(',') && /^\d{1,3}(?:\.\d{3})+$/.test(value)) {
    const thousands = Number(value.replace(/\./g, '')) * 100
    return Number.isSafeInteger(thousands) ? thousands : null
  }
  if (value.includes(',')) value = value.replace(/\./g, '').replace(',', '.')
  const [whole, fraction = ''] = value.split('.')
  const cents = Number(whole) * 100 + Number(fraction.padEnd(2, '0'))
  return Number.isSafeInteger(cents) ? cents : null
}
