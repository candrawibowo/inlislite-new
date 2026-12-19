import { apiRequest } from './apiClient'
import type { ApiPaginated, ApiSuccess } from '@/types/api'

const MEMBER_TOKEN_KEY = 'inlislite_member_portal_token_v1'

export function getMemberToken(): string | null {
  return localStorage.getItem(MEMBER_TOKEN_KEY)
}

export function setMemberToken(token: string | null): void {
  if (token) {
    localStorage.setItem(MEMBER_TOKEN_KEY, token)
  } else {
    localStorage.removeItem(MEMBER_TOKEN_KEY)
  }
}

function memberHeaders(): Record<string, string> {
  const token = getMemberToken()
  return token ? { 'X-Member-Token': token } : {}
}

export interface MemberPortalProfile {
  id: number
  member_no: string
  fullname: string
  email: string | null
  phone: string | null
  address: string | null
  photo_url: string | null
  status_id: number | null
  register_date: string | null
  end_date: string | null
  max_loan_quota: number | null
}

export interface MemberPortalDashboard {
  member: MemberPortalProfile
  counts: {
    active_loans: number
    returned_loans: number
    read_on_location: number
    violations: number
    bookings_active: number
    visits: number
  }
  monthly_stats: Array<{
    month: string
    ym: string
    loans: number
    visits: number
  }>
}

export interface MemberLoanRow {
  id: number
  loan_no: string
  barcode: string
  title: string
  author: string | null
  call_number: string | null
  loan_date: string | null
  due_date: string | null
  actual_return: string | null
  late_days: number | null
  loan_status: string | null
}

export function memberPortalLogin(memberNo: string, password: string) {
  return apiRequest<ApiSuccess<{ token: string; member: MemberPortalProfile }>>(
    '/public/member-portal/login',
    {
      method: 'POST',
      body: JSON.stringify({ member_no: memberNo, password }),
    },
  )
}

export function memberPortalActivatePassword(payload: {
  member_no: string
  identity_or_email: string
  new_password: string
}) {
  return apiRequest<ApiSuccess<{ token: string; member: MemberPortalProfile }>>(
    '/public/member-portal/activate-password',
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}

export function memberPortalForgotLookup(payload: { identity_or_email: string }) {
  return apiRequest<ApiSuccess<{ member_no_hint: string }>>(
    '/public/member-portal/forgot-lookup',
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}

export function memberPortalChangePassword(currentPassword: string, newPassword: string) {
  return apiRequest<ApiSuccess<null>>('/public/member-portal/change-password', {
    method: 'POST',
    headers: memberHeaders(),
    body: JSON.stringify({ current_password: currentPassword, new_password: newPassword }),
  })
}

export function fetchMemberPortalDashboard() {
  return apiRequest<ApiSuccess<MemberPortalDashboard>>('/public/member-portal/dashboard', {
    headers: memberHeaders(),
  })
}

export function fetchMemberPortalLoans(mode: 'active' | 'returned', page = 1) {
  return apiRequest<ApiPaginated<MemberLoanRow>>(
    `/public/member-portal/loans?mode=${mode}&page=${page}&per_page=10`,
    { headers: memberHeaders() },
  )
}

export function renewMemberPortalLoan(itemId: number) {
  return apiRequest<ApiSuccess<{ id: number; due_date: string }>>(
    `/public/member-portal/loans/${itemId}/renew`,
    {
      method: 'POST',
      headers: memberHeaders(),
    },
  )
}

export function fetchMemberPortalList<T = Record<string, unknown>>(
  endpoint:
    | 'violations'
    | 'bookings'
    | 'read-on-location'
    | 'visits'
    | 'donations'
    | 'lockers'
    | 'favorites'
    | 'proposals',
  page = 1,
) {
  return apiRequest<ApiPaginated<T>>(
    `/public/member-portal/${endpoint}?page=${page}&per_page=10`,
    { headers: memberHeaders() },
  )
}

export function fetchMemberPortalProfile() {
  return apiRequest<ApiSuccess<MemberPortalProfile & Record<string, unknown>>>(
    '/public/member-portal/profile',
    { headers: memberHeaders() },
  )
}

export function fetchMemberPortalRenewals(type: 'circulation' | 'membership', page = 1) {
  return apiRequest<ApiPaginated<Record<string, unknown>>>(
    `/public/member-portal/renewals?type=${type}&page=${page}&per_page=10`,
    { headers: memberHeaders() },
  )
}

export function removeMemberPortalFavorite(id: number) {
  return apiRequest<ApiSuccess<null>>(`/public/member-portal/favorites/${id}`, {
    method: 'DELETE',
    headers: memberHeaders(),
  })
}

export function createMemberPortalProposal(payload: {
  worksheet_name: string
  title: string
  author?: string
  publisher?: string
  publish_location?: string
  publish_year?: string
  comments?: string
}) {
  return apiRequest<ApiSuccess<{ id: number }>>('/public/member-portal/proposals', {
    method: 'POST',
    headers: memberHeaders(),
    body: JSON.stringify(payload),
  })
}

export function deleteMemberPortalProposal(id: number) {
  return apiRequest<ApiSuccess<null>>(`/public/member-portal/proposals/${id}`, {
    method: 'DELETE',
    headers: memberHeaders(),
  })
}
