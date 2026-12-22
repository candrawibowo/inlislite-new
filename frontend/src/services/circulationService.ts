import { apiRequest } from './apiClient'
import type {
  ApiPaginated,
  ApiSuccess,
  CollectionCheck,
  DashboardSummary,
  MemberEligibility,
  ReturnPreviewResponse,
} from '@/types/api'

export interface CirculationLoanItemRow {
  id: number
  loan_id: string
  member_no: string | null
  member_name: string | null
  barcode: string | null
  title: string | null
  author: string | null
  publisher: string | null
  location_library: string | null
  loan_date: string | null
  due_date: string | null
  actual_return: string | null
  late_days: number
  extend_count: number
  status: string
}

export interface ViolationRow {
  id: number
  loan_id: string
  member_no: string | null
  member_name: string | null
  barcode: string | null
  title: string | null
  violation_type: string
  fine_amount: number
  suspend_days: number
  paid: boolean
  notes: string | null
  created_at: string | null
}

export const circulationService = {
  dashboardSummary() {
    return apiRequest<ApiSuccess<DashboardSummary>>('/dashboard/summary')
  },
  checkMemberEligibility(memberNo: string) {
    return apiRequest<ApiSuccess<MemberEligibility>>(
      `/circulation/members/${encodeURIComponent(memberNo)}/eligibility`,
    )
  },
  checkCollection(barcode: string) {
    return apiRequest<ApiSuccess<CollectionCheck>>(
      `/circulation/collections/${encodeURIComponent(barcode)}/check`,
    )
  },
  createLoan(memberNo: string, barcodes: string[]) {
    return apiRequest<ApiSuccess<{ loan_id: string; items: Array<{ barcode: string; title: string; due_date: string }> }>>(
      '/circulation/loans',
      {
        method: 'POST',
        body: JSON.stringify({ member_no: memberNo, barcodes }),
      },
    )
  },
  createLoanContinues(payload: { member_no: string; barcodes: string[]; loan_date?: string; due_date?: string }) {
    return apiRequest<ApiSuccess<{ loan_id: string; items: Array<{ barcode: string; title: string; due_date: string }> }>>(
      '/circulation/loans/continues',
      {
        method: 'POST',
        body: JSON.stringify(payload),
      },
    )
  },
  listLoans(params: { page?: number; per_page?: number; status?: 'Loan' | 'Return'; search?: string; criteria?: string; extended_only?: boolean } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.status) query.set('status', params.status)
    if (params.search) query.set('search', params.search)
    if (params.criteria) query.set('criteria', params.criteria)
    if (params.extended_only) query.set('extended_only', '1')
    const qs = query.toString()
    return apiRequest<ApiPaginated<CirculationLoanItemRow>>(`/circulation/loans${qs ? `?${qs}` : ''}`)
  },
  deleteLoanItem(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/circulation/loans/${id}`, { method: 'DELETE' })
  },
  createViolation(payload: {
    loan_id?: string
    member_no: string
    barcode: string
    violation_type_id: 1 | 2
    fine_amount?: number
    suspend_days?: number
    paid?: boolean
    notes?: string
  }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/circulation/violations', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  deleteBooking(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/circulation/bookings/${id}`, { method: 'DELETE' })
  },
  getStockOpnameDetail(id: number) {
    return apiRequest<
      ApiSuccess<{
        session: { id: number; session_code: string; name: string; status: string; started_at: string | null }
        scanned_items: Array<{ id: number; checked_at: string | null; barcode: string | null; no_induk: string | null; title: string | null; author: string | null; location: string | null; status: string | null; condition: string }>
        unscanned_items: Array<{ id: number; barcode: string | null; no_induk: string | null; title: string | null; author: string | null; location: string | null; status: string | null }>
      }>
    >(`/circulation/stock-opname/sessions/${id}/detail`)
  },
  deleteStockOpname(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/circulation/stock-opname/sessions/${id}`, { method: 'DELETE' })
  },
  verifyShipmentByBarcode(barcode: string) {
    return apiRequest<ApiSuccess<{ barcode: string; title: string; status: string }>>('/circulation/shipments/verify-barcode', {
      method: 'POST',
      body: JSON.stringify({ barcode }),
    })
  },
  listViolations(params: { page?: number; per_page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<ApiPaginated<ViolationRow>>(`/circulation/violations${qs ? `?${qs}` : ''}`)
  },
  payViolation(id: number) {
    return apiRequest<ApiSuccess<{ id: number; paid: boolean }>>(`/circulation/violations/${id}/pay`, { method: 'POST' })
  },
  deleteViolation(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/circulation/violations/${id}`, { method: 'DELETE' })
  },
  previewReturn(barcodes: string[], returnDate?: string) {
    return apiRequest<ApiSuccess<ReturnPreviewResponse>>('/circulation/returns/preview', {
      method: 'POST',
      body: JSON.stringify({
        barcodes,
        ...(returnDate ? { return_date: returnDate } : {}),
      }),
    })
  },
  commitReturn(
    items: Array<{
      barcode: string
      fine_amount?: number
      suspend_days?: number
      paid?: boolean
      notes?: string
    }>,
    returnDate?: string,
  ) {
    return apiRequest<ApiSuccess<{ total_returned: number; returned_at: string }>>(
      '/circulation/returns/commit',
      {
        method: 'POST',
        body: JSON.stringify({
          items,
          ...(returnDate ? { return_date: returnDate } : {}),
        }),
      },
    )
  },
  renewLoan(barcode: string, extendDays = 7) {
    return apiRequest<ApiSuccess<{ barcode: string; title: string; new_due_date: string }>>(
      '/circulation/renewals',
      {
        method: 'POST',
        body: JSON.stringify({ barcode, extend_days: extendDays }),
      },
    )
  },
  listBookings() {
    return apiRequest<
      ApiSuccess<
        Array<{
          id: number
          member_no: string | null
          member_name: string | null
          barcode: string | null
          title: string | null
          publisher?: string | null
          location_name?: string | null
          booked_at: string | null
          expires_at: string | null
          status: string
        }>
      >
    >('/circulation/bookings')
  },
  fulfillBooking(id: number) {
    return apiRequest<ApiSuccess<{ loan_id: string }>>(`/circulation/bookings/${id}/fulfill`, {
      method: 'POST',
    })
  },
  listStockOpnames() {
    return apiRequest<
      ApiSuccess<
        Array<{
          id: number
          session_code: string
          name: string
          status: 'OPEN' | 'CLOSED'
          started_at: string | null
          scanned_count: number
          total_collections: number
          missing_count: number
        }>
      >
    >('/circulation/stock-opname/sessions')
  },
  createStockOpname(name: string) {
    return apiRequest<ApiSuccess<{ id: number; session_code: string }>>('/circulation/stock-opname/sessions', {
      method: 'POST',
      body: JSON.stringify({ name }),
    })
  },
  scanStockOpname(sessionId: number, barcode: string, condition: 'BAIK' | 'RUSAK' = 'BAIK') {
    return apiRequest<ApiSuccess<{ barcode: string; title: string; scanned_total: number }>>(
      `/circulation/stock-opname/sessions/${sessionId}/scan`,
      {
        method: 'POST',
        body: JSON.stringify({ barcode, condition }),
      },
    )
  },
  closeStockOpname(sessionId: number) {
    return apiRequest<ApiSuccess<{ id: number; status: string }>>(
      `/circulation/stock-opname/sessions/${sessionId}/close`,
      { method: 'POST' },
    )
  },
}
