<script setup lang="ts">
import { ref, computed, watch, defineAsyncComponent } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import {
  Search,
  Edit3,
  Globe,
  Archive,
  RotateCcw,
  Sparkles,
  Plus,
  Trash2,
  FileText,
  X,
  Loader2,
  Upload,
  Download,
  Printer,
  ChevronDown,
  EyeOff,
  Eye,
  ShoppingBasket,
  FileSpreadsheet,
} from 'lucide-vue-next'
import { useToast } from '@/composables/useToast'
import { catalogService } from '@/services/catalogService'
import { adminMediaService } from '@/services/adminMediaService'
import { autoCompressUpload, formatCompressionSummary } from '@/utils/fileCompress'
import { task2Service } from '@/services/task2Service'
import { parity100Service } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'
const CatalogArticlesPanel = defineAsyncComponent(() => import('./CatalogArticlesPanel.vue'))
const CatalogCopyPanel = defineAsyncComponent(() => import('./CatalogCopyPanel.vue'))
const CatalogDigitalFilesPanel = defineAsyncComponent(() => import('./CatalogDigitalFilesPanel.vue'))
const CatalogEntryPanel = defineAsyncComponent(() => import('./CatalogEntryPanel.vue'))
const CatalogExportTagPanel = defineAsyncComponent(() => import('./CatalogExportTagPanel.vue'))
import type { AuthoritySuggestion, CatalogDetail, CatalogListItem, MarcTag } from '@/types/api'

const queryClient = useQueryClient()
const route = useRoute()
const router = useRouter()
const toast = useToast()

type CatalogSubTab =
  | 'entry'
  | 'copy'
  | 'catalogs'
  | 'export-tag'
  | 'digital'
  | 'basket'
  | 'quarantine'
  | 'articles'

const mainTab = computed<CatalogSubTab>(() => {
  const t = String(route.query.tab ?? 'catalogs')
  const valid: CatalogSubTab[] = [
    'entry',
    'copy',
    'catalogs',
    'export-tag',
    'digital',
    'basket',
    'quarantine',
    'articles',
  ]
  return valid.includes(t as CatalogSubTab) ? (t as CatalogSubTab) : 'catalogs'
})

const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)

const showImportMarcModal = ref(false)
const marcImportText = ref('245 10 $a Contoh Judul Katalog MARC\n100 1  $a Nama Pengarang\n020    $a 978-602-000-001-0\n082 04 $a 020\n260    $a Jakarta : $b Perpusnas Press, $c 2026.\n650  4 $a Ilmu Perpustakaan')

const importMarcMutation = useMutation({
  mutationFn: () => task2Service.importMarc(marcImportText.value),
  onSuccess: (res) => {
    showImportMarcModal.value = false
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal mengimpor MARC.' }
  },
})

