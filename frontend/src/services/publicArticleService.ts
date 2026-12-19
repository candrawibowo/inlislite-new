import { apiRequest } from './apiClient'
import type { ApiSuccess, MarcTag } from '@/types/api'
import type { DigitalFileItem, DigitalFacetGroup } from './publicDigitalCollectionService'

export interface PublicArticleItem {
  id: number
  catalog_id: number
  title: string
  author: string | null
  subject: string | null
  pages: string | null
  publish_year: string | null
  abstract: string | null
  catalog_title: string | null
  bibid: string | null
  publisher: string | null
  publish_location: string | null
  cover_url: string | null
}

export interface PublicArticleSearchResponse {
  items: PublicArticleItem[]
  meta: {
    page: number
    per_page: number
    total: number
    total_pages: number
  }
  facets: {
    authors: DigitalFacetGroup[]
    subjects: DigitalFacetGroup[]
    publish_years: DigitalFacetGroup[]
    publishers: DigitalFacetGroup[]
    publish_locations: DigitalFacetGroup[]
  }
}

export interface PublicArticleDetail {
  id: number
  catalog_id: number
  title: string
  author: string | null
  subject: string | null
  pages: string | null
  publish_year: string | null
  abstract: string | null
  created_at: string | null
  catalog: {
    id: number
    bibid: string
    title: string
    publisher: string | null
    publish_location: string | null
    publish_year: string | null
    call_number: string | null
    cover_url: string | null
    marc_tags: MarcTag[]
  } | null
  digital_files: DigitalFileItem[]
}

export function searchPublicArticles(params: Record<string, string | number | undefined>) {
  const qs = new URLSearchParams()
  Object.entries(params).forEach(([key, val]) => {
    if (val !== undefined && val !== '') {
      qs.set(key, String(val))
    }
  })
  return apiRequest<ApiSuccess<PublicArticleSearchResponse>>(
    `/public/articles/search?${qs.toString()}`,
  )
}

export function browsePublicArticles(tag: string, prefix = '') {
  const qs = new URLSearchParams({ tag })
  if (prefix) qs.set('prefix', prefix)
  return apiRequest<ApiSuccess<{ tag: string; items: DigitalFacetGroup[] }>>(
    `/public/articles/browse?${qs.toString()}`,
  )
}

export function fetchPublicArticleDetail(id: number) {
  return apiRequest<ApiSuccess<PublicArticleDetail>>(`/public/articles/${id}`)
}
