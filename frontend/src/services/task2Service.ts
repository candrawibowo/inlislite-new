import { apiRequest, getStoredToken, ApiClientError } from './apiClient'
import type { ApiPaginated, ApiSuccess } from '@/types/api'

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? '/api/v2'

export interface MemberGuestItem {
  id: number
  member_no?: string | null
  no_pengunjung?: string | null
  visitor_name?: string
  visitor_type: string
  jenis_anggota?: string | null
  jenis_kelamin?: string | null
  alamat?: string | null
  nama_ketua?: string
  asal_instansi?: string
  jumlah_personel?: number
  purpose: string
  location: string
  location_library?: string | null
  visited_at: string | null
}

export interface MemberDonationItem {
  id: number
  member_no: string | null
  donor_name: string
  item_title: string
  quantity: number
  notes: string | null
  donated_at: string | null
}

export interface CardexTreeCopy {
  id: number
  barcode: string
  no_induk: string | null
  source_name: string | null
  media_name: string | null
  category_name: string | null
  currency: string
  price: number | null
  tanggal_pengadaan: string | null
}

export interface CardexTreeEdition {
  serial_edition: string
  serial_publish_date: string | null
  eksemplar: number
  copies: CardexTreeCopy[]
}

export interface CardexTreeCatalog {
  id: number
  bibid: string
  title: string
  author: string | null
  publish_location: string | null
  publisher: string | null
  publish_year: string | null
  issn: string | null
  editions_count: number
  copies_count: number
  editions: CardexTreeEdition[]
}

export interface CardexItem {
  id: number
  serial_title: string
  issn: string | null
  volume: string | null
  issue_number: string | null
  publish_date: string | null
  received_at: string | null
  is_bound: boolean
  binding_code: string | null
  binding_year?: string | null
  binding_call_number?: string | null
  copies_count?: number
}

export interface ArticleItem {
  id: number
  catalog_id: number | null
  title: string
  author: string | null
  subject: string | null
  pages: string | null
  publish_year: string | null
  abstract: string | null
}

export interface SurveyQuestionItem {
  id: number
  question_text: string
  question_type: 'RATING' | 'CHOICE' | 'TEXT'
  options: string[]
  sort_order: number
}

async function downloadWithAuth(endpoint: string, filename: string) {
  const token = getStoredToken()
  const res = await fetch(`${API_BASE}${endpoint}`, {
    headers: token ? { Authorization: `Bearer ${token}` } : {},
  })
  if (!res.ok) {
    throw new ApiClientError('DOWNLOAD_FAILED', `Gagal mengunduh ${filename}.`, res.status)
  }
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}

