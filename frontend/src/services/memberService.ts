import { apiRequest } from './apiClient'
import type { ApiPaginated, ApiSuccess, MemberItem } from '@/types/api'

export interface MemberQuery {
  page?: number
  per_page?: number
  search?: string
  status?: string
}

export interface CreateMemberPayload {
  member_no?: string
  identity_type?: string
  identity_no: string
  fullname: string
  place_of_birth?: string
  date_of_birth?: string
  address?: string
  province?: string
  city?: string
  address_now?: string
  province_now?: string
  city_now?: string
  phone?: string
  home_phone?: string
  gender?: string
  education_level?: string
  job_name?: string
  email?: string
  mother_name?: string
  institution_name?: string
  institution_address?: string
  institution_phone?: string
  emergency_name?: string
  emergency_address?: string
  emergency_phone?: string
  emergency_relation?: string
  jenis_anggota_id?: number
  marital_status?: string
  religion?: string
  unit_kerja?: string
  register_date?: string
  end_date?: string
  status_id?: number
  notes?: string
  registration_fee?: number
  is_paid?: boolean
  loan_locations?: string[]
  loan_collection_types?: string[]
  max_quota?: number
  duration_months?: number
}

export interface MemberRenewalItem {
  id: number
  member_no: string
  fullname: string
  register_date: string | null
  end_date: string | null
  status_id: number
  status_label: string
  fee: number
  is_paid: boolean
  updated_at: string | null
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
  listRenewals(params: { page?: number; per_page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<ApiPaginated<MemberRenewalItem>>(`/members/renewals${qs ? `?${qs}` : ''}`)
  },
  batchAction(payload: { action: 'activate' | 'suspend' | 'extend'; member_ids: number[]; extend_months?: number }) {
    return apiRequest<ApiSuccess<{ affected: number }>>('/members/batch-action', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  get(id: number) {
    return apiRequest<ApiSuccess<Record<string, unknown>>>(`/members/${id}`)
  },
  update(id: number, payload: Record<string, unknown>) {
    return apiRequest<ApiSuccess<Record<string, unknown>>>(`/members/${id}`, {
      method: 'PATCH',
      body: JSON.stringify(payload),
    })
  },
  resetPassword(id: number) {
    return apiRequest<ApiSuccess<{ password_reset: boolean }>>(`/members/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ reset_password: true }),
    })
  },
  remove(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/members/${id}`, {
      method: 'DELETE',
    })
  },
  listProvinces() {
    return apiRequest<ApiSuccess<Array<{ code: string; name: string }>>>('/public/regions/provinces')
  },
  listRegencies(provinceCode: string) {
    return apiRequest<ApiSuccess<Array<{ code: string; name: string }>>>(
      `/public/regions/regencies/${encodeURIComponent(provinceCode)}`
    )
  },
}
