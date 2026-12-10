export interface ApiErrorBody {
  code?: string
  message?: string
  details?: unknown
  errors?: Record<string, string[]>
}

export class ApiError extends Error {
  readonly status: number
  readonly code: string | undefined
  readonly details: unknown
  readonly errors: Record<string, string[]> | undefined

  constructor(status: number, code: string | undefined, message: string, details?: unknown, errors?: Record<string, string[]>) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.details = details
    this.errors = errors
  }
}

export interface ApiRequestOptions extends Omit<RequestInit, 'headers'> {
  headers?: HeadersInit
}

const TOKEN_KEY = 'estoque_token'

export class ApiClient {
  readonly baseUrl = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'
  private unauthorizedHandler: (() => void) | null = null

  getToken(): string | null {
    return localStorage.getItem(TOKEN_KEY)
  }

  setToken(token: string): void {
    localStorage.setItem(TOKEN_KEY, token)
  }

  clearToken(): void {
    localStorage.removeItem(TOKEN_KEY)
  }

  setUnauthorizedHandler(handler: (() => void) | null): void {
    this.unauthorizedHandler = handler
  }

  async request<T>(path: string, options: ApiRequestOptions = {}): Promise<T> {
    const response = await this.requestResponse(path, options)
    if (response.status === 204) return undefined as T
    return await response.json() as T
  }

  async requestResponse(path: string, options: ApiRequestOptions = {}): Promise<Response> {
    const headers = new Headers(options.headers)
    if (!headers.has('Accept')) headers.set('Accept', 'application/json')
    if (options.body !== undefined) headers.set('Content-Type', 'application/json')
    const token = this.getToken()
    if (token) headers.set('Authorization', `Bearer ${token}`)

    const response = await fetch(`${this.baseUrl}${path}`, { ...options, headers })
    if (!response.ok) {
      const body: unknown = await response.json().catch(() => null)
      const errorBody = typeof body === 'object' && body !== null ? body as ApiErrorBody : {}
      if (response.status === 401) {
        this.clearToken()
        this.unauthorizedHandler?.()
      }
      const message = response.status >= 500
        ? 'Erro interno do servidor. Tente novamente.'
        : (errorBody.message ?? response.statusText)
      throw new ApiError(response.status, errorBody.code, message, errorBody.details, errorBody.errors)
    }
    return response
  }
}

export const apiClient = new ApiClient()