async function handleExportMarc() {
  const res = await task2Service.exportMarc()
  const blob = new Blob([JSON.stringify(res.data, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = 'inlislite-marc-export.json'
  link.click()
  URL.revokeObjectURL(url)
}

const search = ref('')
const statusFilter = ref(typeof route.query.status === 'string' ? route.query.status : '')
const page = ref(1)
const perPage = ref(10)

watch(
  mainTab,
  (tab) => {
    if (tab === 'quarantine') {
      statusFilter.value = 'KARANTINA'
      page.value = 1
    } else if (tab === 'catalogs' && statusFilter.value === 'KARANTINA' && !route.query.status) {
      statusFilter.value = ''
      page.value = 1
    }
  },
  { immediate: true },
)
const selectedIds = ref<number[]>([])
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

function loadCatalogBasket(): CatalogListItem[] {
  try {
    const raw = localStorage.getItem('inislite_catalog_basket')
    if (!raw) return []
    const parsed: unknown = JSON.parse(raw)
    return Array.isArray(parsed) ? (parsed as CatalogListItem[]) : []
  } catch {
    return []
  }
}

const basketItems = ref<CatalogListItem[]>(loadCatalogBasket())

function saveCatalogBasket() {
  try {
    localStorage.setItem('inislite_catalog_basket', JSON.stringify(basketItems.value))
  } catch {
    toast.error('Gagal menyimpan keranjang', 'Penyimpanan browser penuh atau tidak tersedia.')
  }
}

function addSelectedToBasket() {
  const rows = catalogsQuery.data.value?.data ?? []
  const toAdd = rows.filter((c) => selectedIds.value.includes(c.id))
  let added = 0
  for (const item of toAdd) {
    if (!basketItems.value.some((b) => b.id === item.id)) {
      basketItems.value.push(item)
      added++
    }
  }
  saveCatalogBasket()
  selectedIds.value = []
  toast.success(
    added > 0 ? `${added} katalog masuk keranjang` : 'Sudah ada di keranjang',
    added > 0 ? 'Buka tab Keranjang Katalog untuk menindaklanjuti.' : 'Semua katalog terpilih sudah tersimpan di keranjang.',
  )
}

function removeSelectedFromBasket() {
  const before = basketItems.value.length
  basketItems.value = basketItems.value.filter((b) => !selectedIds.value.includes(b.id))
  const removed = before - basketItems.value.length
  saveCatalogBasket()
  selectedIds.value = []
  toast.info('Dikeluarkan dari keranjang', `${removed} katalog dihapus dari Keranjang Katalog.`)
}

function clearCatalogBasket() {
  basketItems.value = []
  saveCatalogBasket()
  selectedIds.value = []
  toast.info('Keranjang dikosongkan', 'Seluruh item Keranjang Katalog telah dihapus.')
}

const actionMenuOpen = ref(false)
const actionMenuSearch = ref('')
const confirmBatchQuarantine = ref(false)
const confirmBatchDeletePermanent = ref(false)
const confirmRestoreCatalog = ref<CatalogListItem | null>(null)
const isActionBusy = ref(false)

const restoreSingleMutation = useMutation({
  mutationFn: (id: number) => catalogService.batchAction('restore', [id]),
  onSuccess: () => {
    const title = confirmRestoreCatalog.value?.title ?? 'Katalog'
    confirmRestoreCatalog.value = null
    toast.success('Berhasil dipulihkan', `"${title}" berhasil dipulihkan dari karantina ke tahap Katalogisasi.`)
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    confirmRestoreCatalog.value = null
    toast.error(
      'Gagal memulihkan katalog',
      err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat memulihkan katalog.',
    )
  },
})

interface CatalogActionOption {
  key:
    | 'opac_show'
    | 'opac_hide'
    | 'print_cards'
    | 'add_basket'
    | 'remove_basket'
    | 'quarantine'
    | 'restore'
    | 'delete_permanent'
    | 'export_selected'
    | 'export_all'
    | 'send_to_cataloging'
    | 'publish'
  label: string
  description: string
  icon: unknown
  requiresSelection: boolean
  danger?: boolean
  showInTabs?: CatalogSubTab[]
  hideInTabs?: CatalogSubTab[]
}

const catalogActionOptions = computed<CatalogActionOption[]>(() => {
  if (mainTab.value === 'basket') {
    return [
      { key: 'opac_show', label: 'Tampil di OPAC', description: 'Tayangkan katalog terpilih di OPAC', icon: Globe, requiresSelection: true },
      { key: 'opac_hide', label: 'Jangan tampil di OPAC', description: 'Sembunyikan katalog terpilih dari OPAC', icon: EyeOff, requiresSelection: true },
      { key: 'print_cards', label: 'Cetak Kartu Katalog', description: 'Cetak kartu katalog untuk item terpilih', icon: Printer, requiresSelection: true, hideInTabs: ['catalogs'] },
      { key: 'remove_basket', label: 'Hapus dari Keranjang Katalog', description: 'Hapus item terpilih dari keranjang', icon: Trash2, requiresSelection: true },
      { key: 'quarantine', label: 'Karantina Data', description: 'Pindahkan katalog terpilih ke karantina', icon: Archive, requiresSelection: true, danger: true },
    ]
  }

  return [
    { key: 'opac_show', label: 'Tampil di OPAC', description: 'Tayangkan katalog terpilih di OPAC', icon: Globe, requiresSelection: true, hideInTabs: ['quarantine'] },
    { key: 'opac_hide', label: 'Jangan tampil di OPAC', description: 'Sembunyikan katalog terpilih dari OPAC', icon: EyeOff, requiresSelection: true, hideInTabs: ['quarantine'] },
    { key: 'print_cards', label: 'Cetak Kartu Katalog', description: 'Cetak kartu katalog untuk item terpilih', icon: Printer, requiresSelection: true, hideInTabs: ['catalogs'] },
    { key: 'add_basket', label: 'Masukkan ke Keranjang Katalog', description: 'Simpan sementara ke daftar tindak lanjut', icon: ShoppingBasket, requiresSelection: true, hideInTabs: ['basket', 'quarantine'] },
    { key: 'quarantine', label: 'Karantina Data', description: 'Pindahkan katalog terpilih ke karantina', icon: Archive, requiresSelection: true, danger: true, hideInTabs: ['quarantine'] },
    { key: 'restore', label: 'Pulihkan dari Karantina', description: 'Kembalikan katalog ke tahap katalogisasi', icon: RotateCcw, requiresSelection: true, showInTabs: ['quarantine'] },
    { key: 'delete_permanent', label: 'Hapus Permanen', description: 'Hapus permanen katalog dari karantina', icon: Trash2, requiresSelection: true, danger: true, showInTabs: ['quarantine'] },
    { key: 'export_selected', label: 'Export Data Katalog Terpilih', description: 'Unduh Excel untuk item terpilih', icon: FileSpreadsheet, requiresSelection: true },
    { key: 'export_all', label: 'Export Semua Katalog', description: 'Unduh seluruh data katalog (Excel)', icon: Download, requiresSelection: false },
    { key: 'send_to_cataloging', label: 'Kirim ke Katalogisasi', description: 'Ubah status ke tahap katalogisasi', icon: Edit3, requiresSelection: true, hideInTabs: ['quarantine'] },
    { key: 'publish', label: 'Publish ke Siap Layan', description: 'Validasi & tayangkan ke Siap Layan', icon: Globe, requiresSelection: true, hideInTabs: ['quarantine'] },
  ]
})

const confirmClearBasket = ref(false)

const filteredCatalogActions = computed(() => {
  const q = actionMenuSearch.value.trim().toLowerCase()
  return catalogActionOptions.value.filter((opt) => {
    if (opt.showInTabs && !opt.showInTabs.includes(mainTab.value)) return false
    if (opt.hideInTabs && opt.hideInTabs.includes(mainTab.value)) return false
    if (!q) return true
    return opt.label.toLowerCase().includes(q) || opt.description.toLowerCase().includes(q)
  })
})

async function executeCatalogAction(key: CatalogActionOption['key']) {
  actionMenuOpen.value = false
  actionMenuSearch.value = ''

  if (key === 'export_all') {
    isActionBusy.value = true
    try {
      await task2Service.exportCatalogTagsExcel()
      toast.success('Export selesai', 'File Excel seluruh katalog berhasil diunduh.')
    } catch (err) {
      toast.error('Gagal mengekspor katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat mengunduh Excel.')
    } finally {
      isActionBusy.value = false
    }
    return
  }

  if (selectedIds.value.length === 0) {
    toast.info('Pilih katalog dulu', 'Centang minimal 1 katalog pada tabel untuk menjalankan aksi ini.')
    return
  }

  if (key === 'export_selected') {
    isActionBusy.value = true
    try {
      await task2Service.exportCatalogTagsExcel(selectedIds.value)
      toast.success('Export terpilih selesai', `${selectedIds.value.length} katalog berhasil diekspor ke Excel.`)
    } catch (err) {
      toast.error('Gagal mengekspor katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat mengunduh Excel.')
    } finally {
      isActionBusy.value = false
    }
    return
  }

  if (key === 'print_cards') {
    isActionBusy.value = true
    try {
      const results = await Promise.all(selectedIds.value.map((id) => parity100Service.getCatalogCardPrint(id)))
      const cards = results.map((r) => r.data)
      if (cards.length === 1) {
        printDialog.value?.open('catalog-card', 'Cetak Kartu Katalog Standar', cards[0])
      } else {
        printDialog.value?.open('catalog-cards', `Cetak ${cards.length} Kartu Katalog`, cards)
      }
    } catch (err) {
      toast.error('Gagal memuat kartu katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat menyiapkan kartu katalog.')
    } finally {
      isActionBusy.value = false
    }
    return
  }

  if (key === 'add_basket') {
    addSelectedToBasket()
    return
  }

  if (key === 'remove_basket') {
    removeSelectedFromBasket()
    return
  }

  if (key === 'quarantine') {
    confirmBatchQuarantine.value = true
    return
  }

  if (key === 'delete_permanent') {
    confirmBatchDeletePermanent.value = true
    return
  }

  batchMutation.mutate(key)
}

const queryKey = computed(() => ['catalogs', { page: page.value, perPage: perPage.value, search: search.value, status: statusFilter.value }])

const catalogsQuery = useQuery({
  queryKey,
  queryFn: () =>
    catalogService.list({
      page: page.value,
      per_page: perPage.value,
      search: search.value.trim() || undefined,
      workflow_status: statusFilter.value || undefined,
    }),
})

// --- BATCH ACTIONS (No reload) ---
const batchMutation = useMutation({
  mutationFn: (action: 'opac_show' | 'opac_hide' | 'send_to_cataloging' | 'quarantine' | 'restore' | 'delete_permanent' | 'publish') =>
    catalogService.batchAction(action, selectedIds.value),
  onSuccess: (res, action) => {
    const processedIds = [...selectedIds.value]
    if (action === 'quarantine' || action === 'delete_permanent') {
      basketItems.value = basketItems.value.filter((b) => !processedIds.includes(b.id))
      saveCatalogBasket()
    } else if (action === 'opac_show' || action === 'publish') {
      basketItems.value = basketItems.value.map((b) =>
        processedIds.includes(b.id)
          ? { ...b, is_opac: true, workflow_status: action === 'publish' ? 'SIAP_LAYAN' : b.workflow_status }
          : b,
      )
      saveCatalogBasket()
    } else if (action === 'opac_hide') {
      basketItems.value = basketItems.value.map((b) =>
        processedIds.includes(b.id) ? { ...b, is_opac: false } : b,
      )
      saveCatalogBasket()
    }
    confirmBatchQuarantine.value = false
    confirmBatchDeletePermanent.value = false
    feedback.value = { type: 'success', message: `${res.data.affected_count} katalog berhasil diproses.` }
    selectedIds.value = []
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    confirmBatchQuarantine.value = false
    confirmBatchDeletePermanent.value = false
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Batch action gagal.' }
  },
})

function formatPublication(c: CatalogListItem): string {
  const loc = c.publish_location?.trim() || ''
  const pub = c.publisher?.trim() || ''
  const yr = c.publish_year?.trim() || ''
  const left = [loc, pub].filter(Boolean).join(' : ')
  const full = [left, yr].filter(Boolean).join(', ')
  return full || '-'
}

function resetFilters() {
  search.value = ''
  if (mainTab.value !== 'quarantine') {
    statusFilter.value = ''
  }
  page.value = 1
}

const allVisibleSelected = computed(() => {
  const rows = displayedCatalogs.value
  return rows.length > 0 && rows.every((c) => selectedIds.value.includes(c.id))
})

function toggleSelectAll() {
  const visibleIds = displayedCatalogs.value.map((c) => c.id)
  if (allVisibleSelected.value) {
    selectedIds.value = selectedIds.value.filter((id) => !visibleIds.includes(id))
  } else {
    selectedIds.value = Array.from(new Set([...selectedIds.value, ...visibleIds]))
  }
}

function toggleSelect(id: number) {
  if (selectedIds.value.includes(id)) {
    selectedIds.value = selectedIds.value.filter((i) => i !== id)
  } else {
    selectedIds.value.push(id)
  }
}

// --- MARC EDITOR MODAL ---
const editorDialog = ref<HTMLDialogElement | null>(null)
const editorTab = ref<'structured' | 'marc' | 'assets'>('structured')
const editingDetail = ref<CatalogDetail | null>(null)
const editorError = ref('')
const suggestions = ref<AuthoritySuggestion[]>([])
const digitalForm = ref({ file_name: '', file_url: '', file_type: 'PDF' })

function openDetailPage(id: number) {
  router.push({ name: 'catalog-detail', params: { id } })
}

// Keep unused reference suppressed while legacy modal markup remains
void (async function _unusedOpenEditor(id: number) {
  editorError.value = ''
  editorTab.value = 'structured'
  try {
    const res = await catalogService.get(id)
    editingDetail.value = res.data
    editorDialog.value?.showModal()
  } catch (err) {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal membuka detail katalog.',
    }
  }
})

async function loadAuthoritySuggestions() {
  const q = editingDetail.value?.subject ?? ''
  const res = await catalogService.suggestAuthority(q)
  suggestions.value = res.data
}

function applySuggestion(item: AuthoritySuggestion) {
  if (!editingDetail.value) return
  editingDetail.value.subject = item.subject
  editingDetail.value.dewey_no = item.dewey
  const authorCode = (editingDetail.value.author ?? 'XXX').slice(0, 3).toUpperCase()
  const titleChar = (editingDetail.value.title ?? 'a').slice(0, 1).toLowerCase()
  editingDetail.value.call_number = `${item.sample_call} ${authorCode} ${titleChar}`
  suggestions.value = []
}

function addMarcTag() {
  editingDetail.value?.marc_tags.push({ tag: '500', ind1: ' ', ind2: ' ', value: '$a ' })
}

function removeMarcTag(index: number) {
  editingDetail.value?.marc_tags.splice(index, 1)
}

const saveCatalogMutation = useMutation({
  mutationFn: async () => {
    if (!editingDetail.value) return
    return catalogService.update(editingDetail.value.id, {
      title: editingDetail.value.title,
      author: editingDetail.value.author,
      publisher: editingDetail.value.publisher,
      publish_location: editingDetail.value.publish_location,
      publish_year: editingDetail.value.publish_year,
      isbn: editingDetail.value.isbn,
      subject: editingDetail.value.subject,
      dewey_no: editingDetail.value.dewey_no,
      call_number: editingDetail.value.call_number,
      workflow_status: editingDetail.value.workflow_status,
      marc_tags: editingDetail.value.marc_tags as MarcTag[],
    })
  },
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Metadata katalog MARC berhasil disimpan.' }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan katalog.'
  },
})

const publishCatalogMutation = useMutation({
  mutationFn: (id: number) => catalogService.publish(id),
  onSuccess: () => {
    editorDialog.value?.close()
    feedback.value = { type: 'success', message: 'Katalog berhasil dipublikasikan ke Siap Layan & OPAC.' }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal publish katalog.'
  },
})

const addDigitalMutation = useMutation({
  mutationFn: () => {
    if (!editingDetail.value) throw new Error('No catalog selected')
    return catalogService.addDigitalAsset(editingDetail.value.id, {
      file_name: digitalForm.value.file_name.trim(),
      file_url: digitalForm.value.file_url.trim(),
      file_type: digitalForm.value.file_type,
    })
  },
  onSuccess: async () => {
    digitalForm.value = { file_name: '', file_url: '', file_type: 'PDF' }
    if (editingDetail.value) {
      const refreshed = await catalogService.get(editingDetail.value.id)
      editingDetail.value = refreshed.data
    }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
})

const isCompressingUpload = ref(false)

async function handleCoverUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || !editingDetail.value) return
  editorError.value = ''
  isCompressingUpload.value = true
  try {
    const compressed = await autoCompressUpload(file, 'cover')
    const res = await adminMediaService.uploadCatalogCover(editingDetail.value.id, compressed.file)
    editingDetail.value.cover_url = res.data.cover_url
    feedback.value = {
      type: 'success',
      message: `Cover katalog berhasil diunggah. ${formatCompressionSummary(compressed)}`,
    }
  } catch (err) {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal mengunggah cover katalog.'
  } finally {
    isCompressingUpload.value = false
    input.value = ''
  }
}

