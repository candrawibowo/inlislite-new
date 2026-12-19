import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface DigitalFileItem {
  id: number
  file_name: string
  file_url: string
  file_type: string | null
  file_size: number | null
}

export interface DigitalCatalogSummary {
  id: number
  bibid: string
  title: string
  author: string | null
  publisher: string | null
  publish_location: string | null
  publish_year: string | null
  worksheet_name: string
  cover_url: string | null
  isbn?: string | null
  issn?: string | null
  call_number?: string | null
  subject?: string | null
  language?: string | null
  files?: DigitalFileItem[]
}

export interface DigitalCollectionHome {
  formats: string[]
  latest: DigitalCatalogSummary[]
  popular: DigitalCatalogSummary[]
  featured: DigitalCatalogSummary[]
}

export interface DigitalFacetGroup {
  label: string
  total: number
}

export interface DigitalCollectionSearchResponse {
  items: DigitalCatalogSummary[]
  meta: {
    page: number
    per_page: number
    total: number
    total_pages: number
  }
  facets: {
    authors: DigitalFacetGroup[]
    publishers: DigitalFacetGroup[]
    publish_locations: DigitalFacetGroup[]
    publish_years: DigitalFacetGroup[]
    subjects: DigitalFacetGroup[]
    languages: DigitalFacetGroup[]
  }
}

export function fetchDigitalCollectionHome() {
  return apiRequest<ApiSuccess<DigitalCollectionHome>>('/public/digital-collection/home')
}

export function searchDigitalCollection(params: Record<string, string | number | undefined>) {
  const qs = new URLSearchParams()
  Object.entries(params).forEach(([key, val]) => {
    if (val !== undefined && val !== '') {
      qs.set(key, String(val))
    }
  })
  return apiRequest<ApiSuccess<DigitalCollectionSearchResponse>>(
    `/public/digital-collection/search?${qs.toString()}`,
  )
}

export function browseDigitalCollection(tag: string, prefix = '') {
  const qs = new URLSearchParams({ tag })
  if (prefix) qs.set('prefix', prefix)
  return apiRequest<ApiSuccess<{ tag: string; items: DigitalFacetGroup[] }>>(
    `/public/digital-collection/browse?${qs.toString()}`,
  )
}
