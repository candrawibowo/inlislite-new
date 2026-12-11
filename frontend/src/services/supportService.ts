import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface ReadOnLocationItem {
  id: number
  barcode: string | null
  title: string | null
  member_no: string | null
  location: string
  read_at: string | null
  returned_at: string | null
  is_active: boolean
}

export interface LockerItem {
  id: number
  code: string
  name: string
  status: 'AVAILABLE' | 'OCCUPIED' | 'MAINTENANCE'
  active_transaction: null | {
    id: number
    member_no: string
    member_name: string
    checked_in_at: string | null
  }
}

export interface DepositItem {
  id: number
  letter_no: string
  thank_you_letter_no: string
  publisher_name: string
  title: string
  author: string | null
  isbn: string | null
  deposit_type: 'KARYA_CETAK' | 'KARYA_REKAM'
  copies: number
  received_at: string | null
  notes: string | null
}

export interface SurveyItem {
  id: number
  title: string
  description: string | null
  is_active: boolean
  responses_count: number
  average_rating: number
  recent_responses: Array<{
    id: number
    respondent_name: string
    rating: number
    comment: string | null
    date: string | null
  }>
}

export interface ReportOverviewResponse {
  domain: string
  summary: {
    members: { total: number; active: number; suspended: number }
    catalogs: { total: number; ready_opac: number; cataloging: number; draft: number; quarantine: number }
    collections: { total: number; available: number; loaned: number }
    circulation: {
      total_loans: number
      active_loans: number
      returned_loans: number
      total_violations: number
      total_fines: number
    }
    services: {
      read_on_location_total: number
      locker_transactions_total: number
      deposits_total: number
    }
  }
  rows: Array<Record<string, unknown>>
}

export interface SettingItem {
  id: number
  group: string
  key: string
  value: string | null
  label: string
}

export const supportService = {
  listReadOnLocation() {
    return apiRequest<ApiSuccess<ReadOnLocationItem[]>>('/read-on-location')
  },
  scanReadOnLocation(payload: { barcode: string; mode: 'in' | 'out'; member_no?: string; location?: string }) {
    return apiRequest<ApiSuccess<{ id: number; barcode: string }>>('/read-on-location/scan', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  listLockers() {
    return apiRequest<ApiSuccess<LockerItem[]>>('/lockers')
  },
  lockerTransaction(payload: { locker_id: number; action: 'checkin' | 'checkout'; member_no?: string }) {
    return apiRequest<ApiSuccess<{ locker_code: string }>>('/lockers/transactions', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  listDeposits() {
    return apiRequest<ApiSuccess<DepositItem[]>>('/deposits')
  },
  createDeposit(payload: {
    publisher_name: string
    title: string
    author?: string
    isbn?: string
    deposit_type: 'KARYA_CETAK' | 'KARYA_REKAM'
    copies?: number
  }) {
    return apiRequest<ApiSuccess<{ letter_no: string; thank_you_letter_no: string }>>('/deposits', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  listSurveys() {
    return apiRequest<ApiSuccess<SurveyItem[]>>('/surveys')
  },
  submitSurveyResponse(id: number, payload: { respondent_name?: string; rating: number; comment?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/surveys/${id}/responses`, {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  getReport(domain = 'circulation', from?: string, to?: string) {
    const params = new URLSearchParams({ domain })
    if (from) params.set('from', from)
    if (to) params.set('to', to)
    return apiRequest<ApiSuccess<ReportOverviewResponse>>(`/reports?${params.toString()}`)
  },
  getLegacyDbStatus() {
    return apiRequest<
      ApiSuccess<{
        connected: boolean
        host: string
        database: string
        error?: string
        tables: Record<string, number | null>
      }>
    >('/settings/legacy-db-status')
  },
  listSettings() {
    return apiRequest<ApiSuccess<Record<string, SettingItem[]>>>('/settings')
  },
  updateSettings(group: string, settings: Array<{ key: string; value: string | null }>) {
    return apiRequest<ApiSuccess<{ group: string }>>(`/settings/${encodeURIComponent(group)}`, {
      method: 'PUT',
      body: JSON.stringify({ settings }),
    })
  },
}
