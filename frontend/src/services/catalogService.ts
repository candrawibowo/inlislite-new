import { apiRequest } from './apiClient'
import type {
  ApiPaginated,
  ApiSuccess,
  AuthoritySuggestion,
  CatalogDetail,
  CatalogListItem,
  CatalogWorkflowStatus,
  MarcTag,
} from '@/types/api'

export const catalogService = {
  list(params: { page?: number; per_page?: number; search?: string; workflow_status?: string; compact?: boolean; has_digital?: boolean } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    if (params.workflow_status) query.set('workflow_status', params.workflow_status)
    if (params.compact) query.set('compact', '1')
    if (params.has_digital) query.set('has_digital', '1')
    const qs = query.toString()
    return apiRequest<ApiPaginated<CatalogListItem>>(`/catalogs${qs ? `?${qs}` : ''}`)
  },
  listDigitalFiles(params: { page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<
      ApiPaginated<{
        id: number
        catalog_id: number
        bibid: string | null
        catalog_title: string
        file_name: string
        file_url: string
        file_type: string
        file_size: number
        is_publish: boolean
        created_at: string | null
      }>
    >(`/catalogs/digital-files${qs ? `?${qs}` : ''}`)
  },
  get(id: number) {
    return apiRequest<ApiSuccess<CatalogDetail>>(`/catalogs/${id}`)
  },
  create(payload: Record<string, unknown>) {
    return apiRequest<ApiSuccess<{ id: number; bibid: string; barcodes?: string[] }>>('/catalogs', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  update(
    id: number,
    payload: {
      worksheet_id?: number
      worksheet_name?: string
      title?: string
      author?: string | null
      publisher?: string | null
      publish_location?: string | null
      publish_year?: string | null
      isbn?: string | null
      subject?: string | null
      dewey_no?: string | null
      call_number?: string | null
      workflow_status?: CatalogWorkflowStatus
      marc_tags?: MarcTag[]
    },
  ) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/catalogs/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    })
  },
  publish(id: number) {
    return apiRequest<ApiSuccess<{ id: number; workflow_status: CatalogWorkflowStatus }>>(
      `/catalogs/${id}/publish`,
      { method: 'POST' },
    )
  },
  addDigitalAsset(
    id: number,
    payload: { file_name: string; file_url: string; file_type?: string; is_publish?: boolean },
  ) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/catalogs/${id}/digital-assets`, {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  deleteDigitalFile(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/catalogs/digital-files/${id}`, {
      method: 'DELETE',
    })
  },
  batchAction(action: 'opac_show' | 'opac_hide' | 'send_to_cataloging' | 'quarantine' | 'restore' | 'delete_permanent' | 'publish', ids: number[]) {
    return apiRequest<ApiSuccess<{ affected_count: number }>>('/catalogs/batch-action', {
      method: 'POST',
      body: JSON.stringify({ action, ids }),
    })
  },
  suggestAuthority(q = '') {
    return apiRequest<ApiSuccess<AuthoritySuggestion[]>>(
      `/authority/suggest${q ? `?q=${encodeURIComponent(q)}` : ''}`,
    )
  },
}
