export interface DashboardData {
  totals: {
    active_products: number
    stock_value_cents: number
    below_min_count: number
    movements_today: {
      entradas_qty: number
      saidas_qty: number
      entradas_count: number
      saidas_count: number
      total_count: number
    }
  }
  below_min: Array<{
    product: {
      id: number
      sku: string
      name: string
      min_stock: number
      stock_balance: number
      category: { id: number; name: string } | null
    }
    deficit: number
  }>
  recent_movements: Array<{
    id: number
    product_id: number
    product: { id: number; sku: string; name: string }
    user_id: number
    user: { id: number; name: string }
    type: 'entrada' | 'saida'
    quantity: number
    reason: string | null
    reversal_of_id: number | null
    balance_after: number
    created_at: string
  }>
}
