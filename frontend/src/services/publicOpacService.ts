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
  cover_url?: string | null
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
  cover_url?: string | null
  loans_count: number
  branch_code?: string
  branch_label?: string
  available_branches?: string[]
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
    branch_code?: string
    branch_label?: string
    status_id: number
    status_label: string
  }>
  related_works: PublicOpacRelatedWork[]
}

export type OpacBrowseTag = 'Author' | 'Subject' | 'Publisher' | 'PublishLocation' | 'PublishYear' | 'Alphabetical'

export interface OpacBrowseItem {
  label: string
  total: number
}

export interface OpacSearchRule {
  logic: 'AND' | 'OR'
  field: string
  value: string
}

export const publicOpacService = {
  list(params: {
    page?: number
    per_page?: number
    search?: string
    field?: string
    category?: string
    year?: string
    author?: string
    subject?: string
    publisher?: string
    publish_location?: string
    alpha?: string
    rules?: OpacSearchRule[]
    available_only?: boolean
    sort?: string
  } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    if (params.field) query.set('field', params.field)
    if (params.category) query.set('category', params.category)
    if (params.year) query.set('year', params.year)
    if (params.author) query.set('author', params.author)
    if (params.subject) query.set('subject', params.subject)
    if (params.publisher) query.set('publisher', params.publisher)
    if (params.publish_location) query.set('publish_location', params.publish_location)
    if (params.alpha) query.set('alpha', params.alpha)
    if (params.rules && params.rules.length > 0) query.set('rules', JSON.stringify(params.rules))
    if (params.available_only) query.set('available_only', '1')
    if (params.sort) query.set('sort', params.sort)
    const qs = query.toString()
    return apiRequest<PublicOpacResponse>(`/public/opac/catalogs${qs ? `?${qs}` : ''}`)
  },
  browse(tag: OpacBrowseTag) {
    return apiRequest<ApiSuccess<{ tag: OpacBrowseTag; items: OpacBrowseItem[] }>>(`/public/opac/browse?tag=${encodeURIComponent(tag)}`)
  },
  get(id: number) {
    return apiRequest<ApiSuccess<PublicOpacDetail>>(`/public/opac/catalogs/${id}`)
  },
}
