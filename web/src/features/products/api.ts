import { apiClient } from '../../api/client'
import type { Category, Product, ProductListResponse, ProductPayload, Supplier } from './types'

export interface ProductListParams { q?: string; category_id?: number | string; include_inactive?: boolean; page?: number }
export async function listProducts(params: ProductListParams = {}): Promise<ProductListResponse> {
  const query = new URLSearchParams()
  if (params.q?.trim()) query.set('q', params.q.trim())
  if (params.category_id !== undefined && params.category_id !== '') query.set('category_id', String(params.category_id))
  if (params.include_inactive) query.set('include_inactive', '1')
  if (params.page !== undefined) query.set('page', String(params.page))
  const suffix = query.toString()
  return apiClient.request(`/products${suffix ? `?${suffix}` : ''}`)
}
export async function listAllProducts(includeInactive = false): Promise<Product[]> {
  const first = await listProducts({ include_inactive: includeInactive, page: 1 })
  const lastPage = Math.min(first.meta.last_page, 50)
  const rest = await Promise.all(
    Array.from({ length: Math.max(0, lastPage - 1) }, (_, index) =>
      listProducts({ include_inactive: includeInactive, page: index + 2 }),
    ),
  )
  return [...first.data, ...rest.flatMap((page) => page.data)]
}
export async function getProduct(id: string | number): Promise<Product> { return (await apiClient.request<{ product: Product }>(`/products/${id}`)).product }
export async function createProduct(payload: ProductPayload): Promise<Product> { return (await apiClient.request<{ product: Product }>('/products', { method: 'POST', body: JSON.stringify(payload) })).product }
export async function updateProduct(id: string | number, payload: ProductPayload): Promise<Product> { return (await apiClient.request<{ product: Product }>(`/products/${id}`, { method: 'PUT', body: JSON.stringify(payload) })).product }
export async function deleteProduct(id: string | number): Promise<void> { await apiClient.request<void>(`/products/${id}`, { method: 'DELETE' }) }
export async function setProductStatus(id: string | number, is_active: boolean): Promise<Product> { return (await apiClient.request<{ product: Product }>(`/products/${id}/status`, { method: 'PATCH', body: JSON.stringify({ is_active }) })).product }
export async function listCategories(): Promise<Category[]> { return (await apiClient.request<{ data: Category[] }>('/categories')).data }
export async function listSuppliers(): Promise<Supplier[]> { return (await apiClient.request<{ data: Supplier[] }>('/suppliers')).data }
