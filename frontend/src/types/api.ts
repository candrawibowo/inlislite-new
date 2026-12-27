export interface ApiSuccess<T> {
  success: true
  message: string
  data: T
}

export interface ApiPaginated<T> {
  success: true
  message: string
  data: T[]
  meta: {
    page: number
    per_page: number
    total: number
    total_pages: number
  }
}

export interface ApiErrorBody {
  success: false
  error: {
    code: string
    message: string
    details?: Record<string, unknown>
  }
}

export interface AuthUser {
  id: number
  name: string
  email: string
  role: string
  role_slug?: string
  branch_code?: string
  branch_label?: string
  can_write_all_branches?: boolean
  permissions: string[]
}

export interface MemberItem {
  id: number
  member_no: string
  fullname: string
  identity_no: string
  email: string | null
  phone: string | null
  address: string | null
  jenis_anggota_id?: number
  jenis_anggota_label?: string
  status_id: number
  status_label: string
  register_date: string | null
  end_date: string | null
  max_quota: number
  active_loans_count: number
  suspend_until: string | null
}

export interface DashboardSummary {
  metrics: {
    total_catalogs: number
    total_members: number
    active_members: number
    total_collections: number
    available_collections: number
    active_loans: number
    overdue_loans: number
    total_fines: number
    pending_bookings: number
    pending_proposals: number
    in_transit_transfers: number
    active_read_on_location: number
    total_guests: number
    total_lockers: number
    occupied_lockers: number
    total_deposits: number
    avg_survey_rating: number
    survey_count: number
  }
  charts: {
    circulation_trend: Array<{
      date: string
      label: string
      loans: number
      returns: number
      guests: number
    }>
    catalog_pipeline: {
      siap_layan: number
      katalogisasi: number
      akuisisi_draft: number
      karantina: number
    }
    top_subjects: Array<{
      subject: string
      total: number
    }>
  }
  alerts: {
    overdue_items: Array<{
      loan_id: string
      member_no: string | null
      member_name: string | null
      barcode: string | null
      title: string | null
      due_date: string | null
      late_days: number
    }>
  }
  recent_transactions: Array<{
    id: number
    loan_id: string
    member_no: string | null
    member_name: string | null
    barcode: string | null
    title: string | null
    status: string
    loan_date: string | null
    due_date: string | null
    actual_return: string | null
  }>
}

export interface MemberEligibility {
  eligible: boolean
  reasons: Array<{ code: string; message: string }>
  member: {
    id: number
    member_no: string
    fullname: string
    identity_no?: string | null
    email: string | null
    phone?: string | null
    address?: string | null
    photo_url?: string | null
    jenis_anggota_id?: number
    jenis_anggota_label?: string | null
    loan_duration_days?: number
    register_date?: string | null
    status_id: number
    status_label: string
    end_date: string | null
    max_quota: number
    active_loans_count: number
    remaining_quota: number
    loan_locations?: string[]
    loan_collection_types?: string[]
  }
  active_loans: Array<{
    loan_item_id: number
    loan_id: string
    barcode: string | null
    title: string | null
    author?: string | null
    publisher?: string | null
    loan_date: string | null
    due_date: string | null
    late_days?: number
    is_overdue: boolean
  }>
  loan_history?: Array<{
    id: number
    barcode: string | null
    title: string | null
    call_number: string | null
    loan_date: string | null
    actual_return: string | null
  }>
}

export interface CollectionCheck {
  id: number
  barcode: string
  no_induk: string | null
  title: string
  author: string | null
  call_number: string | null
  status_id: number
  status_label: string
  available_for_loan: boolean
  loan_duration_days: number
  active_loan: null | {
    loan_item_id: number
    loan_id: string
    member_id: number
    member_no: string | null
    member_name: string | null
    loan_date: string | null
    due_date: string | null
  }
}

export interface ReturnPreviewItem {
  loan_item_id: number
  loan_id: string
  collection_id: number
  barcode: string
  title: string
  member_id: number
  member_no: string | null
  member_name: string | null
  loan_date: string | null
  due_date: string | null
  late_days: number
  has_violation: boolean
  estimated_fine: number
}

export interface ReturnPreviewResponse {
  items: ReturnPreviewItem[]
  total_items: number
  total_violations: number
  total_estimated_fine: number
}

export type CatalogWorkflowStatus = 'AKUISISI_DRAFT' | 'KATALOGISASI' | 'SIAP_LAYAN' | 'KARANTINA'

export interface MarcTag {
  tag: string
  ind1: string
  ind2: string
  value: string
}

export interface AcquisitionProposalItem {
  id: number
  title: string
  author: string | null
  publish_location?: string | null
  publisher: string | null
  publish_year: string | null
  physical_description?: string | null
  isbn: string | null
  proposed_by: string
  copies_requested: number
  status: 'PENDING' | 'APPROVED' | 'REJECTED' | 'ACQUIRED'
  notes: string | null
  catalog_id: number | null
  created_at: string | null
}

