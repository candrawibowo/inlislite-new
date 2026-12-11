import { apiRequest } from './apiClient'
import type {
  AcquisitionProposalItem,
  ApiPaginated,
  ApiSuccess,
  CollectionDetail,
  CollectionInventoryItem,
  UpdateCollectionPayload,
} from '@/types/api'

export const acquisitionService = {
  listProposals(params: { page?: number; search?: string; status?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    if (params.status) query.set('status', params.status)
    const qs = query.toString()
    return apiRequest<ApiPaginated<AcquisitionProposalItem>>(
      `/acquisitions/proposals${qs ? `?${qs}` : ''}`,
    )
  },
  createProposal(payload: {
    title: string
    author?: string
    publisher?: string
    publish_year?: string
    isbn?: string
    copies_requested?: number
    notes?: string
  }) {
    return apiRequest<ApiSuccess<{ id: number; title: string }>>('/acquisitions/proposals', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  updateProposal(id: number, action: 'approve' | 'reject' | 'acquire', copies?: number) {
    return apiRequest<ApiSuccess<{ catalog_id?: number; barcodes?: string[] }>>(
      `/acquisitions/proposals/${id}`,
      {
        method: 'PATCH',
        body: JSON.stringify({ action, copies }),
      },
    )
  },
  listCollections(params: { page?: number; search?: string; sort?: string; dir?: 'asc' | 'desc'; quarantined?: boolean } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    if (params.sort) query.set('sort', params.sort)
    if (params.dir) query.set('dir', params.dir)
    if (params.quarantined) query.set('quarantined', '1')
    const qs = query.toString()
    return apiRequest<ApiPaginated<CollectionInventoryItem>>(
      `/acquisitions/collections${qs ? `?${qs}` : ''}`,
    )
  },
  createCollection(payload: {
    catalog_id?: number
    worksheet_name?: string
    title?: string
    author?: string
    publisher?: string
    publish_location?: string
    publish_year?: string
    isbn?: string
    subject?: string
    dewey_no?: string
    call_number?: string
    copies_count?: number
    barcode?: string
    no_induk?: string
    rfid?: string
    tanggal_pengadaan?: string
    source_name?: string
    source_detail?: string
    media_name?: string
    category_name?: string
    rule_name?: string
    location_library_name?: string
    location_name?: string
    status_id?: number
    currency?: string
    price?: number
    is_opac?: boolean
    loan_duration_days?: number
  }) {
    return apiRequest<ApiSuccess<{ id: number; barcode: string; barcodes: string[]; copies_created: number; title: string }>>(
      '/acquisitions/collections',
      {
        method: 'POST',
        body: JSON.stringify(payload),
      },
    )
  },
  getCollection(id: number) {
    return apiRequest<ApiSuccess<CollectionDetail>>(`/acquisitions/collections/${id}`)
  },
  updateCollection(id: number, payload: UpdateCollectionPayload) {
    return apiRequest<ApiSuccess<CollectionDetail>>(`/acquisitions/collections/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    })
  },
  quarantineCollection(id: number) {
    return apiRequest<ApiSuccess<CollectionDetail>>(`/acquisitions/collections/${id}/quarantine`, {
      method: 'POST',
    })
  },
  restoreCollection(id: number) {
    return apiRequest<ApiSuccess<CollectionDetail>>(`/acquisitions/collections/${id}/restore`, {
      method: 'POST',
    })
  },
  changeCollectionTitle(id: number, catalogId: number) {
    return apiRequest<ApiSuccess<CollectionDetail>>(
      `/acquisitions/collections/${id}/change-title`,
      {
        method: 'POST',
        body: JSON.stringify({ catalog_id: catalogId }),
      },
    )
  },
}
