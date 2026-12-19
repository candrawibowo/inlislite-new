import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'
import type { LibraryLocationGroup } from './publicReadOnLocationService'

export interface GuestbookOptions {
  libraries: LibraryLocationGroup[]
  tujuan_individu: string[]
  tujuan_rombongan: string[]
  profesi: string[]
  pendidikan: string[]
}

export interface GuestbookStats {
  anggota_today: number
  non_anggota_today: number
  rombongan_today: number
  total_today: number
  recent: Array<{
    id: number
    member_no: string | null
    no_pengunjung: string | null
    visitor_name: string
    visitor_type: string
    purpose: string | null
    visited_at: string | null
  }>
}

export interface GuestbookMemberCheck {
  member_no: string
  fullname: string
  photo_url: string | null
  gender: string | null
  address: string | null
  status_id: number | null
}

export interface GuestbookSubmitResult {
  id: number
  tab: 'anggota' | 'non_anggota' | 'rombongan'
  visitor_name: string
  member_no?: string | null
  no_pengunjung?: string | null
  asal_instansi?: string | null
  count_personel?: number
  purpose?: string | null
  visited_at: string | null
  stats: Omit<GuestbookStats, 'recent'>
}

export function fetchGuestbookOptions() {
  return apiRequest<ApiSuccess<GuestbookOptions>>('/public/guestbook/options')
}

export function fetchGuestbookStats(location?: string) {
  const qs = location ? `?location=${encodeURIComponent(location)}` : ''
  return apiRequest<ApiSuccess<GuestbookStats>>(`/public/guestbook/stats${qs}`)
}

export function checkGuestbookMember(memberNo: string) {
  return apiRequest<ApiSuccess<GuestbookMemberCheck>>('/public/guestbook/check-member', {
    method: 'POST',
    body: JSON.stringify({ member_no: memberNo }),
  })
}

export function submitPublicGuestbook(payload: Record<string, unknown>) {
  return apiRequest<ApiSuccess<GuestbookSubmitResult>>('/public/guestbook/submit', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}
