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
  user_id?: string | null
  jenis_bahan?: string | null
  bahasa?: string | null
  bentuk_karya?: string | null
  target_pembaca?: string | null
  search_url?: string | null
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
  updateMaster(
    category: string,
    id: number,
    payload: { code: string; name: string; meta?: Record<string, unknown>; is_active?: boolean },
  ) {
    return apiRequest<ApiSuccess<{ id: number; code: string }>>(
      `/masters/${encodeURIComponent(category)}/${id}`,
      {
        method: 'PUT',
        body: JSON.stringify(payload),
      },
    )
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
  listSearchHistories(
    paramsOrChannel?:
      | string
      | {
          channel?: string
          mode?: string
          page?: number
          per_page?: number
          all?: boolean
          waktu?: string
          user_id?: string
          ip?: string
          keyword?: string
          jenis_bahan?: string
          bahasa?: string
          bentuk_karya?: string
          target_pembaca?: string
        }
  ) {
    const p = typeof paramsOrChannel === 'string' ? { channel: paramsOrChannel } : (paramsOrChannel ?? {})
    const qs = new URLSearchParams()
    if (p.channel) qs.set('channel', p.channel)
    if (p.mode) qs.set('mode', p.mode)
    if (p.page) qs.set('page', String(p.page))
    if (p.per_page) qs.set('per_page', String(p.per_page))
    if (p.all) qs.set('all', '1')
    if (p.waktu) qs.set('waktu', p.waktu)
    if (p.user_id) qs.set('user_id', p.user_id)
    if (p.ip) qs.set('ip', p.ip)
    if (p.keyword) qs.set('keyword', p.keyword)
    if (p.jenis_bahan) qs.set('jenis_bahan', p.jenis_bahan)
    if (p.bahasa) qs.set('bahasa', p.bahasa)
    if (p.bentuk_karya) qs.set('bentuk_karya', p.bentuk_karya)
    if (p.target_pembaca) qs.set('target_pembaca', p.target_pembaca)
    const queryStr = qs.toString()
    return apiRequest<
      ApiSuccess<SearchHistoryItem[]> & {
        meta?: { page: number; per_page: number; total: number; total_pages: number }
      }
    >(`/analytics/search-histories${queryStr ? `?${queryStr}` : ''}`)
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