export interface CollectionInventoryItem {
  id: number
  barcode: string
  tanggal_pengadaan: string | null
  no_induk: string | null
  worksheet_id?: number
  worksheet_name?: string
  title: string
  author: string | null
  publisher: string | null
  publish_year: string | null
  call_number: string | null
  media_name: string
  source_name: string
  category_name: string
  rule_name: string
  location_library_name: string
  location_name: string
  is_opac: boolean
  catalog_id: number | null
  workflow_status: CatalogWorkflowStatus
  status_id: number
  status_label: string
  loan_duration_days: number
}

export interface CollectionDetailCatalog {
  id: number
  bibid: string
  control_number: string
  worksheet_id?: number | null
  worksheet_name?: string | null
  title: string
  title_prefix: string | null
  sub_title: string | null
  responsibility_statement: string | null
  former_title: string | null
  author: string | null
  author_type: string | null
  additional_author: string | null
  additional_author_type: string | null
  publisher: string | null
  publish_location: string | null
  publish_year: string | null
  current_frequency: string | null
  former_frequency: string | null
  physical_pages: string | null
  illustration_info: string | null
  dimensions: string | null
  accompanying_material: string | null
  isbn: string | null
  issn: string | null
  subject: string | null
  subject_type: string | null
  dewey_no: string | null
  call_number: string | null
  note_type: string | null
  notes: string | null
  online_location: string | null
  workflow_status: CatalogWorkflowStatus
  is_opac: boolean
  cover_url: string | null
  marc_tags: MarcTag[]
  collections_count: number
  available_count: number
}

export interface CollectionDetail {
  id: number
  barcode: string
  rfid: string | null
  no_induk: string | null
  worksheet_id?: number | null
  worksheet_name?: string | null
  tanggal_pengadaan: string | null
  media_name: string | null
  source_name: string | null
  source_detail: string | null
  category_name: string | null
  rule_name: string | null
  status_id: number
  status_label: string
  location_library_name: string | null
  location_name: string | null
  currency: string | null
  price: number | null
  serial_edition: string | null
  serial_publish_date: string | null
  serial_accompanying_material: string | null
  serial_other_info: string | null
  is_opac: boolean
  loan_duration_days: number
  quarantined_at: string | null
  catalog_id: number | null
  catalog: CollectionDetailCatalog | null
  history: Array<{
    id: number
    user_name: string
    action: string
    payload: Record<string, unknown> | null
    created_at: string | null
  }>
}

export interface UpdateCollectionPayload {
  barcode: string
  rfid?: string | null
  no_induk: string
  tanggal_pengadaan?: string | null
  media_name?: string | null
  source_name?: string | null
  source_detail?: string | null
  category_name?: string | null
  rule_name?: string | null
  status_id: number
  location_library_name?: string | null
  location_name?: string | null
  currency?: string | null
  price?: number | null
  serial_edition?: string | null
  serial_publish_date?: string | null
  serial_accompanying_material?: string | null
  serial_other_info?: string | null
  is_opac: boolean
  loan_duration_days: number
  worksheet_id?: number
  worksheet_name?: string
  title: string
  title_prefix?: string | null
  sub_title?: string | null
  responsibility_statement?: string | null
  former_title?: string | null
  author?: string | null
  author_type?: string | null
  additional_author?: string | null
  additional_author_type?: string | null
  publisher?: string | null
  publish_location?: string | null
  publish_year?: string | null
  current_frequency?: string | null
  former_frequency?: string | null
  physical_pages?: string | null
  illustration_info?: string | null
  dimensions?: string | null
  accompanying_material?: string | null
  isbn?: string | null
  issn?: string | null
  subject?: string | null
  subject_type?: string | null
  dewey_no?: string | null
  call_number?: string | null
  note_type?: string | null
  notes?: string | null
  online_location?: string | null
  workflow_status?: CatalogWorkflowStatus
}

export interface CatalogListItem {
  id: number
  bibid: string
  control_number: string
  worksheet_id?: number | null
  worksheet_name?: string | null
  title: string
  author: string | null
  publish_location?: string | null
  publisher: string | null
  publish_year: string | null
  physical_description?: string | null
  isbn: string | null
  subject: string | null
  dewey_no: string | null
  call_number: string | null
  workflow_status: CatalogWorkflowStatus
  is_opac: boolean
  collections_count: number
  digital_files_count: number
}

export interface CatalogDetail extends Omit<CatalogListItem, 'collections_count' | 'digital_files_count'> {
  publish_location: string | null
  cover_url: string | null
  marc_tags: MarcTag[]
  collections: Array<{
    id: number
    barcode: string
    no_induk: string | null
    call_number: string | null
    status_label: string
  }>
  digital_files: Array<{
    id: number
    file_name: string
    file_url: string
    file_type: string
    is_publish: boolean
  }>
}

export interface AuthoritySuggestion {
  subject: string
  dewey: string
  sample_call: string
}
