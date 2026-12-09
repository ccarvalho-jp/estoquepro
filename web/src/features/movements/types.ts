export interface Movement {
  id: number
  product_id: number
  product: { id: number; sku: string; name: string }
  user_id: number
  user: { id: number; name: string }
  type: 'entrada' | 'saida'
  quantity: number
  reason: string | null
  reversal_of_id: number | null
  reversal_of: { id: number; type: 'entrada' | 'saida'; quantity: number; created_at: string } | null
  reversed_by_id: number | null
  balance_after: number
  created_at: string
}
export interface MovementListResponse {
  data: Movement[]
  links: Record<string, string | null>
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}
export interface MovementParams { product_id?: number | ''; type?: 'entrada' | 'saida' | ''; from?: string; to?: string; page?: number }
export interface MovementPayload { product_id: number; type: 'entrada' | 'saida'; quantity: number; reason?: string }
