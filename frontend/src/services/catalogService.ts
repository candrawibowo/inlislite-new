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
  list(params: { page?: number; search?: string; workflow_status?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    if (params.workflow_status) query.set('workflow_status', params.workflow_status)
    const qs = query.toString()
    return apiRequest<ApiPaginated<CatalogListItem>>(`/catalogs${qs ? `?${qs}` : ''}`)
  },
  get(id: number) {
    return apiRequest<ApiSuccess<CatalogDetail>>(`/catalogs/${id}`)
  },
  create(payload: {
    title: string
    author?: string
    publisher?: string
    publish_year?: string
    isbn?: string
    subject?: string
    dewey_no?: string
    call_number?: string
  }) {
    return apiRequest<ApiSuccess<{ id: number; bibid: string }>>('/catalogs', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  update(
    id: number,
    payload: {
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
  batchAction(action: 'send_to_cataloging' | 'quarantine' | 'restore' | 'publish', ids: number[]) {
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
