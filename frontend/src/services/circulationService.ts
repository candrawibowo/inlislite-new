import { apiRequest } from './apiClient'
import type {
  ApiSuccess,
  CollectionCheck,
  DashboardSummary,
  MemberEligibility,
  ReturnPreviewResponse,
} from '@/types/api'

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
  previewReturn(barcodes: string[]) {
    return apiRequest<ApiSuccess<ReturnPreviewResponse>>('/circulation/returns/preview', {
      method: 'POST',
      body: JSON.stringify({ barcodes }),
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
  ) {
    return apiRequest<ApiSuccess<{ total_returned: number; returned_at: string }>>(
      '/circulation/returns/commit',
      {
        method: 'POST',
        body: JSON.stringify({ items }),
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
