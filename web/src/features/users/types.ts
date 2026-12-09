export type UserRole = 'admin' | 'operador'

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
}

export interface PaginatedUsers {
  data: User[]
  links: Record<string, string | null>
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}

export interface CreateUserPayload { name: string; email: string; password: string; role: UserRole }
export interface UpdateUserPayload { name: string; email: string; role: UserRole; password?: string }
