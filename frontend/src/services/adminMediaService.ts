import { apiRequest, getStoredToken, ApiClientError } from './apiClient'
import type { ApiPaginated, ApiSuccess } from '@/types/api'

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? '/api/v2'

async function uploadMultipart<T>(path: string, formData: FormData): Promise<T> {
  const token = getStoredToken()
  const headers = new Headers({ Accept: 'application/json' })
  if (token) {
    headers.set('Authorization', `Bearer ${token}`)
  }

  const res = await fetch(`${API_BASE}${path}`, {
    method: 'POST',
    headers,
    body: formData,
  })
  const body = await res.json().catch(() => null)
  if (!res.ok) {
    throw new ApiClientError(
      body?.error?.code ?? 'UPLOAD_FAILED',
      body?.error?.message ?? body?.message ?? 'Upload gagal.',
      res.status,
    )
  }
  return body as T
}

export interface AdminUserItem {
  id: number
  name: string
  email: string
  role_id: number | null
  role_name: string
  is_active: boolean
  created_at: string | null
}

export interface RoleItem {
  id: number
  name: string
  slug: string
  permissions: string[]
  users_count: number
}

export interface AuditLogItem {
  id: number
  user_name: string | null
  action: string
  resource: string
  resource_id: string | null
  ip_address: string | null
  payload: Record<string, unknown> | null
  created_at: string | null
}

export const adminMediaService = {
  // RBAC
  listUsers() {
    return apiRequest<ApiSuccess<AdminUserItem[]>>('/admin/users')
  },
  createUser(payload: { name: string; email: string; password: string; role_id: number }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/admin/users', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  updateUser(id: number, payload: { role_id?: number; is_active?: boolean; name?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/admin/users/${id}`, {
      method: 'PATCH',
      body: JSON.stringify(payload),
    })
  },
  listRoles() {
    return apiRequest<ApiSuccess<RoleItem[]>>('/admin/roles')
  },
  createRole(payload: { name: string; permissions: string[] }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/admin/roles', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  updateRole(id: number, payload: { name?: string; permissions: string[] }) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/admin/roles/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    })
  },
  listAuditLogs(params: { page?: number; resource?: string; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.resource) query.set('resource', params.resource)
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<ApiPaginated<AuditLogItem>>(`/admin/audit-logs${qs ? `?${qs}` : ''}`)
  },

  // Physical Media Uploads
  async uploadMemberPhoto(memberId: number, file: File) {
    const { autoCompressUpload } = await import('@/utils/fileCompress')
    const processed = await autoCompressUpload(file, 'photo')
    const fd = new FormData()
    fd.append('photo', processed.file)
    return uploadMultipart<ApiSuccess<{ photo_url: string }>>(`/members/${memberId}/photo`, fd)
  },
  uploadCatalogCover(catalogId: number, file: File) {
    const fd = new FormData()
    fd.append('cover', file)
    return uploadMultipart<ApiSuccess<{ cover_url: string }>>(`/catalogs/${catalogId}/cover`, fd)
  },
  uploadCatalogDigitalFile(catalogId: number, file: File) {
    const fd = new FormData()
    fd.append('file', file)
    return uploadMultipart<ApiSuccess<{ id: number; file_name: string; file_url: string }>>(
      `/catalogs/${catalogId}/upload-file`,
      fd,
    )
  },

  // Print Data
  getMemberCardPrint(memberId: number) {
    return apiRequest<ApiSuccess<Record<string, unknown>>>(`/print/member-card/${memberId}`)
  },
  getCollectionLabelsPrint(ids?: number[], callNumberSource: 'catalog' | 'collection' = 'catalog') {
    const params = new URLSearchParams()
    if (ids && ids.length > 0) params.set('ids', ids.join(','))
    params.set('call_number_source', callNumberSource)
    return apiRequest<ApiSuccess<CollectionLabelPrintItem[]>>(`/print/collection-labels?${params.toString()}`)
  },
  getDepositLetterPrint(id: number) {
    return apiRequest<ApiSuccess<Record<string, unknown>>>(`/print/deposit-letter/${id}`)
  },
}

export interface CollectionLabelPrintItem {
  id: number
  library_name: string
  barcode: string
  no_induk: string
  call_number: string
  catalog_call_number?: string
  collection_call_number?: string
  call_parts: string[]
  title: string
  author?: string
}
