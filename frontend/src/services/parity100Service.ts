import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface MasterRefItem {
  id: number
  category: string
  code: string
  name: string
  meta: Record<string, unknown>
  is_active: boolean
}

export interface TransferItem {
  id: number
  transfer_code: string
  barcode: string | null
  title: string | null
  from_location: string
  to_location: string
  status: 'IN_TRANSIT' | 'RECEIVED' | 'CANCELLED'
  sent_by: string | null
  sent_at: string | null
  received_by: string | null
  received_at: string | null
  notes: string | null
}

export interface SearchHistoryItem {
  id: number
  channel: string
  mode: string
  query_text: string
  result_count: number
  ip_address: string | null
  searched_at: string | null
}

export interface SmsLogItem {
  id: number
  recipient_phone: string
  member_no: string | null
  category: string
  message: string
  status: string
  sent_at: string | null
}

export interface BackupFileItem {
  name: string
  size_kb: number
  created_at: string
}

export const parity100Service = {
  listMasters(category: string) {
    return apiRequest<ApiSuccess<{ category: string; categories: string[]; items: MasterRefItem[] }>>(
      `/masters/${encodeURIComponent(category)}`,
    )
  },
  createMaster(category: string, payload: { code: string; name: string; meta?: Record<string, unknown> }) {
    return apiRequest<ApiSuccess<{ id: number; code: string }>>(`/masters/${encodeURIComponent(category)}`, {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  deleteMaster(category: string, id: number) {
    return apiRequest<ApiSuccess<null>>(`/masters/${encodeURIComponent(category)}/${id}`, {
      method: 'DELETE',
    })
  },
  listTransfers() {
    return apiRequest<ApiSuccess<TransferItem[]>>('/transfers')
  },
  createTransfer(payload: { barcode: string; from_location: string; to_location: string; notes?: string }) {
    return apiRequest<ApiSuccess<{ id: number; transfer_code: string }>>('/transfers', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  receiveTransfer(id: number) {
    return apiRequest<ApiSuccess<{ id: number; status: string }>>(`/transfers/${id}/receive`, {
      method: 'POST',
    })
  },
  listSearchHistories(channel?: string) {
    const qs = channel ? `?channel=${encodeURIComponent(channel)}` : ''
    return apiRequest<ApiSuccess<SearchHistoryItem[]>>(`/analytics/search-histories${qs}`)
  },
  listSmsLogs() {
    return apiRequest<ApiSuccess<SmsLogItem[]>>('/sms/logs')
  },
  sendSms(payload: { recipient_phone: string; member_no?: string; message: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/sms/send', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  queueOverdueSms() {
    return apiRequest<ApiSuccess<{ queued: number }>>('/sms/queue-overdue', { method: 'POST' })
  },
  listBackups() {
    return apiRequest<ApiSuccess<BackupFileItem[]>>('/admin/utilities/backups')
  },
  createBackup() {
    return apiRequest<ApiSuccess<{ file: string }>>('/admin/utilities/backup', { method: 'POST' })
  },
  triggerReindex() {
    return apiRequest<ApiSuccess<{ indexed_count: number; indexed_at: string }>>('/admin/utilities/reindex', {
      method: 'POST',
    })
  },
  getCatalogCardPrint(id: number) {
    return apiRequest<ApiSuccess<Record<string, unknown>>>(`/print/catalog-card/${id}`)
  },
}