export const task2Service = {
  listGuests(params?: {
    tab?: 'anggota' | 'nonanggota' | 'rombongan'
    page?: number
    per_page?: number
    all?: boolean
    waktu?: string
    member_no?: string
    no_pengunjung?: string
    nama?: string
    jenis_anggota?: string
    jenis_kelamin?: string
    alamat?: string
    asal_instansi?: string
    jumlah_personel?: string
    lokasi_ruang?: string
    lokasi_perpus?: string
    tujuan?: string
  }) {
    const qs = new URLSearchParams()
    if (params) {
      Object.entries(params).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') {
          qs.set(k, v === true ? '1' : String(v))
        }
      })
    }
    const queryStr = qs.toString()
    return apiRequest<
      ApiSuccess<MemberGuestItem[]> & {
        meta?: { page: number; per_page: number; total: number; total_pages: number }
      }
    >(`/members/guests${queryStr ? `?${queryStr}` : ''}`)
  },
  createGuest(payload: {
    type?: 'anggota' | 'nonanggota' | 'rombongan'
    member_no?: string
    visitor_name?: string
    jenis_kelamin?: string
    alamat?: string
    nama_ketua?: string
    asal_instansi?: string
    count_personel?: number
    purpose?: string
    location?: string
    location_library?: string
  }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/members/guests', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  deleteGuest(id: number, tab: 'anggota' | 'nonanggota' | 'rombongan') {
    return apiRequest<ApiSuccess<null>>(`/members/guests/${id}?tab=${encodeURIComponent(tab)}`, {
      method: 'DELETE',
    })
  },
  listDonations() {
    return apiRequest<ApiSuccess<MemberDonationItem[]>>('/members/donations')
  },
  createDonation(payload: { member_no?: string; donor_name: string; item_title: string; quantity?: number; notes?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/members/donations', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  importMembersCsv(csvText: string) {
    return apiRequest<ApiSuccess<{ imported: number; skipped: number }>>('/members/import-csv', {
      method: 'POST',
      body: JSON.stringify({ csv_text: csvText }),
    })
  },
  listCardexTree(params: { page?: number; per_page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search?.trim()) query.set('search', params.search.trim())
    const qs = query.toString()
    return apiRequest<{
      success: boolean
      data: CardexTreeCatalog[]
      meta: { page: number; per_page: number; total: number; total_pages: number }
    }>(`/acquisitions/cardex-tree${qs ? `?${qs}` : ''}`)
  },
  listCardex(params: { search?: string; bound?: string } = {}) {
    const query = new URLSearchParams()
    if (params.search?.trim()) query.set('search', params.search.trim())
    if (params.bound === '0' || params.bound === '1') query.set('bound', params.bound)
    const qs = query.toString()
    return apiRequest<ApiSuccess<CardexItem[]>>(`/acquisitions/cardex${qs ? `?${qs}` : ''}`)
  },
  createCardex(payload: { serial_title: string; issn?: string; volume?: string; issue_number?: string; publish_date?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/acquisitions/cardex', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  bindCardex(id: number) {
    return apiRequest<ApiSuccess<{ binding_code: string }>>(`/acquisitions/cardex/${id}/bind`, {
      method: 'PATCH',
    })
  },
  unbindCardex(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/acquisitions/cardex/${id}/unbind`, {
      method: 'PATCH',
    })
  },
  deleteCardex(id: number) {
    return apiRequest<ApiSuccess<null>>(`/acquisitions/cardex/${id}`, {
      method: 'DELETE',
    })
  },
  importCollectionsCsv(csvText: string) {
    return apiRequest<ApiSuccess<{ imported: number }>>('/acquisitions/collections/import-csv', {
      method: 'POST',
      body: JSON.stringify({ csv_text: csvText }),
    })
  },
  async downloadCollectionExcelTemplate() {
    const token = getStoredToken()
    const res = await fetch(`${API_BASE}/acquisitions/collections/import-template`, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    })
    if (!res.ok) {
      throw new ApiClientError('DOWNLOAD_FAILED', 'Gagal mengunduh template Excel.', res.status)
    }
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = 'sample_data_koleksi_AACR.xlsx'
    link.click()
    URL.revokeObjectURL(url)
  },
  async importCollectionsExcel(file: File) {
    const token = getStoredToken()
    const fd = new FormData()
    fd.append('file', file)
    const headers = new Headers({ Accept: 'application/json' })
    if (token) headers.set('Authorization', `Bearer ${token}`)
    const res = await fetch(`${API_BASE}/acquisitions/collections/import-excel`, {
      method: 'POST',
      headers,
      body: fd,
    })
    const body = await res.json().catch(() => null)
    if (!res.ok) {
      throw new ApiClientError(
        body?.error?.code ?? 'EXCEL_IMPORT_FAILED',
        body?.error?.message ?? body?.message ?? 'Import Excel gagal.',
        res.status,
      )
    }
    return body as ApiSuccess<{ imported: number; skipped: number; errors: string[] }>
  },
  copyCatalog(id: number) {
    return apiRequest<ApiSuccess<{ id: number; bibid: string }>>(`/catalogs/${id}/copy`, {
      method: 'POST',
    })
  },
  searchExternalCatalogs(source: 'openlibrary' | 'google_books' | 'loc_sru', query: string) {
    const qs = new URLSearchParams({ source, query }).toString()
    return apiRequest<
      ApiSuccess<{
        source: string
        query: string
        items: Array<{
          source: string
          title: string
          sub_title: string | null
          author: string | null
          publisher: string | null
          publish_location: string | null
          publish_year: string | null
          isbn: string | null
          subject: string | null
          dewey_no: string | null
          physical_pages: string | null
          cover_url: string | null
          marc_tags: Array<{ tag: string; ind1: string; ind2: string; value: string }> | null
        }>
      }>
    >(`/catalogs/external-search?${qs}`)
  },
  copyExternalCatalog(payload: {
    worksheet_id?: number
    worksheet_name?: string
    title: string
    sub_title?: string | null
    author?: string | null
    publisher?: string | null
    publish_location?: string | null
    publish_year?: string | null
    isbn?: string | null
    subject?: string | null
    dewey_no?: string | null
    physical_pages?: string | null
    cover_url?: string | null
    marc_tags?: Array<{ tag: string; ind1: string; ind2: string; value: string }> | null
  }) {
    return apiRequest<ApiSuccess<{ id: number; bibid: string; title: string }>>('/catalogs/external-copy', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  listArticles(params: { page?: number; per_page?: number; search?: string } = {}) {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.search) query.set('search', params.search)
    const qs = query.toString()
    return apiRequest<ApiPaginated<ArticleItem & { catalog_title?: string | null; catalog_bibid?: string | null }>>(`/catalogs/articles${qs ? `?${qs}` : ''}`)
  },
  createArticle(payload: { catalog_id?: number | null; title: string; author?: string; subject?: string; pages?: string; publish_year?: string; abstract?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>('/catalogs/articles', {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
  updateArticle(id: number, payload: { catalog_id?: number | null; title: string; author?: string; subject?: string; pages?: string; publish_year?: string; abstract?: string }) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/catalogs/articles/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    })
  },
  deleteArticle(id: number) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/catalogs/articles/${id}`, {
      method: 'DELETE',
    })
  },
  exportMarc() {
    return apiRequest<ApiSuccess<{ exported_at: string; total_records: number; records: unknown[] }>>('/catalogs/export-marc')
  },
  exportCatalogTagsExcel(ids?: number[]) {
    const qs = ids && ids.length > 0 ? `?ids=${ids.join(',')}` : ''
    return downloadWithAuth(`/catalogs/export-tags-excel${qs}`, 'ExportDataTagKatalog.xlsx')
  },
  importMarc(marcText: string) {
    return apiRequest<ApiSuccess<{ imported: number }>>('/catalogs/import-marc', {
      method: 'POST',
      body: JSON.stringify({ marc_text: marcText }),
    })
  },
  downloadMemberExcelTemplate() {
    return downloadWithAuth('/members/import-template', 'sample_data_anggota_inlislite.xlsx')
  },
  async importMembersExcel(file: File) {
    const token = getStoredToken()
    const fd = new FormData()
    fd.append('file', file)

    const res = await fetch(`${API_BASE}/members/import-excel`, {
      method: 'POST',
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      body: fd,
    })

    const payload = await res.json().catch(() => null)
    if (!res.ok) {
      throw new ApiClientError(
        payload?.error?.code ?? 'IMPORT_EXCEL_ERROR',
        payload?.error?.message ?? 'Gagal mengimpor file Excel anggota.',
        res.status,
      )
    }

    return payload as ApiSuccess<{ imported: number; skipped: number }>
  },
  exportGuests(format: 'xlsx' | 'csv' = 'xlsx') {
    const ext = format === 'csv' ? 'csv' : 'xlsx'
    return downloadWithAuth(`/members/guests/export?format=${ext}`, `buku-tamu-inlislite.${ext}`)
  },
  exportMembers() {
    return downloadWithAuth('/members/export', 'daftar-anggota-inlislite.xlsx')
  },
  exportCollections() {
    return downloadWithAuth('/acquisitions/collections/export', 'daftar-koleksi-inlislite.xlsx')
  },
  createLocker(code: string, name: string) {
    return apiRequest<ApiSuccess<{ id: number; code: string }>>('/lockers', {
      method: 'POST',
      body: JSON.stringify({ code, name }),
    })
  },
  updateLockerStatus(id: number, status: 'AVAILABLE' | 'MAINTENANCE') {
    return apiRequest<ApiSuccess<{ id: number; status: string }>>(`/lockers/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ status }),
    })
  },
  listSurveyQuestions(surveyId: number) {
    return apiRequest<ApiSuccess<SurveyQuestionItem[]>>(`/surveys/${surveyId}/questions`)
  },
  createSurveyQuestion(surveyId: number, payload: { question_text: string; question_type: 'RATING' | 'CHOICE' | 'TEXT'; options?: string[] }) {
    return apiRequest<ApiSuccess<{ id: number }>>(`/surveys/${surveyId}/questions`, {
      method: 'POST',
      body: JSON.stringify(payload),
    })
  },
}
