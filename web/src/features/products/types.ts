export interface Category { id: number; name: string }
export interface Supplier { id: number; name: string; email: string | null; phone: string | null }
export interface Product {
  id: number; sku: string; name: string; category_id: number; supplier_id: number | null
  category: Category; supplier: Pick<Supplier, 'id' | 'name'> | null
  cost_price_cents: number; sale_price_cents: number; min_stock: number; stock_balance: number
  stock_value_cents: number; is_active: boolean; is_below_min: boolean
  below_cost_confirmed_by: number | null; below_cost_confirmed_at: string | null
  created_at: string; updated_at: string
}
export interface ProductListResponse { data: Product[]; links: Record<string, string | null>; meta: { current_page: number; last_page: number; total: number; per_page: number } }
export type ProductPaginated = ProductListResponse
export interface ProductPayload {
  sku: string; name: string; category_id: number; supplier_id: number | null
  cost_price_cents: number; sale_price_cents: number; min_stock: number; confirm_below_cost?: true
}
