import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService, type LoginPayload } from '@/services/authService'
import { getStoredToken, setStoredToken } from '@/services/apiClient'
import type { AuthUser } from '@/types/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const token = ref<string | null>(getStoredToken())
  const isInitialized = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))

  async function initialize(): Promise<void> {
    if (isInitialized.value) return
    if (token.value) {
      try {
        const res = await authService.me()
        user.value = res.data
      } catch {
        token.value = null
        user.value = null
        setStoredToken(null)
      }
    }
    isInitialized.value = true
  }

  async function login(payload: LoginPayload): Promise<void> {
    const res = await authService.login(payload)
    token.value = res.data.token
    user.value = res.data.user
    setStoredToken(res.data.token)
  }

  async function logout(): Promise<void> {
    try {
      if (token.value) {
        await authService.logout()
      }
    } finally {
      token.value = null
      user.value = null
      setStoredToken(null)
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    isInitialized,
    initialize,
    login,
    logout,
  }
})
