import { useQueryClient } from '@tanstack/react-query'
import { createContext, useContext, useEffect, useState } from 'react'
import { api, getToken, setToken } from '../api/client'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)
  const queryClient = useQueryClient()

  useEffect(() => {
    if (!getToken()) {
      setLoading(false)
      return
    }
    api('/auth/me')
      .then((d) => setUser(d.user))
      .catch(() => setToken(null))
      .finally(() => setLoading(false))
  }, [])

  const login = async (username, password) => {
    const d = await api('/auth/login', { method: 'POST', body: { username, password } })
    setToken(d.token)
    setUser(d.user)
  }

  const logout = async () => {
    try { await api('/auth/logout', { method: 'POST' }) } catch { /* ignore */ }
    setToken(null)
    setUser(null)
    queryClient.clear() // no cached data (e.g. crew phone/licence) survives into the next user's session
  }

  /** Replace the signed-in user (e.g. after the forced password change clears `mustChangePassword`). */
  const updateUser = (next) => setUser(next)

  const hasRole = (...codes) => codes.some((c) => user?.roles?.includes(c))
  /** Effective permissions from the server (APR-0018: role defaults + per-user changes). Only hides UI; the API decides. */
  const can = (...codes) => codes.some((c) => user?.permissions?.includes(c))

  return (
    <AuthContext.Provider value={{ user, loading, login, logout, hasRole, can, updateUser }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  return useContext(AuthContext)
}
