import { apiRequest } from './apiClient'
import type { ApiPaginated, ApiSuccess, MemberItem } from '@/types/api'

export interface MemberQuery {
  page?: number
  per_page?: number
  search?: string
  status?: string
}

export interface CreateMemberPayload {
  fullname: string
  identity_no: string
  email?: string
  phone?: string
  address?: string
  max_quota?: number
  duration_months?: number
}

export const memberService = {
  list(params: MemberQuery = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    if (params.status) query.set('status', params.status)
    const qs = query.toString()
    return apiRequest<ApiPaginated<MemberItem>>(`/members${qs ? `?${qs}` : ''}`)
  },
  create(payload: CreateMemberPayload) {
    return apiRequest<ApiSuccess<MemberItem>>('/members', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  extend(id: number, extendMonths = 12) {
    return apiRequest<ApiSuccess<MemberItem>>(`/members/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ extend_months: extendMonths }),
    })
  },
  clearSuspend(id: number) {
    return apiRequest<ApiSuccess<MemberItem>>(`/members/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ clear_suspend: true }),
    })
  },
}
