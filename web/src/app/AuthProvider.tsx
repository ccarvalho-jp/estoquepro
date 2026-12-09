import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react'
import { apiClient } from '../api/client'

export interface AuthUser {
  id: number
  name: string
  email: string
  role: string
}

interface AuthContextValue {
  token: string | null
  user: AuthUser | null
  isAuthenticated: boolean
  login: (token: string, user: AuthUser) => void
  logout: () => void
}

const USER_KEY = 'estoque_user'
const AuthContext = createContext<AuthContextValue | null>(null)

function readUser(): AuthUser | null {
  const value = localStorage.getItem(USER_KEY)
  if (!value) return null
  try { return JSON.parse(value) as AuthUser } catch { return null }
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [token, setToken] = useState<string | null>(() => apiClient.getToken())
  const [user, setUser] = useState<AuthUser | null>(readUser)
  const logout = useCallback(() => {
    apiClient.clearToken()
    localStorage.removeItem(USER_KEY)
    setToken(null)
    setUser(null)
  }, [])
  const login = useCallback((nextToken: string, nextUser: AuthUser) => {
    apiClient.setToken(nextToken)
    localStorage.setItem(USER_KEY, JSON.stringify(nextUser))
    setToken(nextToken)
    setUser(nextUser)
  }, [])

  useEffect(() => {
    apiClient.setUnauthorizedHandler(logout)
    return () => apiClient.setUnauthorizedHandler(null)
  }, [logout])

  const value = useMemo(() => ({ token, user, isAuthenticated: Boolean(token), login, logout }), [token, user, login, logout])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext)
  if (!context) throw new Error('useAuth must be used within an AuthProvider')
  return context
}
