import { apiRequest } from './apiClient'
import type { ApiSuccess } from '@/types/api'

export interface BindingBundleSummary {
  id_jilid: string
  tahun_jilid: string | null
  nomor_panggil_jilid: string | null
  location_name: string | null
  catalog_id: number | null
  bibid: string | null
  title: string | null
  author: string | null
  publisher: string | null
  publish_year: string | null
  eksemplar: number
  created_at: string | null
  created_by: string | null
}

export interface BindingCollectionItem {
  id: number
  barcode: string
  no_induk: string | null
  title: string | null
  author: string | null
  serial_edition: string | null
  serial_publish_date: string | null
  location_name: string | null
  call_number: string | null
  worksheet_id?: number
}

export interface BindingBundleDetail {
  id_jilid: string
  tahun_jilid: string | null
  nomor_panggil_jilid: string | null
  location_name: string | null
  catalog_id: number | null
  bibid: string | null
  title: string | null
  eksemplar: number
  created_at: string | null
  created_by: string | null
  items: BindingCollectionItem[]
}

export const bindingService = {
  list(search?: string) {
    const qs = search?.trim() ? `?search=${encodeURIComponent(search.trim())}` : ''
    return apiRequest<ApiSuccess<BindingBundleSummary[]>>(`/acquisitions/bindings${qs}`)
  },
  get(idJilid: string) {
    return apiRequest<ApiSuccess<BindingBundleDetail>>(
      `/acquisitions/bindings/${encodeURIComponent(idJilid)}`,
    )
  },
  candidates(search?: string, serialOnly = false) {
    const params = new URLSearchParams()
    if (search?.trim()) params.set('search', search.trim())
    if (serialOnly) params.set('serial_only', '1')
    const qs = params.toString()
    return apiRequest<ApiSuccess<BindingCollectionItem[]>>(
      `/acquisitions/bindings/candidates${qs ? `?${qs}` : ''}`,
    )
  },
  create(payload: {
    tahun_jilid: string
    nomor_panggil_jilid: string
    location_name?: string
    collection_ids: number[]
  }) {
    return apiRequest<ApiSuccess<{ id_jilid: string; eksemplar: number }>>('/acquisitions/bindings', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  update(idJilid: string, payload: { nomor_panggil_jilid: string; location_name?: string }) {
    return apiRequest<ApiSuccess<{ id_jilid: string; affected: number }>>(
      `/acquisitions/bindings/${encodeURIComponent(idJilid)}`,
      {
        method: 'PUT',
        body: JSON.stringify(payload),
      },
    )
  },
  addItems(idJilid: string, collectionIds: number[]) {
    return apiRequest<ApiSuccess<{ added: number }>>(
      `/acquisitions/bindings/${encodeURIComponent(idJilid)}/items`,
      {
        method: 'POST',
        body: JSON.stringify({ collection_ids: collectionIds }),
      },
    )
  },
  removeItem(idJilid: string, collectionId: number) {
    return apiRequest<ApiSuccess<{ remaining: number }>>(
      `/acquisitions/bindings/${encodeURIComponent(idJilid)}/items/${collectionId}`,
      { method: 'DELETE' },
    )
  },
  destroy(idJilid: string) {
    return apiRequest<ApiSuccess<{ affected: number }>>(
      `/acquisitions/bindings/${encodeURIComponent(idJilid)}`,
      { method: 'DELETE' },
    )
  },
}
