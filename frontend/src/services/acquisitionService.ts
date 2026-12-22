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
  listCollections(
    params: {
      page?: number
      per_page?: number
      search?: string
      sort?: string
      dir?: 'asc' | 'desc'
      quarantined?: boolean
      worksheet_id?: number
      status_id?: number
      is_opac?: boolean | string
    } = {},
  ) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    if (params.sort) query.set('sort', params.sort)
    if (params.dir) query.set('dir', params.dir)
    if (params.quarantined) query.set('quarantined', '1')
    if (params.worksheet_id) query.set('worksheet_id', String(params.worksheet_id))
    if (params.status_id) query.set('status_id', String(params.status_id))
    if (params.is_opac !== undefined && params.is_opac !== '') {
      query.set('is_opac', typeof params.is_opac === 'boolean' ? (params.is_opac ? '1' : '0') : params.is_opac)
    }
    const qs = query.toString()
    return apiRequest<ApiPaginated<CollectionInventoryItem>>(
      `/acquisitions/collections${qs ? `?${qs}` : ''}`,
    )
  },
  batchActionCollections(
    ids: number[],
    action: 'opac_show' | 'opac_hide' | 'quarantine' | 'restore' | 'delete_permanent',
  ) {
    return apiRequest<ApiSuccess<{ affected?: number; action?: string }>>(
      '/acquisitions/collections/batch-action',
      {
        method: 'POST',
        body: JSON.stringify({ ids, action }),
      },
    )
  },
  createCollection(payload: {
    catalog_id?: number
    worksheet_id?: number
    worksheet_name?: string
    title?: string
    title_prefix?: string
    sub_title?: string
    responsibility_statement?: string
    former_title?: string
    author?: string
    author_type?: string
    additional_author?: string
    additional_author_type?: string
    publisher?: string
    publish_location?: string
    publish_year?: string
    current_frequency?: string
    former_frequency?: string
    physical_pages?: string
    illustration_info?: string
    dimensions?: string
    accompanying_material?: string
    isbn?: string
    issn?: string
    subject?: string
    subject_type?: string
    dewey_no?: string
    call_number?: string
    note_type?: string
    notes?: string
    online_location?: string
    serial_edition?: string
    serial_publish_date?: string
    serial_accompanying_material?: string
    serial_other_info?: string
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