async function handleDigitalFileUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || !editingDetail.value) return
  editorError.value = ''
  isCompressingUpload.value = true
  try {
    const compressed = await autoCompressUpload(file, 'digital')
    await adminMediaService.uploadCatalogDigitalFile(editingDetail.value.id, compressed.file)
    const refreshed = await catalogService.get(editingDetail.value.id)
    editingDetail.value = refreshed.data
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    feedback.value = {
      type: 'success',
      message: `File konten digital berhasil diunggah. ${formatCompressionSummary(compressed)}`,
    }
  } catch (err) {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal mengunggah file konten digital.'
  } finally {
    isCompressingUpload.value = false
    input.value = ''
  }
}

function statusBadgeVariant(status: string) {
  if (status === 'SIAP_LAYAN') return 'success'
  if (status === 'KARANTINA') return 'danger'
  if (status === 'KATALOGISASI') return 'primary'
  return 'warning'
}

function statusLabel(status: string): string {
  if (status === 'AKUISISI_DRAFT') return 'Draft'
  if (status === 'KATALOGISASI') return 'Katalogisasi'
  if (status === 'SIAP_LAYAN') return 'Tampil OPAC'
  if (status === 'KARANTINA') return 'Karantina'
  return status.replace(/_/g, ' ')
}

