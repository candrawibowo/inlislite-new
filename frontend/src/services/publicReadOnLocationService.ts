import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface LibraryLocationGroup {
  name: string
  locations: string[]
}

export interface ReadOnLocationStats {
  eksemplar_today: number
  judul_today: number
  recent: Array<{
    id: number
    barcode: string
    title: string
    visitor_name: string | null
    member_no: string | null
    read_at: string | null
  }>
}

export interface KioskMemberCheck {
  member_no: string
  fullname: string
  photo_url: string | null
  status_id: number | null
  end_date: string | null
}

export interface ReadOnLocationScanResult {
  id: number
  barcode: string
  title: string
  author: string | null
  call_number: string | null
  visitor_name: string | null
  member_no: string | null
  read_at: string | null
  eksemplar_today: number
  judul_today: number
}

export function fetchPublicLocations() {
  return apiRequest<ApiSuccess<{ libraries: LibraryLocationGroup[] }>>(
    '/public/read-on-location/locations',
  )
}

export function fetchReadOnLocationStats(params: {
  location_library?: string
  location?: string
}) {
  const qs = new URLSearchParams()
  if (params.location_library) qs.set('location_library', params.location_library)
  if (params.location) qs.set('location', params.location)
  const suffix = qs.toString() ? `?${qs.toString()}` : ''
  return apiRequest<ApiSuccess<ReadOnLocationStats>>(`/public/read-on-location/stats${suffix}`)
}

export function checkKioskMember(memberNo: string) {
  return apiRequest<ApiSuccess<KioskMemberCheck>>('/public/read-on-location/check-member', {
    method: 'POST',
    body: JSON.stringify({ member_no: memberNo }),
  })
}

export function scanPublicReadOnLocation(payload: {
  barcode: string
  is_member: boolean
  member_no?: string | null
  location_library: string
  location: string
}) {
  return apiRequest<ApiSuccess<ReadOnLocationScanResult>>('/public/read-on-location/scan', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}
