import { apiRequest } from './apiClient'
import type { ApiPaginated, ApiSuccess, MarcTag } from '@/types/api'

export interface PublicOpacItem {
  id: number
  bibid: string
  title: string
  sub_title: string | null
  author: string | null
  publisher: string | null
  publish_location: string | null
  publish_year: string | null
  isbn: string | null
  issn: string | null
  subject: string | null
  dewey_no: string | null
  call_number: string | null
  physical_pages: string | null
  online_location: string | null
  categories: string[]
  media_types: string[]
  total_copies: number
  available_copies: number
  loans_count: number
}

export interface PublicOpacResponse extends ApiPaginated<PublicOpacItem> {
  facets?: {
    categories: Array<{ name: string; total: number }>
  }
}

export interface PublicOpacRelatedWork {
  id: number
  bibid: string
  title: string
  author: string | null
  publisher: string | null
  publish_year: string | null
  dewey_no: string | null
  call_number: string | null
}

export interface PublicOpacDetail {
  id: number
  bibid: string
  jenis_bahan: string
  title: string
  sub_title: string | null
  responsibility_statement: string | null
  author: string | null
  additional_author: string | null
  edition: string | null
  publisher: string | null
  publish_location: string | null
  publish_year: string | null
  isbn: string | null
  issn: string | null
  language: string
  literary_form: string
  target_audience: string
  subject: string | null
  dewey_no: string | null
  call_number: string | null
  physical_pages: string | null
  illustration_info: string | null
  dimensions: string | null
  accompanying_material: string | null
  notes: string | null
  online_location: string | null
  loans_count: number
  marc_tags: MarcTag[]
  digital_files: Array<{
    id: number
    file_name: string
    file_url: string
    file_type: string
    file_size: number
  }>
  collections: Array<{
    id: number
    barcode: string
    no_induk: string | null
    call_number: string | null
    media_name: string | null
    category_name: string | null
    rule_name: string | null
    location_library_name: string | null
    location_name: string | null
    status_id: number
    status_label: string
  }>
  related_works: PublicOpacRelatedWork[]
}

export const publicOpacService = {
  list(params: {
    page?: number
    search?: string
    field?: string
    category?: string
    available_only?: boolean
    sort?: string
  } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.search) query.set('search', params.search)
    if (params.field) query.set('field', params.field)
    if (params.category) query.set('category', params.category)
    if (params.available_only) query.set('available_only', '1')
    if (params.sort) query.set('sort', params.sort)
    const qs = query.toString()
    return apiRequest<PublicOpacResponse>(`/public/opac/catalogs${qs ? `?${qs}` : ''}`)
  },
  get(id: number) {
    return apiRequest<ApiSuccess<PublicOpacDetail>>(`/public/opac/catalogs/${id}`)
  },
}