const pipelineTabs = [
  { value: '', label: 'Semua' },
  { value: 'AKUISISI_DRAFT', label: 'Draft' },
  { value: 'KATALOGISASI', label: 'Katalogisasi' },
  { value: 'SIAP_LAYAN', label: 'Tampil OPAC' },
  { value: 'KARANTINA', label: 'Karantina' },
]

const pageHeader = computed(() => {
  switch (mainTab.value) {
    case 'entry':
      return { title: 'Entri Katalog', subtitle: 'Pengisian data bibliografis katalog standar AACR2.' }
    case 'copy':
      return { title: 'Salin Katalog', subtitle: 'Salin metadata dari katalog yang sudah ada atau impor rekod MARC21.' }
    case 'export-tag':
      return { title: 'Export Data Tag Katalog', subtitle: 'Pilih katalog untuk mengekspor data tag MARC21.' }
    case 'digital':
      return { title: 'Daftar Konten Digital', subtitle: 'Daftar katalog yang memiliki berkas konten digital (PDF/EPUB/Audio/Video).' }
    case 'basket':
      return { title: 'Keranjang Katalog', subtitle: 'Daftar katalog yang ditandai untuk aksi batch (Publikasi OPAC / Karantina).' }
    case 'quarantine':
      return { title: 'Karantina Katalog', subtitle: 'Daftar katalog yang sedang dikarantina dan disembunyikan dari OPAC.' }
    case 'articles':
      return { title: 'Daftar Koleksi Artikel', subtitle: 'Pengelolaan artikel katalog, jurnal, dan terbitan berkala.' }
    default:
      return { title: 'Daftar Katalog', subtitle: 'Pengolahan metadata bibliografis, klasifikasi UDC, konten digital, dan publikasi ke OPAC.' }
  }
})

watch(
  [mainTab, () => catalogsQuery.data.value],
  ([tab, data]) => {
    if (tab === 'basket' && basketItems.value.length === 0 && !localStorage.getItem('inislite_catalog_basket_seeded') && data?.data?.length) {
      const sample = data.data.slice(0, 5)
      basketItems.value = sample
      saveCatalogBasket()
      try {
        localStorage.setItem('inislite_catalog_basket_seeded', '1')
      } catch {
        // ignore storage quota errors
      }
    }
  },
  { immediate: true },
)

