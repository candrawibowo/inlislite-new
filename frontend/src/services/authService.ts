import { apiRequest } from './apiClient'
import type { ApiPaginated, ApiSuccess, AuthUser } from '@/types/api'

export interface LoginPayload {
  email: string
  password: string
}

export interface LoginResponse {
  token: string
  token_type: string
  user: AuthUser
}

export interface MyAuditLogItem {
  id: number
  action: string
  resource: string | null
  resource_id: string | null
  ip_address: string | null
  payload: Record<string, unknown> | null
  created_at: string | null
}

export const authService = {
  login(payload: LoginPayload) {
    return apiRequest<ApiSuccess<LoginResponse>>('/auth/login', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  me() {
    return apiRequest<ApiSuccess<AuthUser>>('/auth/me')
  },
  logout() {
    return apiRequest<ApiSuccess<null>>('/auth/logout', { method: 'POST' })
  },
  changePassword(payload: {
    current_password: string
    new_password: string
    new_password_confirmation: string
  }) {
    return apiRequest<ApiSuccess<null>>('/auth/change-password', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  myLogs(params: { page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<ApiPaginated<MyAuditLogItem>>(`/auth/my-logs${qs ? `?${qs}` : ''}`)
  },
}
