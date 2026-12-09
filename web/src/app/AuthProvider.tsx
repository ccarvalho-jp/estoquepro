import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { apiClient } from '../api/client'
import { AuthContext, type AuthUser } from './auth-context'

const USER_KEY = 'estoque_user'

function readUser(): AuthUser | null {
  const value = localStorage.getItem(USER_KEY)
  if (!value) return null
  try { return JSON.parse(value) as AuthUser } catch { return null }
}

interface AuthResponse {
  token: string
  user: AuthUser
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [token, setToken] = useState<string | null>(() => apiClient.getToken())
  const [user, setUser] = useState<AuthUser | null>(readUser)
  const [loading, setLoading] = useState(() => Boolean(apiClient.getToken()))

  const clearSession = useCallback(() => {
    apiClient.clearToken()
    localStorage.removeItem(USER_KEY)
    setToken(null)
    setUser(null)
    setLoading(false)
  }, [])

  const login = useCallback(async (email: string, password: string) => {
    const result = await apiClient.request<AuthResponse>('/login', {
      method: 'POST', body: JSON.stringify({ email, password }),
    })
    apiClient.setToken(result.token)
    localStorage.setItem(USER_KEY, JSON.stringify(result.user))
    setToken(result.token)
    setUser(result.user)
  }, [])

  const logout = useCallback(async () => {
    if (apiClient.getToken()) {
      try {
        const controller = new AbortController()
        const timeout = window.setTimeout(() => controller.abort(), 5000)
        try { await apiClient.request<void>('/logout', { method: 'POST', signal: controller.signal }) }
        finally { window.clearTimeout(timeout) }
      } catch { /* Clear the local session even if the API is unavailable. */ }
    }
    clearSession()
  }, [clearSession])

  useEffect(() => {
    let active = true
    apiClient.setUnauthorizedHandler(() => { if (active) clearSession() })
    const existingToken = apiClient.getToken()
    if (existingToken) {
      void apiClient.request<{ user: AuthUser }>('/me').then((result) => {
        if (!active) return
        setUser(result.user)
        localStorage.setItem(USER_KEY, JSON.stringify(result.user))
        setToken(apiClient.getToken())
        setLoading(false)
      }).catch(() => {
        if (active) clearSession()
      })
    }
    return () => {
      active = false
      apiClient.setUnauthorizedHandler(null)
    }
  }, [clearSession])

  const value = useMemo(() => ({ token, user, isAuthenticated: Boolean(token), loading, login, logout }), [token, user, loading, login, logout])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