const displayedCatalogs = computed(() => {
  if (mainTab.value === 'basket') {
    const q = search.value.trim().toLowerCase()
    if (!q) return basketItems.value
    return basketItems.value.filter(
      (c) =>
        c.title.toLowerCase().includes(q) ||
        (c.bibid ?? '').toLowerCase().includes(q) ||
        (c.author ?? '').toLowerCase().includes(q) ||
        (c.call_number ?? '').toLowerCase().includes(q),
    )
  }
  const rows = catalogsQuery.data.value?.data ?? []
  if (mainTab.value === 'digital') {
    return rows.filter((c) => c.digital_files_count > 0)
  }
  return rows
})
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">{{ pageHeader.title }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          {{ pageHeader.subtitle }}
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <template v-if="mainTab === 'basket' && basketItems.length > 0">
          <div v-if="confirmClearBasket" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs dark:border-rose-900/50 dark:bg-rose-950/40">
            <span class="font-medium text-rose-700 dark:text-rose-300">Kosongkan?</span>
            <button
              type="button"
              class="rounded bg-rose-600 px-2 py-0.5 text-[11px] font-semibold text-white hover:bg-rose-700"
              @click="clearCatalogBasket(); confirmClearBasket = false"
            >
              Ya
            </button>
            <button
              type="button"
              class="rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
              @click="confirmClearBasket = false"
            >
              Batal
            </button>
          </div>
          <button
            v-else
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:bg-slate-900"
            @click="confirmClearBasket = true"
          >
            <Trash2 class="h-3.5 w-3.5" />
            Kosongkan Keranjang ({{ basketItems.length }})
          </button>
        </template>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900"
          @click="showImportMarcModal = true"
        >
          Import MARC
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-medium"
          :class="
            mainTab === 'export-tag'
              ? 'bg-[#008037] text-white hover:bg-[#006B2E]'
              : 'border border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900'
          "
          @click="handleExportMarc"
        >
          <Download class="h-4 w-4" />
          Export MARC JSON
        </button>
      </div>
    </div>

    <div v-if="showImportMarcModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-xl space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-bold">Import Katalog Format MARC21</h3>
          <button type="button" class="text-xs text-slate-500" @click="showImportMarcModal = false">Tutup</button>
        </div>
        <p class="text-xs text-slate-500">Tempel rekod baris tag MARC21 (pisahkan antar judul dengan baris kosong).</p>
        <textarea v-model="marcImportText" rows="8" class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs" @click="showImportMarcModal = false">Batal</button>
          <button
            type="button"
            :disabled="importMarcMutation.isPending.value"
            class="rounded-lg bg-[#008037] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
            @click="importMarcMutation.mutate()"
          >
            {{ importMarcMutation.isPending.value ? 'Mengimpor...' : 'Proses Import MARC' }}
          </button>
        </div>
      </div>
    </div>

    <CatalogArticlesPanel v-if="mainTab === 'articles'" />

    <CatalogCopyPanel v-else-if="mainTab === 'copy'" />

    <CatalogExportTagPanel v-else-if="mainTab === 'export-tag'" />

    <CatalogDigitalFilesPanel v-else-if="mainTab === 'digital'" />

    <CatalogEntryPanel
      v-else-if="mainTab === 'entry'"
      :is-rda="false"
      @created="feedback = { type: 'success', message: $event }"
    />

    <template v-else>
    <!-- Pipeline Filter Pills / Context Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div
        v-if="mainTab === 'basket'"
        class="inline-flex items-center gap-2 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC]/80 px-3 py-1.5 text-xs font-medium text-[#005223] dark:border-blue-900/60 dark:bg-blue-950/40 dark:text-emerald-300"
      >
        <ShoppingBasket class="h-3.5 w-3.5 shrink-0" />
        <span>Mode Keranjang • <strong>{{ basketItems.length }}</strong> katalog siap ditindaklanjuti</span>
      </div>
      <div
        v-else-if="mainTab === 'quarantine'"
        class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50/80 px-3 py-1.5 text-xs font-medium text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
      >
        <Archive class="h-3.5 w-3.5 shrink-0" />
        <span>Mode Karantina • Disembunyikan dari OPAC</span>
      </div>
      <div v-else class="flex flex-wrap gap-1.5">
        <button
          v-for="tab in pipelineTabs"
          :key="tab.value"
          type="button"
          class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
          :class="
            statusFilter === tab.value
              ? 'bg-[#008037] text-white'
              : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
          "
          @click="statusFilter = tab.value; page = 1"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-72">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="search"
            type="search"
            placeholder="Cari judul, BIBID, ISBN, call number..."
            aria-label="Cari katalog"
            class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
            @input="page = 1"
          />
        </div>

        <!-- Unified Searchable Aksi Dropdown (INLISLite 3 Parity) -->
        <div class="relative">
          <button
            type="button"
            :disabled="isActionBusy || batchMutation.isPending.value"
            class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
            @click.stop="actionMenuOpen = !actionMenuOpen"
          >
            <Loader2 v-if="isActionBusy || batchMutation.isPending.value" class="h-3.5 w-3.5 animate-spin text-[#008037]" />
            <span>Aksi</span>
            <span
              v-if="selectedIds.length > 0"
              class="rounded-full bg-[#008037] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
            >
              {{ selectedIds.length }}
            </span>
            <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform" :class="actionMenuOpen ? 'rotate-180' : ''" />
          </button>

          <div
            v-if="actionMenuOpen"
            class="fixed inset-0 z-20"
            @click="actionMenuOpen = false; actionMenuSearch = ''"
          />

          <div
            v-if="actionMenuOpen"
            role="menu"
            class="absolute right-0 z-30 mt-2 w-72 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
          >
            <div class="border-b border-slate-100 p-2 dark:border-slate-800">
              <div class="relative">
                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="actionMenuSearch"
                  type="search"
                  placeholder="Cari aksi..."
                  aria-label="Cari aksi katalog"
                  class="h-8 w-full rounded-lg border border-slate-200 bg-slate-50 pl-8 pr-2.5 text-xs outline-none focus:border-[#008037] focus:bg-white dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
            </div>

            <div class="max-h-72 overflow-y-auto p-1.5">
              <div v-if="filteredCatalogActions.length === 0" class="px-3 py-4 text-center text-xs text-slate-500">
                Aksi tidak ditemukan.
              </div>
              <button
                v-for="opt in filteredCatalogActions"
                :key="opt.key"
                type="button"
                role="menuitem"
                :disabled="opt.requiresSelection && selectedIds.length === 0"
                class="flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-45"
                :class="
                  opt.danger
                    ? 'text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40'
                    : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800'
                "
                @click="executeCatalogAction(opt.key)"
              >
                <component :is="opt.icon" class="mt-0.5 h-3.5 w-3.5 shrink-0" :class="opt.danger ? 'text-rose-500' : 'text-slate-400'" />
                <span class="min-w-0 flex-1">
                  <span class="block text-xs font-semibold leading-tight">{{ opt.label }}</span>
                  <span class="mt-0.5 block text-[11px] leading-tight text-slate-500 dark:text-slate-400">{{ opt.description }}</span>
                </span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Batch Quarantine Confirmation Modal -->
    <div
      v-if="confirmBatchQuarantine"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmBatchQuarantine = false"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Karantina {{ selectedIds.length }} Katalog?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Katalog terpilih akan disembunyikan dari OPAC dan seluruh eksemplar terkait ikut dipindahkan ke karantina.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="confirmBatchQuarantine = false"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="batchMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
            @click="batchMutation.mutate('quarantine')"
          >
            {{ batchMutation.isPending.value ? 'Memproses...' : 'Ya, Karantina' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Batch Delete Permanent Confirmation Modal -->
    <div
      v-if="confirmBatchDeletePermanent"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmBatchDeletePermanent = false"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Hapus Permanen {{ selectedIds.length }} Katalog?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Katalog beserta seluruh eksemplar dan file konten digital terkait akan dihapus permanen dan tidak dapat dipulihkan.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="confirmBatchDeletePermanent = false"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="batchMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
            @click="batchMutation.mutate('delete_permanent')"
          >
            {{ batchMutation.isPending.value ? 'Menghapus...' : 'Ya, Hapus Permanen' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Single Restore Confirmation Modal -->
    <div
      v-if="confirmRestoreCatalog"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmRestoreCatalog = null"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pulihkan Katalog?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Katalog <strong>{{ confirmRestoreCatalog.title }}</strong> beserta eksemplar terkait akan dipulihkan dari karantina ke tahap <strong>Katalogisasi</strong>.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="confirmRestoreCatalog = null"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="restoreSingleMutation.isPending.value"
            class="h-9 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
            @click="restoreSingleMutation.mutate(confirmRestoreCatalog.id)"
          >
            {{ restoreSingleMutation.isPending.value ? 'Memulihkan...' : 'Ya, Pulihkan' }}
          </button>
        </div>
      </div>
    </div>

    <div
      v-if="feedback"
      role="alert"
      aria-live="polite"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- Table -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="mainTab !== 'basket' && catalogsQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
        Memuat data katalog...
      </div>
      <div v-else-if="mainTab !== 'basket' && catalogsQuery.isError.value" class="p-8 text-center text-xs text-rose-600 dark:text-rose-400">
        <p class="font-semibold">Gagal memuat daftar katalog.</p>
        <button
          type="button"
          class="mt-2 rounded-lg border border-rose-200 px-3 py-1.5 font-semibold hover:bg-rose-50 dark:border-rose-900"
          @click="catalogsQuery.refetch()"
        >
          Coba Lagi
        </button>
      </div>
      <div
        v-else
        tabindex="0"
        role="region"
        aria-label="Tabel Daftar Katalog"
        class="table-region"
      >
        <table class="w-full text-left text-xs">
          <thead
            class="text-[11px] uppercase tracking-wider"
            :class="
              mainTab === 'basket'
                ? 'bg-[#E6F4EC]/75 text-[#005223] dark:bg-blue-950/35 dark:text-emerald-300'
                : 'bg-slate-50 text-slate-500 dark:bg-slate-800/80 dark:text-slate-400'
            "
          >
            <tr>
              <th scope="col" class="w-9 px-3 py-2.5">
                <input
                  type="checkbox"
                  :checked="allVisibleSelected"
                  aria-label="Pilih semua katalog yang tampil"
                  class="h-4 w-4 rounded border-slate-300 text-[#008037]"
                  @change="toggleSelectAll"
                />
              </th>
              <th scope="col" class="w-9 px-2 py-2.5 font-medium">#</th>
              <th scope="col" class="whitespace-nowrap px-2.5 py-2.5 font-medium">BIBID</th>
              <th scope="col" class="px-2.5 py-2.5 font-medium">Judul</th>
              <th v-if="mainTab === 'quarantine'" scope="col" class="whitespace-nowrap px-2.5 py-2.5 font-medium">Edisi</th>
              <th scope="col" class="px-2.5 py-2.5 font-medium">{{ mainTab === 'quarantine' ? 'Penerbitan/Publikasi' : 'Publikasi' }}</th>
              <th scope="col" class="px-2.5 py-2.5 font-medium">Deskripsi Fisik</th>
              <th scope="col" class="px-2.5 py-2.5 font-medium">Subjek</th>
              <th scope="col" class="whitespace-nowrap px-2.5 py-2.5 font-medium">{{ mainTab === 'quarantine' ? 'Nomor Panggil' : 'No. Panggil' }}</th>
              <th v-if="mainTab === 'quarantine'" scope="col" class="whitespace-nowrap px-2.5 py-2.5 font-medium">Record Kreator</th>
              <template v-else>
                <th scope="col" class="whitespace-nowrap px-2.5 py-2.5 text-center font-medium">Konten Digital</th>
                <th scope="col" class="whitespace-nowrap px-2.5 py-2.5 text-center font-medium">Eksemplar</th>
              </template>
              <th scope="col" class="whitespace-nowrap px-2.5 py-2.5 text-center font-medium">Status</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-center font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="displayedCatalogs.length === 0">
              <td colspan="12" class="px-4 py-10 text-center text-sm text-slate-500">
                <p>
                  {{
                    mainTab === 'basket'
                      ? 'Keranjang katalog masih kosong. Centang katalog pada Daftar Katalog lalu pilih "Masukkan ke Keranjang Katalog".'
                      : 'Tidak ada katalog pada status ini.'
                  }}
                </p>
                <button
                  v-if="search || (mainTab !== 'quarantine' && statusFilter)"
                  type="button"
                  class="mt-3 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                  @click="resetFilters"
                >
                  Reset Pencarian &amp; Filter
                </button>
              </td>
            </tr>
            <tr v-for="(c, idx) in displayedCatalogs" :key="c.id" class="align-middle hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5">
                <input
                  type="checkbox"
                  :checked="selectedIds.includes(c.id)"
                  :aria-label="`Pilih katalog ${c.title}`"
                  class="h-4 w-4 rounded border-slate-300 text-[#008037]"
                  @change="toggleSelect(c.id)"
                />
              </td>
              <td class="px-2 py-2.5 tabular-nums text-slate-500">
                {{ mainTab === 'basket' ? idx + 1 : ((page - 1) * perPage) + idx + 1 }}
              </td>
              <td class="whitespace-nowrap px-2.5 py-2.5 font-mono text-[11px] font-semibold text-[#008037] dark:text-emerald-400">
                {{ c.bibid }}
              </td>
              <td class="max-w-[260px] px-2.5 py-2.5">
                <button
                  type="button"
                  class="text-left font-semibold leading-snug text-slate-900 hover:text-[#008037] hover:underline dark:text-white dark:hover:text-blue-400"
                  @click="openDetailPage(c.id)"
                >
                  {{ c.title }}
                </button>
                <p v-if="c.author" class="mt-0.5 text-[11px] text-slate-500">{{ c.author }}</p>
              </td>
              <td v-if="mainTab === 'quarantine'" class="whitespace-nowrap px-2.5 py-2.5 text-slate-600 dark:text-slate-300">
                -
              </td>
              <td class="max-w-[180px] px-2.5 py-2.5 text-slate-600 dark:text-slate-300">
                {{ formatPublication(c) }}
              </td>
              <td class="max-w-[140px] px-2.5 py-2.5 text-slate-600 dark:text-slate-300">
                {{ c.physical_description ?? '-' }}
              </td>
              <td class="max-w-[140px] px-2.5 py-2.5 text-slate-600 dark:text-slate-300">
                {{ c.subject ?? '-' }}
              </td>
              <td class="whitespace-nowrap px-2.5 py-2.5 font-mono text-[11px]">
                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ c.call_number ?? '-' }}</p>
                <p v-if="c.dewey_no" class="text-[10px] text-slate-500">UDC: {{ c.dewey_no }}</p>
              </td>
              <td v-if="mainTab === 'quarantine'" class="whitespace-nowrap px-2.5 py-2.5 text-slate-600 dark:text-slate-300">
                -
              </td>
              <template v-else>
                <td class="whitespace-nowrap px-2.5 py-2.5 text-center tabular-nums text-slate-700 dark:text-slate-300">
                  {{ c.digital_files_count }}
                </td>
                <td class="whitespace-nowrap px-2.5 py-2.5 text-center tabular-nums text-slate-700 dark:text-slate-300">
                  {{ c.collections_count }}
                </td>
              </template>
              <td class="whitespace-nowrap px-2.5 py-2.5 text-center">
                <StatusBadge :variant="statusBadgeVariant(c.workflow_status)" :label="statusLabel(c.workflow_status)" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-center">
                <button
                  v-if="mainTab === 'quarantine'"
                  type="button"
                  :disabled="restoreSingleMutation.isPending.value"
                  class="inline-flex h-7 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-950/60"
                  @click="confirmRestoreCatalog = c"
                >
                  <RotateCcw class="h-3.5 w-3.5" />
                  Pulihkan
                </button>
                <button
                  v-else
                  type="button"
                  class="inline-flex h-7 items-center gap-1 rounded-full border border-[#B3DFC5] bg-[#E6F4EC] px-3 text-xs font-semibold text-[#008037] transition-colors hover:bg-[#D1EAD9] dark:border-blue-900/60 dark:bg-blue-950/40 dark:text-emerald-300 dark:hover:bg-blue-950/60"
                  @click="openDetailPage(c.id)"
                >
                  <Eye class="h-3.5 w-3.5" />
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div
        v-if="catalogsQuery.data.value && mainTab !== 'basket'"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 dark:border-slate-800"
      >
        <label class="inline-flex items-center gap-2 text-xs text-slate-500">
          <span>Tampilkan:</span>
          <select
            v-model.number="perPage"
            class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            @change="page = 1"
          >
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </label>
        <PaginationBar
          :page="page"
          :per-page="catalogsQuery.data.value.meta.per_page"
          :total="catalogsQuery.data.value.meta.total"
          :total-pages="catalogsQuery.data.value.meta.total_pages"
          @update:page="page = $event"
        />
      </div>
    </section>
    </template>

    <!-- MARC Editor Dialog -->
    <dialog
      ref="editorDialog"
      aria-labelledby="marc-editor-title"
      class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div v-if="editingDetail" class="flex flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
          <div>
            <h2 id="marc-editor-title" class="text-base font-semibold">Editor Katalog MARC</h2>
            <p class="font-mono text-xs text-slate-500">{{ editingDetail.bibid }} • {{ editingDetail.workflow_status }}</p>
          </div>
          <button type="button" aria-label="Tutup editor" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="editorDialog?.close()">
            <X class="h-4 w-4" />
          </button>
        </div>

        <!-- Editor Sub-tabs -->
        <div class="flex gap-2 border-b border-slate-200 px-6 pt-3 dark:border-slate-800">
          <button
            type="button"
            class="border-b-2 pb-2.5 text-xs font-medium"
            :class="editorTab === 'structured' ? 'border-blue-600 text-[#008037]' : 'border-transparent text-slate-500'"
            @click="editorTab = 'structured'"
          >
            Form Terstruktur
          </button>
          <button
            type="button"
            class="border-b-2 pb-2.5 text-xs font-medium"
            :class="editorTab === 'marc' ? 'border-blue-600 text-[#008037]' : 'border-transparent text-slate-500'"
            @click="editorTab = 'marc'"
          >
            Raw MARC Tags ({{ editingDetail.marc_tags.length }})
          </button>
          <button
            type="button"
            class="border-b-2 pb-2.5 text-xs font-medium"
            :class="editorTab === 'assets' ? 'border-blue-600 text-[#008037]' : 'border-transparent text-slate-500'"
            @click="editorTab = 'assets'"
          >
            Eksemplar &amp; Konten Digital ({{ editingDetail.collections.length + editingDetail.digital_files.length }})
          </button>
        </div>

        <div class="max-h-[65vh] space-y-4 overflow-y-auto p-6">
          <div
            v-if="editorError"
            role="alert"
            class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
          >
            {{ editorError }}
          </div>

          <!-- Sub-tab 1: Structured Form -->
          <div v-if="editorTab === 'structured'" class="space-y-3">
            <div>
              <label class="mb-1 block text-xs font-medium">Judul (Tag 245) *</label>
              <input v-model="editingDetail.title" placeholder="Masukkan judul..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium">Pengarang (Tag 100)</label>
                <input v-model="editingDetail.author" placeholder="Masukkan pengarang..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">ISBN (Tag 020)</label>
                <input v-model="editingDetail.isbn" placeholder="Masukkan ISBN..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-medium">Penerbit (Tag 260$b)</label>
                <input v-model="editingDetail.publisher" placeholder="Masukkan penerbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">Kota Terbit</label>
                <input v-model="editingDetail.publish_location" placeholder="Masukkan kota terbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">Tahun</label>
                <input v-model="editingDetail.publish_year" placeholder="cth: 2025" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
            </div>

            <!-- Authority Suggest -->
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/40">
              <div class="mb-2 flex items-center justify-between">
                <span class="text-xs font-semibold">Tajuk Subjek &amp; Klasifikasi UDC</span>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-md bg-[#E6F4EC] px-2.5 py-1 text-xs font-medium text-[#006B2E] hover:bg-[#D1EAD9] dark:bg-emerald-500/15 dark:text-emerald-300"
                  @click="loadAuthoritySuggestions"
                >
                  <Sparkles class="h-3.5 w-3.5" />
                  Auto-Suggest Tajuk/UDC
                </button>
              </div>
              <div class="grid gap-3 sm:grid-cols-3">
                <input v-model="editingDetail.subject" placeholder="Subjek (Tag 650)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
                <input v-model="editingDetail.dewey_no" placeholder="No. Klas UDC" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
                <input v-model="editingDetail.call_number" placeholder="Call Number *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div v-if="suggestions.length > 0" class="mt-2 flex flex-wrap gap-1.5">
                <button
                  v-for="s in suggestions"
                  :key="s.dewey"
                  type="button"
                  class="rounded-full border border-[#B3DFC5] bg-white px-2.5 py-1 text-xs text-[#006B2E] hover:bg-[#E6F4EC] dark:border-blue-800 dark:bg-slate-900 dark:text-emerald-300"
                  @click="applySuggestion(s)"
                >
                  {{ s.dewey }} — {{ s.subject }}
                </button>
              </div>
            </div>
          </div>

          <!-- Sub-tab 2: Raw MARC Tags -->
          <div v-else-if="editorTab === 'marc'" class="space-y-2">
            <div v-for="(tag, idx) in editingDetail.marc_tags" :key="idx" class="flex items-center gap-2">
              <input v-model="tag.tag" aria-label="MARC Tag" placeholder="245" class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.ind1" aria-label="Indikator 1" placeholder="1" maxlength="1" class="w-10 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.ind2" aria-label="Indikator 2" placeholder="0" maxlength="1" class="w-10 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.value" aria-label="Subruas MARC" placeholder="$a Nilai subruas..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <button type="button" aria-label="Hapus tag" class="rounded p-1.5 text-slate-400 hover:text-rose-600" @click="removeMarcTag(idx)">
                <Trash2 class="h-4 w-4" />
              </button>
            </div>
            <button type="button" class="inline-flex items-center gap-1 text-xs font-medium text-[#008037] hover:underline" @click="addMarcTag">
              <Plus class="h-3.5 w-3.5" />
              Tambah Ruas Tag MARC
            </button>
          </div>

          <!-- Sub-tab 3: Eksemplar & Konten Digital -->
          <div v-else class="space-y-4">
            <div>
              <h3 class="mb-2 text-xs font-semibold uppercase text-slate-500">Eksemplar Terkait</h3>
              <p v-if="editingDetail.collections.length === 0" class="text-xs text-slate-500">Belum ada eksemplar fisik.</p>
              <ul v-else class="space-y-1.5">
                <li
                  v-for="col in editingDetail.collections"
                  :key="col.id"
                  class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-800"
                >
                  <span class="font-mono">{{ col.barcode }} ({{ col.no_induk }}) • {{ col.call_number }}</span>
                  <StatusBadge variant="neutral" :label="col.status_label" />
                </li>
              </ul>
            </div>

            <div>
              <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase text-slate-500">Cover &amp; Konten Digital</h3>
                <div class="flex gap-2">
                  <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <Upload class="h-3.5 w-3.5" />
                    Upload Cover
                    <input type="file" accept="image/*" class="hidden" @change="handleCoverUpload" />
                  </label>
                  <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-xs font-medium text-white hover:bg-[#006B2E]" :class="isCompressingUpload ? 'pointer-events-none opacity-60' : ''">
                    <Loader2 v-if="isCompressingUpload" class="h-3.5 w-3.5 animate-spin" />
                    <Upload v-else class="h-3.5 w-3.5" />
                    {{ isCompressingUpload ? 'Mengompresi & Mengunggah...' : 'Upload File Fisik (PDF/EPUB)' }}
                    <input type="file" accept=".pdf,.epub,.mp3,.mp4,.txt" class="hidden" :disabled="isCompressingUpload" @change="handleDigitalFileUpload" />
                  </label>
                </div>
              </div>
              <img
                v-if="editingDetail.cover_url"
                :src="editingDetail.cover_url"
                alt="Cover katalog"
                class="mb-3 h-28 rounded-lg border border-slate-200 object-cover dark:border-slate-800"
              />
              <ul v-if="editingDetail.digital_files.length > 0" class="mb-3 space-y-1.5">
                <li
                  v-for="f in editingDetail.digital_files"
                  :key="f.id"
                  class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-800"
                >
                  <span class="inline-flex items-center gap-1.5">
                    <FileText class="h-3.5 w-3.5 text-[#008037]" />
                    {{ f.file_name }} ({{ f.file_type }})
                  </span>
                  <span class="font-mono text-[11px] text-slate-500">{{ f.file_url }}</span>
                </li>
              </ul>
              <form class="flex flex-wrap gap-2" @submit.prevent="addDigitalMutation.mutate()">
                <input v-model="digitalForm.file_name" required placeholder="Nama file (cth: buku.pdf)" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950" />
                <input v-model="digitalForm.file_url" required placeholder="URL / path storage" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950" />
                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700 dark:bg-slate-700">
                  Tautkan File
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-6 py-4 dark:border-slate-800">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
            @click="publishCatalogMutation.mutate(editingDetail.id)"
          >
            <Globe class="h-4 w-4" />
            Publish ke Siap Layan &amp; OPAC
          </button>

          <div class="flex gap-2">
            <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-sm dark:border-slate-700" @click="editorDialog?.close()">Tutup</button>
            <button
              type="button"
              :disabled="saveCatalogMutation.isPending.value"
              class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]"
              @click="saveCatalogMutation.mutate()"
            >
              <Loader2 v-if="saveCatalogMutation.isPending.value" class="h-4 w-4 animate-spin" />
              Simpan Perubahan
            </button>
          </div>
        </div>
      </div>
    </dialog>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
