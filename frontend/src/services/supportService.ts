import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface ReadOnLocationItem {
  id: number
  barcode: string | null
  title: string | null
  media_name?: string | null
  member_no: string | null
  member_name?: string | null
  no_pengunjung?: string | null
  visitor_name?: string | null
  location: string
  location_library?: string | null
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
  listReadOnLocation(params?: {
    tab?: 'anggota' | 'nonanggota' | 'returned'
    page?: number
    per_page?: number
    all?: boolean
    tgl_kembali?: string
    barcode?: string
    member_no?: string
    member_name?: string
    no_pengunjung?: string
    visitor_name?: string
    title?: string
    media_name?: string
    location_library?: string
    location_name?: string
  }) {
    const qs = new URLSearchParams()
    if (params) {
      Object.entries(params).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') {
          qs.set(k, v === true ? '1' : String(v))
        }
      })
    }
    const queryStr = qs.toString()
    return apiRequest<
      ApiSuccess<ReadOnLocationItem[]> & {
        meta?: { page: number; per_page: number; total: number; total_pages: number }
      }
    >(`/read-on-location${queryStr ? `?${queryStr}` : ''}`)
  },
  scanReadOnLocation(payload: {
    barcode: string
    mode: 'in' | 'out'
    member_no?: string
    no_pengunjung?: string
    visitor_name?: string
    location?: string
    location_library?: string
  }) {
    return apiRequest<ApiSuccess<{ id?: number; barcode: string; title?: string }>>('/read-on-location/scan', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  deleteReadOnLocation(id: number) {
    return apiRequest<ApiSuccess<null>>(`/read-on-location/${id}`, {
      method: 'DELETE',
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
  getReportFilterOptions() {
    return apiRequest<ApiSuccess<Record<string, Array<{ value: string; label: string }>>>>('/reports/filter-options')
  },
  runReport(params: {
    group: string
    report: string
    mode: 'frequency' | 'detail'
    periode: 'harian' | 'bulanan' | 'tahunan'
    from_date?: string
    to_date?: string
    from_month?: number
    from_year?: number
    to_month?: number
    to_year?: number
    from_year_only?: number
    to_year_only?: number
    rank?: number
    criteria?: Array<{ key: string; value: string; value_to?: string; operator?: string }>
    flags?: Record<string, string | boolean>
    page?: number
    per_page?: number
    all?: boolean
  }) {
    const qs = new URLSearchParams({
      group: params.group,
      report: params.report,
      mode: params.mode,
      periode: params.periode,
      page: String(params.page ?? 1),
      per_page: String(params.per_page ?? 10),
    })
    if (params.from_date) qs.set('from_date', params.from_date)
    if (params.to_date) qs.set('to_date', params.to_date)
    if (params.from_month) qs.set('from_month', String(params.from_month))
    if (params.from_year) qs.set('from_year', String(params.from_year))
    if (params.to_month) qs.set('to_month', String(params.to_month))
    if (params.to_year) qs.set('to_year', String(params.to_year))
    if (params.from_year_only) qs.set('from_year_only', String(params.from_year_only))
    if (params.to_year_only) qs.set('to_year_only', String(params.to_year_only))
    if (params.rank) qs.set('rank', String(params.rank))
    if (params.criteria && params.criteria.length > 0) qs.set('criteria', JSON.stringify(params.criteria))
    if (params.flags && Object.keys(params.flags).length > 0) qs.set('flags', JSON.stringify(params.flags))
    if (params.all) qs.set('all', '1')

    return apiRequest<
      ApiSuccess<{
        title: string
        mode: 'frequency' | 'detail'
        columns: Array<{ key: string; label: string; align?: 'left' | 'right' | 'center' }>
        rows: Array<Record<string, string | number>>
        totals?: Record<string, number>
        meta: { current_page: number; per_page: number; total: number; last_page: number }
      }>
    >(`/reports/run?${qs.toString()}`)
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
