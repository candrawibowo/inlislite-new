<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import {
  Plus,
  Check,
  X,
  PackageCheck,
  Search,
  Loader2,
  Printer,
  ShoppingBasket,
  ArrowUp,
  ArrowDown,
  ArrowUpDown,
  Eye,
  EyeOff,
  ShieldAlert,
  RotateCcw,
  Upload,
  Download,
  FileSpreadsheet,
  SlidersHorizontal,
  MoreVertical,
} from 'lucide-vue-next'
import { acquisitionService } from '@/services/acquisitionService'
import { adminMediaService } from '@/services/adminMediaService'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import { WORKSHEET_OPTIONS } from '@/constants/worksheets'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import CollectionLabelPrintDialog from '@/components/CollectionLabelPrintDialog.vue'
import CardexImportPanel from './CardexImportPanel.vue'
import CollectionCreateView from './CollectionCreateView.vue'
import AcquisitionSourcesPanel from './AcquisitionSourcesPanel.vue'
import AcquisitionBasketPanel from './AcquisitionBasketPanel.vue'
import AcquisitionQuarantinePanel from './AcquisitionQuarantinePanel.vue'
import AcquisitionShipmentsPanel from './AcquisitionShipmentsPanel.vue'
import AcquisitionBindingPanel from './AcquisitionBindingPanel.vue'
import AcquisitionCardexPanel from './AcquisitionCardexPanel.vue'
import type { AcquisitionProposalItem, CollectionInventoryItem } from '@/types/api'

type AcquisitionTab =
  | 'sources'
  | 'entry'
  | 'inventory'
  | 'binding'
  | 'cardex'
  | 'proposals'
  | 'import'
  | 'basket'
  | 'quarantine'
  | 'shipments'

const route = useRoute()
const queryClient = useQueryClient()
const toast = useToast()

const activeTab = computed<AcquisitionTab>(() => {
  const t = String(route.query.tab ?? 'inventory')
  const valid: AcquisitionTab[] = [
    'sources',
    'entry',
    'inventory',
    'binding',
    'cardex',
    'proposals',
    'import',
    'basket',
    'quarantine',
    'shipments',
  ]
  return valid.includes(t as AcquisitionTab) ? (t as AcquisitionTab) : 'inventory'
})

function loadBasket(): CollectionInventoryItem[] {
  try {
    const raw = localStorage.getItem('inislite_collection_basket')
    if (!raw) return []
    const parsed: unknown = JSON.parse(raw)
    return Array.isArray(parsed) ? (parsed as CollectionInventoryItem[]) : []
  } catch {
    return []
  }
}

const basketItems = ref<CollectionInventoryItem[]>(loadBasket())

function saveBasket() {
  try {
    localStorage.setItem('inislite_collection_basket', JSON.stringify(basketItems.value))
  } catch {
    toast.error('Gagal menyimpan keranjang', 'Penyimpanan browser penuh atau tidak tersedia.')
  }
}

const isExportingCollections = ref(false)
async function handleExportCollections() {
  if (isExportingCollections.value) return
  isExportingCollections.value = true
  try {
    await task2Service.exportCollections()
  } catch (err) {
    toast.error(
      'Gagal mengekspor data',
      err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat mengunduh file Excel koleksi.',
    )
  } finally {
    isExportingCollections.value = false
  }
}

function toggleBasketItem(item: CollectionInventoryItem) {
  const idx = basketItems.value.findIndex((b) => b.id === item.id)
  if (idx >= 0) {
    basketItems.value.splice(idx, 1)
    toast.info('Dikeluarkan dari Keranjang', `${item.barcode} dihapus dari Keranjang Koleksi.`)
  } else {
    basketItems.value.push(item)
    toast.success('Ditambahkan ke Keranjang', `${item.barcode} masuk ke Keranjang Koleksi.`)
  }
  saveBasket()
}

function isInBasket(id: number): boolean {
  return basketItems.value.some((b) => b.id === id)
}

// --- PROPOSALS ---
const proposalSearch = ref('')
const proposalStatus = ref('')
const proposalPage = ref(1)
const activeProposalDetail = ref<AcquisitionProposalItem | null>(null)
const openProposalMenuId = ref<number | null>(null)
const confirmProposalAction = ref<{ id: number; action: 'reject' | 'acquire'; copies?: number } | null>(null)

function toggleProposalMenu(id: number) {
  openProposalMenuId.value = openProposalMenuId.value === id ? null : id
}

function runProposalMenuAction(p: AcquisitionProposalItem, action: 'detail' | 'acquire' | 'reject') {
  openProposalMenuId.value = null
  if (action === 'detail') {
    activeProposalDetail.value = p
    return
  }
  if (action === 'acquire') {
    confirmProposalAction.value = { id: p.id, action: 'acquire', copies: p.copies_requested }
    return
  }
  confirmProposalAction.value = { id: p.id, action: 'reject' }
}
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const proposalKey = computed(() => [
  'acquisition-proposals',
  { page: proposalPage.value, search: proposalSearch.value, status: proposalStatus.value },
])

const proposalsQuery = useQuery({
  queryKey: proposalKey,
  enabled: computed(() => activeTab.value === 'proposals'),
  queryFn: () =>
    acquisitionService.listProposals({
      page: proposalPage.value,
      search: proposalSearch.value.trim() || undefined,
      status: proposalStatus.value || undefined,
    }),
})

// --- DAFTAR KOLEKSI ---
const invSearch = ref('')
const invWorksheetId = ref('')
const invStatusId = ref('')
const invIsOpac = ref('')
const invPerPage = ref(10)
const invPage = ref(1)
const invSort = ref('ID')
const invDir = ref<'asc' | 'desc'>('desc')
const selectedCollectionIds = ref<number[]>([])
const showQuarantineConfirm = ref(false)

const showFilterPanel = ref(false)
const activeFilterCount = computed(() => {
  let count = 0
  if (invWorksheetId.value) count += 1
  if (invStatusId.value) count += 1
  if (invIsOpac.value) count += 1
  return count
})

const hasActiveInvFilter = computed(
  () =>
    invSearch.value.trim() !== '' ||
    invWorksheetId.value !== '' ||
    invStatusId.value !== '' ||
    invIsOpac.value !== '',
)

function resetInvFilters() {
  invSearch.value = ''
  invWorksheetId.value = ''
  invStatusId.value = ''
  invIsOpac.value = ''
  invPage.value = 1
  clearSelection()
}

const invKey = computed(() => [
  'acquisition-collections',
  {
    page: invPage.value,
    per_page: invPerPage.value,
    search: invSearch.value,
    worksheet_id: invWorksheetId.value,
    status_id: invStatusId.value,
    is_opac: invIsOpac.value,
    sort: invSort.value,
    dir: invDir.value,
  },
])

function toggleCollectionSort(col: string) {
  if (invSort.value === col) {
    invDir.value = invDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    invSort.value = col
    invDir.value = 'asc'
  }
  invPage.value = 1
}

const inventoryQuery = useQuery({
  queryKey: invKey,
  enabled: computed(() => activeTab.value === 'inventory'),
  queryFn: () =>
    acquisitionService.listCollections({
      page: invPage.value,
      per_page: invPerPage.value,
      search: invSearch.value.trim() || undefined,
      worksheet_id: invWorksheetId.value ? Number(invWorksheetId.value) : undefined,
      status_id: invStatusId.value ? Number(invStatusId.value) : undefined,
      is_opac: invIsOpac.value !== '' ? invIsOpac.value : undefined,
      sort: invSort.value,
      dir: invDir.value,
    }),
})

const visibleCollections = computed<CollectionInventoryItem[]>(
  () => inventoryQuery.data.value?.data ?? [],
)

const allVisibleSelected = computed(
  () =>
    visibleCollections.value.length > 0 &&
    visibleCollections.value.every((c) => selectedCollectionIds.value.includes(c.id)),
)

function clearSelection() {
  selectedCollectionIds.value = []
}

function toggleSelectAll() {
  if (allVisibleSelected.value) {
    const visibleIds = new Set(visibleCollections.value.map((c) => c.id))
    selectedCollectionIds.value = selectedCollectionIds.value.filter((id) => !visibleIds.has(id))
  } else {
    const merged = new Set(selectedCollectionIds.value)
    for (const c of visibleCollections.value) {
      merged.add(c.id)
    }
    selectedCollectionIds.value = Array.from(merged)
  }
}

function toggleSelectRow(id: number) {
  const idx = selectedCollectionIds.value.indexOf(id)
  if (idx >= 0) {
    selectedCollectionIds.value.splice(idx, 1)
  } else {
    selectedCollectionIds.value.push(id)
  }
}

function addSelectedToBasket() {
  const selectedSet = new Set(selectedCollectionIds.value)
  let added = 0
  for (const item of visibleCollections.value) {
    if (selectedSet.has(item.id) && !isInBasket(item.id)) {
      basketItems.value.push(item)
      added += 1
    }
  }
  saveBasket()
  if (added > 0) {
    toast.success('Ditambahkan ke Keranjang', `${added} koleksi ditambahkan ke Keranjang Koleksi.`)
  } else {
    toast.info('Sudah di Keranjang', 'Semua koleksi yang dipilih sudah berada di Keranjang Koleksi.')
  }
  clearSelection()
}

const batchActionMutation = useMutation({
  mutationFn: (payload: { ids: number[]; action: 'opac_show' | 'opac_hide' | 'quarantine' }) =>
    acquisitionService.batchActionCollections(payload.ids, payload.action),
  onSuccess: (_res, vars) => {
    showQuarantineConfirm.value = false
    const count = vars.ids.length
    const labelMap = {
      opac_show: 'ditampilkan di OPAC',
      opac_hide: 'disembunyikan dari OPAC',
      quarantine: 'dipindahkan ke Karantina',
    }
    toast.success('Aksi Massal Berhasil', `${count} koleksi berhasil ${labelMap[vars.action]}.`)
    clearSelection()
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err) => {
    showQuarantineConfirm.value = false
    toast.error(
      'Gagal Memproses',
      err instanceof ApiClientError ? err.message : 'Gagal menjalankan aksi massal koleksi.',
    )
  },
})

function confirmBatchQuarantine() {
  if (selectedCollectionIds.value.length === 0) return
  batchActionMutation.mutate({
    ids: [...selectedCollectionIds.value],
    action: 'quarantine',
  })
}

watch(
  [activeTab, invPage, invPerPage, invSearch, invWorksheetId, invStatusId, invIsOpac],
  () => {
    clearSelection()
  },
)

// --- MODALS ---
const proposalDialog = ref<HTMLDialogElement | null>(null)
const proposalForm = ref({
  title: '',
  author: '',
  publisher: '',
  publish_year: '2026',
  isbn: '',
  copies_requested: 1,
  notes: '',
})

const createProposalMutation = useMutation({
  mutationFn: () =>
    acquisitionService.createProposal({
      title: proposalForm.value.title.trim(),
      author: proposalForm.value.author.trim() || undefined,
      publisher: proposalForm.value.publisher.trim() || undefined,
      publish_year: proposalForm.value.publish_year.trim() || undefined,
      isbn: proposalForm.value.isbn.trim() || undefined,
      copies_requested: proposalForm.value.copies_requested,
      notes: proposalForm.value.notes.trim() || undefined,
    }),
  onSuccess: () => {
    proposalDialog.value?.close()
    proposalForm.value = { title: '', author: '', publisher: '', publish_year: '2026', isbn: '', copies_requested: 1, notes: '' }
    feedback.value = { type: 'success', message: 'Usulan koleksi baru berhasil ditambahkan.' }
    queryClient.invalidateQueries({ queryKey: ['acquisition-proposals'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal membuat usulan.',
    }
  },
})

const actionProposalMutation = useMutation({
  mutationFn: (payload: { id: number; action: 'approve' | 'reject' | 'acquire'; copies?: number }) =>
    acquisitionService.updateProposal(payload.id, payload.action, payload.copies),
  onSuccess: (res, vars) => {
    if (vars.action === 'acquire') {
      const barcodes = res.data.barcodes?.join(', ') ?? '-'
      feedback.value = {
        type: 'success',
        message: `Usulan diterima ke Draft Akuisisi. Barcode dibuat: ${barcodes}`,
      }
      queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
      queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    } else {
      feedback.value = { type: 'success', message: 'Status usulan berhasil diperbarui.' }
    }
    queryClient.invalidateQueries({ queryKey: ['acquisition-proposals'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memproses usulan.',
    }
  },
})

const printDialog = ref<InstanceType<typeof CollectionLabelPrintDialog> | null>(null)

// --- IMPORT MODAL (Daftar Koleksi) ---
const showImportModal = ref(false)
const importExcelFile = ref<File | null>(null)
const importExcelInputRef = ref<HTMLInputElement | null>(null)
const importErrors = ref<string[]>([])
const importFeedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

function onInvExcelFileSelected(event: Event) {
  const input = event.target as HTMLInputElement
  importExcelFile.value = input.files?.[0] ?? null
  importFeedback.value = null
  importErrors.value = []
}

function downloadSampleCsv() {
  const csv = [
    'title,author,call_number',
    'Budidaya Kelapa Sawit Modern,"Pusat Penelitian Kelapa Sawit",633.851 PPK b',
    'Analisis Tanah Perkebunan Tropis,"Dr. Ir. Suryanto",631.4 SUR a',
  ].join('\n')
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = 'contoh-import-koleksi.csv'
  link.click()
  URL.revokeObjectURL(url)
}

async function downloadInvExcelTemplate() {
  try {
    await task2Service.downloadCollectionExcelTemplate()
  } catch (err) {
    importFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengunduh template Excel.',
    }
  }
}

const invImportExcelMutation = useMutation({
  mutationFn: () => {
    if (!importExcelFile.value) throw new Error('Pilih file Excel (.xlsx / .xls) terlebih dahulu.')
    return task2Service.importCollectionsExcel(importExcelFile.value)
  },
  onSuccess: (res) => {
    importFeedback.value = { type: 'success', message: res.message }
    importErrors.value = res.data.errors ?? []
    importExcelFile.value = null
    if (importExcelInputRef.value) importExcelInputRef.value.value = ''
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
    toast.success('Import koleksi selesai', res.message)
  },
  onError: (err) => {
    importFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengimpor file Excel.',
    }
  },
})

async function openPrintLabels(ids?: number[]) {
  try {
    const res = await adminMediaService.getCollectionLabelsPrint(ids, 'catalog')
    printDialog.value?.open(res.data)
  } catch (err) {
    toast.error('Gagal memuat data label', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan saat memuat label koleksi.')
  }
}

function proposalBadge(status: string) {
  if (status === 'ACQUIRED') return 'success'
  if (status === 'APPROVED') return 'primary'
  if (status === 'REJECTED') return 'danger'
  return 'warning'
}

function proposalStatusLabel(status: string): string {
  if (status === 'ACQUIRED') return 'Diakuisisi'
  if (status === 'APPROVED') return 'Disetujui'
  if (status === 'REJECTED') return 'Ditolak'
  return 'Usulan'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Akuisisi &amp; Pengadaan</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Kelola usulan koleksi, penerimaan pengadaan, dan pencatatan nomor induk serta barcode eksemplar.
        </p>
      </div>

      <div class="flex gap-2">
        <button
          v-if="activeTab === 'proposals'"
          type="button"
          class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]"
          @click="proposalDialog?.showModal()"
        >
          <Plus class="h-4 w-4" />
          Buat Usulan
        </button>
        <button
          v-else-if="activeTab === 'inventory'"
          type="button"
          class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @click="openPrintLabels()"
        >
          <Printer class="h-4 w-4" />
          Cetak Label
        </button>
        <RouterLink
          v-if="activeTab === 'inventory'"
          :to="{ name: 'collection-create' }"
          class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]"
        >
          <Plus class="h-4 w-4" />
          Tambah Koleksi
        </RouterLink>
      </div>
    </div>

    <div
      v-if="feedback"
      role="status"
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

    <!-- SUB-MENU KHUSUS -->
    <AcquisitionSourcesPanel v-if="activeTab === 'sources'" />

    <CollectionCreateView v-else-if="activeTab === 'entry'" :embedded="true" />

    <AcquisitionBasketPanel
      v-else-if="activeTab === 'basket'"
      :items="basketItems"
      @remove="(id) => { basketItems = basketItems.filter((b) => b.id !== id); saveBasket() }"
      @remove-many="(ids) => { const rm = new Set(ids); basketItems = basketItems.filter((b) => !rm.has(b.id)); saveBasket() }"
      @clear="() => { basketItems = []; saveBasket() }"
      @print-labels="(ids) => openPrintLabels(ids)"
    />

    <AcquisitionQuarantinePanel v-else-if="activeTab === 'quarantine'" />

    <AcquisitionShipmentsPanel v-else-if="activeTab === 'shipments'" />

    <!-- TAB: PROPOSALS (Sesuai Header INLISLite 3 koleksi-usulan/index) -->
    <template v-else-if="activeTab === 'proposals'">
      <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-lg sm:flex-1">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="proposalSearch"
            type="search"
            placeholder="Cari judul, pengarang, penerbit, atau ISBN..."
            aria-label="Cari usulan koleksi"
            class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
            @input="proposalPage = 1"
          />
        </div>
        <select
          v-model="proposalStatus"
          aria-label="Filter status usulan"
          class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @change="proposalPage = 1"
        >
          <option value="">Semua Status</option>
          <option value="PENDING">Usulan</option>
          <option value="APPROVED">Disetujui</option>
          <option value="ACQUIRED">Diakuisisi</option>
          <option value="REJECTED">Ditolak</option>
        </select>
      </div>

      <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="proposalsQuery.isLoading.value" class="p-8 text-center text-xs text-slate-500">
          Memuat daftar usulan...
        </div>
        <div
          v-else-if="proposalsQuery.data.value && proposalsQuery.data.value.data.length === 0"
          class="p-10 text-center text-xs text-slate-500"
        >
          Belum ada usulan koleksi sesuai filter.
        </div>
        <div
          v-else-if="proposalsQuery.data.value"
          tabindex="0"
          role="region"
          aria-label="Tabel Usulan Koleksi"
          class="table-region"
        >
          <table class="text-left text-xs">
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
              <tr>
                <th scope="col" class="px-3 py-3 font-semibold">#</th>
                <th scope="col" class="px-3 py-3 font-semibold">Judul</th>
                <th scope="col" class="px-3 py-3 font-semibold">Pengarang</th>
                <th scope="col" class="px-3 py-3 font-semibold">Penerbit</th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Tanggal Request</th>
                <th scope="col" class="px-3 py-3 font-semibold">Pengusul</th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Eksemplar</th>
                <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="(p, idx) in proposalsQuery.data.value.data" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-500">
                  {{ (proposalsQuery.data.value.meta.page - 1) * proposalsQuery.data.value.meta.per_page + idx + 1 }}
                </td>
                <td class="min-w-48 px-3 py-2.5 font-semibold text-slate-900 dark:text-slate-100">
                  {{ p.title }}
                </td>
                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ p.author ?? '-' }}</td>
                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">
                  {{ p.publisher ?? '-' }}<span v-if="p.publish_year"> ({{ p.publish_year }})</span>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">
                  {{ p.created_at ?? '-' }}
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ p.proposed_by }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ p.copies_requested }} eks</td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <StatusBadge :variant="proposalBadge(p.status)" :label="proposalStatusLabel(p.status)" />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                  <div v-if="confirmProposalAction?.id === p.id" class="inline-flex items-center gap-1.5">
                    <span class="text-[11px] font-medium" :class="confirmProposalAction.action === 'reject' ? 'text-rose-600' : 'text-emerald-700'">
                      {{ confirmProposalAction.action === 'reject' ? 'Tolak usulan?' : 'Terima & buat barcode?' }}
                    </span>
                    <button
                      type="button"
                      class="rounded-md px-2 py-1 text-[11px] font-semibold text-white"
                      :class="confirmProposalAction.action === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                      @click="actionProposalMutation.mutate({ id: p.id, action: confirmProposalAction.action, copies: confirmProposalAction.copies }); confirmProposalAction = null"
                    >
                      Ya
                    </button>
                    <button
                      type="button"
                      class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                      @click="confirmProposalAction = null"
                    >
                      Batal
                    </button>
                  </div>
                  <div v-else class="relative inline-flex items-center justify-end gap-1.5">
                    <!-- 1 Primary Contextual Action -->
                    <button
                      v-if="p.status === 'PENDING'"
                      type="button"
                      class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#008037] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#006B2E]"
                      @click="actionProposalMutation.mutate({ id: p.id, action: 'approve' })"
                    >
                      <Check class="h-3.5 w-3.5" />
                      Setujui
                    </button>
                    <button
                      v-else-if="p.status === 'APPROVED'"
                      type="button"
                      class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#008037] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#006B2E]"
                      @click="confirmProposalAction = { id: p.id, action: 'acquire', copies: p.copies_requested }"
                    >
                      <PackageCheck class="h-3.5 w-3.5" />
                      Terima
                    </button>
                    <button
                      v-else
                      type="button"
                      class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 px-2.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                      @click="activeProposalDetail = p"
                    >
                      <Eye class="h-3.5 w-3.5" />
                      Detail
                    </button>

                    <!-- Overflow Menu for Secondary & Destructive Actions -->
                    <div v-if="p.status === 'PENDING' || p.status === 'APPROVED'" class="relative">
                      <button
                        type="button"
                        :aria-label="`Aksi lainnya untuk ${p.title}`"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                        @click.stop="toggleProposalMenu(p.id)"
                      >
                        <MoreVertical class="h-4 w-4" />
                      </button>

                      <div
                        v-if="openProposalMenuId === p.id"
                        class="fixed inset-0 z-20"
                        @click="openProposalMenuId = null"
                      />

                      <div
                        v-if="openProposalMenuId === p.id"
                        role="menu"
                        class="absolute right-0 z-30 mt-1.5 w-44 rounded-xl border border-slate-200 bg-white p-1 text-left shadow-lg dark:border-slate-700 dark:bg-slate-900"
                      >
                        <button
                          type="button"
                          role="menuitem"
                          class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                          @click="runProposalMenuAction(p, 'detail')"
                        >
                          <Eye class="h-3.5 w-3.5 text-slate-400" />
                          Lihat Detail
                        </button>
                        <button
                          v-if="p.status === 'PENDING'"
                          type="button"
                          role="menuitem"
                          class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                          @click="runProposalMenuAction(p, 'acquire')"
                        >
                          <PackageCheck class="h-3.5 w-3.5 text-slate-400" />
                          Terima Langsung
                        </button>
                        <template v-if="p.status === 'PENDING'">
                          <div class="my-1 border-t border-slate-100 dark:border-slate-800" />
                          <button
                            type="button"
                            role="menuitem"
                            class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                            @click="runProposalMenuAction(p, 'reject')"
                          >
                            <X class="h-3.5 w-3.5" />
                            Tolak Usulan
                          </button>
                        </template>
                      </div>
                    </div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          v-if="proposalsQuery.data.value"
          :page="proposalPage"
          :per-page="proposalsQuery.data.value.meta.per_page"
          :total="proposalsQuery.data.value.meta.total"
          :total-pages="proposalsQuery.data.value.meta.total_pages"
          @update:page="proposalPage = $event"
        />
      </section>
    </template>

    <!-- TAB 2: DAFTAR KOLEKSI (Sesuai Header INLISLite v3) -->
    <template v-else-if="activeTab === 'inventory'">
      <div class="relative flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-lg sm:flex-1">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="invSearch"
            type="search"
            placeholder="Cari barcode, nomor induk, judul, pengarang, call number..."
            aria-label="Cari daftar koleksi"
            class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
            @input="invPage = 1"
          />
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
          <!-- Tombol Filter Terpadu -->
          <div class="relative">
            <button
              type="button"
              :aria-expanded="showFilterPanel"
              class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3.5 text-xs font-semibold transition"
              :class="
                activeFilterCount > 0 || showFilterPanel
                  ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:border-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                  : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800'
              "
              @click="showFilterPanel = !showFilterPanel"
            >
              <SlidersHorizontal class="h-3.5 w-3.5" />
              Filter
              <span
                v-if="activeFilterCount > 0"
                class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#008037] px-1 text-[10px] font-bold text-white"
              >
                {{ activeFilterCount }}
              </span>
            </button>

            <!-- Popover Panel Filter -->
            <div
              v-if="showFilterPanel"
              role="region"
              aria-label="Filter daftar koleksi"
              class="absolute right-0 z-30 mt-2 w-80 space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg dark:border-slate-700 dark:bg-slate-900"
            >
              <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Filter Koleksi</p>
                <button
                  type="button"
                  aria-label="Tutup filter"
                  class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                  @click="showFilterPanel = false"
                >
                  <X class="h-3.5 w-3.5" />
                </button>
              </div>

              <div class="space-y-2.5">
                <div>
                  <label for="filter-worksheet" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Jenis Bahan</label>
                  <select
                    id="filter-worksheet"
                    v-model="invWorksheetId"
                    class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                    @change="invPage = 1"
                  >
                    <option value="">Semua Jenis Bahan</option>
                    <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="String(ws.id)">
                      {{ ws.shortLabel }}
                    </option>
                  </select>
                </div>

                <div>
                  <label for="filter-status" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Status Ketersediaan</label>
                  <select
                    id="filter-status"
                    v-model="invStatusId"
                    class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                    @change="invPage = 1"
                  >
                    <option value="">Semua Status</option>
                    <option value="1">Tersedia</option>
                    <option value="5">Dipinjam</option>
                    <option value="3">Rusak / Karantina</option>
                  </select>
                </div>

                <div>
                  <label for="filter-opac" class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Tampilan OPAC</label>
                  <select
                    id="filter-opac"
                    v-model="invIsOpac"
                    class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                    @change="invPage = 1"
                  >
                    <option value="">Semua OPAC</option>
                    <option value="1">Tampil di OPAC</option>
                    <option value="0">Disembunyikan</option>
                  </select>
                </div>
              </div>

              <div class="flex items-center justify-between border-t border-slate-100 pt-2.5 dark:border-slate-800">
                <button
                  type="button"
                  :disabled="!hasActiveInvFilter"
                  class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 disabled:opacity-40 dark:text-slate-300 dark:hover:bg-slate-800"
                  @click="resetInvFilters"
                >
                  <RotateCcw class="h-3 w-3" />
                  Reset
                </button>
                <button
                  type="button"
                  class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
                  @click="showFilterPanel = false"
                >
                  Terapkan
                </button>
              </div>
            </div>
          </div>

          <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg bg-[#008037] px-3.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
            @click="showImportModal = true"
          >
            <Upload class="h-3.5 w-3.5" />
            Import
          </button>

          <button
            type="button"
            :disabled="isExportingCollections"
            class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="handleExportCollections"
          >
            <Loader2 v-if="isExportingCollections" class="h-3.5 w-3.5 animate-spin" />
            <Download v-else class="h-3.5 w-3.5" />
            {{ isExportingCollections ? 'Menyiapkan...' : 'Export Excel Koleksi' }}
          </button>
        </div>
      </div>

      <!-- Contextual Batch Action Bar -->
      <div
        v-if="selectedCollectionIds.length > 0"
        role="region"
        aria-label="Aksi massal koleksi"
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/90 px-4 py-2.5 text-sm dark:border-blue-900/60 dark:bg-blue-950/50"
      >
        <p class="font-semibold text-blue-900 dark:text-emerald-200">
          {{ selectedCollectionIds.length }} koleksi dipilih
        </p>
        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            :disabled="batchActionMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-800 dark:bg-slate-900 dark:text-emerald-300"
            @click="batchActionMutation.mutate({ ids: [...selectedCollectionIds], action: 'opac_show' })"
          >
            <Eye class="h-3.5 w-3.5" />
            Tampil OPAC
          </button>
          <button
            type="button"
            :disabled="batchActionMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            @click="batchActionMutation.mutate({ ids: [...selectedCollectionIds], action: 'opac_hide' })"
          >
            <EyeOff class="h-3.5 w-3.5" />
            Sembunyikan OPAC
          </button>
          <button
            type="button"
            :disabled="batchActionMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-300 bg-white px-3 py-1.5 text-xs font-medium text-[#008037] hover:bg-[#E6F4EC] disabled:opacity-50 dark:border-blue-800 dark:bg-slate-900 dark:text-emerald-300"
            @click="addSelectedToBasket"
          >
            <ShoppingBasket class="h-3.5 w-3.5" />
            Masukan ke Keranjang
          </button>
          <button
            type="button"
            :disabled="batchActionMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            @click="openPrintLabels([...selectedCollectionIds])"
          >
            <Printer class="h-3.5 w-3.5" />
            Cetak Label
          </button>
          <button
            type="button"
            :disabled="batchActionMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-300"
            @click="showQuarantineConfirm = true"
          >
            <ShieldAlert class="h-3.5 w-3.5" />
            Karantina
          </button>
          <button
            type="button"
            class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-[#D1EAD9]/70 dark:text-slate-300 dark:hover:bg-blue-900/40"
            @click="clearSelection"
          >
            Batal
          </button>
        </div>
      </div>

      <!-- Inline Quarantine Confirmation Modal -->
      <div
        v-if="showQuarantineConfirm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="batch-quarantine-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
          <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
              <ShieldAlert class="h-5 w-5" />
            </div>
            <div>
              <h2 id="batch-quarantine-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                Konfirmasi Karantina Koleksi
              </h2>
              <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Pindahkan <strong>{{ selectedCollectionIds.length }} koleksi</strong> yang dipilih ke daftar Karantina? Koleksi ini tidak akan tampil di OPAC sampai dipulihkan.
              </p>
            </div>
          </div>
          <div class="mt-6 flex justify-end gap-2">
            <button
              type="button"
              :disabled="batchActionMutation.isPending.value"
              class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
              @click="showQuarantineConfirm = false"
            >
              Batal
            </button>
            <button
              type="button"
              :disabled="batchActionMutation.isPending.value"
              class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
              @click="confirmBatchQuarantine"
            >
              <Loader2 v-if="batchActionMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
              Ya, Karantina
            </button>
          </div>
        </div>
      </div>

      <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="inventoryQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
          Memuat daftar koleksi...
        </div>
        <div
          v-else-if="inventoryQuery.data.value"
          tabindex="0"
          role="region"
          aria-label="Daftar Koleksi"
          class="table-region"
        >
          <table class="text-left text-xs">
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
              <tr>
                <th scope="col" class="w-10 px-3 py-3 text-center">
                  <input
                    type="checkbox"
                    :checked="allVisibleSelected"
                    :disabled="visibleCollections.length === 0"
                    aria-label="Pilih semua koleksi di halaman ini"
                    class="h-4 w-4 cursor-pointer rounded border-slate-300 text-[#008037] focus:ring-[#008037]"
                    @change="toggleSelectAll"
                  />
                </th>
                <th scope="col" class="px-3 py-3 font-semibold">#</th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('NomorBarcode')">
                    <span>No Barcode</span>
                    <ArrowUp v-if="invSort === 'NomorBarcode' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'NomorBarcode' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('TanggalPengadaan')">
                    <span>Tanggal Pengadaan</span>
                    <ArrowUp v-if="invSort === 'TanggalPengadaan' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'TanggalPengadaan' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('NoInduk')">
                    <span>Nomor Induk</span>
                    <ArrowUp v-if="invSort === 'NoInduk' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'NoInduk' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('DataBib')">
                    <span>Data Bibliografis</span>
                    <ArrowUp v-if="invSort === 'DataBib' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'DataBib' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Media_id')">
                    <span>Bentuk Fisik</span>
                    <ArrowUp v-if="invSort === 'Media_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Media_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Source_id')">
                    <span>Jenis Sumber</span>
                    <ArrowUp v-if="invSort === 'Source_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Source_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Category_id')">
                    <span>Kategori</span>
                    <ArrowUp v-if="invSort === 'Category_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Category_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Rule_id')">
                    <span>Akses</span>
                    <ArrowUp v-if="invSort === 'Rule_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Rule_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Status_id')">
                    <span>Ketersediaan</span>
                    <ArrowUp v-if="invSort === 'Status_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Status_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Location_Library_id')">
                    <span>Lokasi Perpustakaan</span>
                    <ArrowUp v-if="invSort === 'Location_Library_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Location_Library_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('Location_id')">
                    <span>Lokasi Ruang</span>
                    <ArrowUp v-if="invSort === 'Location_id' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'Location_id' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="inline-flex items-center gap-1 hover:text-[#008037]" @click="toggleCollectionSort('ISOPAC')">
                    <span>OPAC</span>
                    <ArrowUp v-if="invSort === 'ISOPAC' && invDir === 'asc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowDown v-else-if="invSort === 'ISOPAC' && invDir === 'desc'" class="h-3 w-3 text-[#008037]" />
                    <ArrowUpDown v-else class="h-3 w-3 text-slate-400/70" />
                  </button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Keranjang</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="inventoryQuery.data.value.data.length === 0">
                <td colspan="15" class="px-6 py-10 text-center text-sm text-slate-500">
                  Data koleksi tidak ditemukan.
                </td>
              </tr>
              <tr
                v-for="(c, idx) in inventoryQuery.data.value.data"
                :key="c.id"
                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                :class="selectedCollectionIds.includes(c.id) ? 'bg-[#E6F4EC]/50 dark:bg-blue-950/20' : ''"
              >
                <td class="px-3 py-2.5 text-center">
                  <input
                    type="checkbox"
                    :checked="selectedCollectionIds.includes(c.id)"
                    :aria-label="`Pilih koleksi ${c.barcode}`"
                    class="h-4 w-4 cursor-pointer rounded border-slate-300 text-[#008037] focus:ring-[#008037]"
                    @change="toggleSelectRow(c.id)"
                  />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-500">
                  {{ (inventoryQuery.data.value.meta.page - 1) * inventoryQuery.data.value.meta.per_page + idx + 1 }}
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#008037] dark:text-emerald-400">
                  <RouterLink
                    :to="{ name: 'collection-detail', params: { id: c.id } }"
                    class="hover:underline"
                    :title="`Edit koleksi ${c.barcode}`"
                  >
                    {{ c.barcode }}
                  </RouterLink>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ c.tanggal_pengadaan ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono">{{ c.no_induk ?? '-' }}</td>
                <td class="min-w-60 px-3 py-2.5">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ c.title }}</p>
                    <span
                      v-if="c.worksheet_name"
                      class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                    >
                      {{ c.worksheet_name }}
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500">
                    {{ c.author ?? '-' }} • {{ c.publisher ?? '-' }} ({{ c.publish_year ?? '-' }}) • <span class="font-mono">{{ c.call_number ?? 'DRAFT' }}</span>
                  </p>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.media_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.source_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.category_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.rule_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <StatusBadge
                    :variant="c.status_id === 1 ? 'success' : c.status_id === 3 ? 'danger' : 'warning'"
                    :label="c.status_label"
                  />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.location_library_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.location_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <StatusBadge :variant="c.is_opac ? 'success' : 'neutral'" :label="c.is_opac ? 'Tampil' : 'Tidak'" />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-medium transition"
                    :class="
                      isInBasket(c.id)
                        ? 'border-blue-300 bg-[#E6F4EC] text-[#008037] dark:border-blue-800 dark:bg-blue-950/40'
                        : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'
                    "
                    @click="toggleBasketItem(c)"
                  >
                    <ShoppingBasket class="h-3 w-3" />
                    {{ isInBasket(c.id) ? 'Di Keranjang' : 'Keranjang' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div
          v-if="inventoryQuery.data.value"
          class="flex flex-col gap-2 border-t border-slate-200 px-4 py-2 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
        >
          <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <label for="inv-per-page">Tampilkan</label>
            <select
              id="inv-per-page"
              v-model.number="invPerPage"
              class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
              @change="invPage = 1"
            >
              <option :value="10">10 / hal</option>
              <option :value="25">25 / hal</option>
              <option :value="50">50 / hal</option>
              <option :value="100">100 / hal</option>
            </select>
          </div>

          <PaginationBar
            class="border-t-0 px-0 py-0"
            :page="invPage"
            :per-page="inventoryQuery.data.value.meta.per_page"
            :total="inventoryQuery.data.value.meta.total"
            :total-pages="inventoryQuery.data.value.meta.total_pages"
            @update:page="invPage = $event"
          />
        </div>
      </section>
    </template>

    <!-- TAB: JILID KOLEKSI (Bundel Multi-Eksemplar ala INLISLite 3) -->
    <AcquisitionBindingPanel v-else-if="activeTab === 'binding'" />

    <!-- TAB: KARDEKS TERBITAN BERKALA (3-Level Nested View ala INLISLite 3) -->
    <AcquisitionCardexPanel v-else-if="activeTab === 'cardex'" />

    <!-- TAB: IMPORT -->
    <CardexImportPanel v-else mode="import" />

    <!-- Dialog Buat Usulan -->
    <dialog
      ref="proposalDialog"
      aria-labelledby="new-proposal-title"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
        <h2 id="new-proposal-title" class="text-base font-semibold">Usulan Koleksi Baru</h2>
        <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="proposalDialog?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <form class="space-y-3 p-6" @submit.prevent="createProposalMutation.mutate()">
        <div>
          <label class="mb-1 block text-xs font-medium">Judul Koleksi *</label>
          <input v-model="proposalForm.title" required placeholder="Masukkan judul usulan koleksi..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-medium">Pengarang</label>
            <input v-model="proposalForm.author" placeholder="Masukkan nama pengarang..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">ISBN</label>
            <input v-model="proposalForm.isbn" placeholder="Masukkan ISBN..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
          <div>
            <label class="mb-1 block text-xs font-medium">Penerbit</label>
            <input v-model="proposalForm.publisher" placeholder="Masukkan penerbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Tahun</label>
            <input v-model="proposalForm.publish_year" placeholder="cth: 2026" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Jumlah Eks</label>
            <input v-model.number="proposalForm.copies_requested" type="number" min="1" max="20" placeholder="1" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium">Catatan</label>
          <textarea v-model="proposalForm.notes" rows="2" placeholder="Alasan pengadaan atau catatan tambahan (opsional)..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-sm dark:border-slate-700" @click="proposalDialog?.close()">Batal</button>
          <button type="submit" :disabled="createProposalMutation.isPending.value" class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]">
            <Loader2 v-if="createProposalMutation.isPending.value" class="h-4 w-4 animate-spin" />
            Simpan Usulan
          </button>
        </div>
      </form>
    </dialog>

    <!-- Modal Import Koleksi & Contoh Format -->
    <div
      v-if="showImportModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="inv-import-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
          <div class="flex items-center gap-2">
            <FileSpreadsheet class="h-4 w-4 text-[#008037]" />
            <h2 id="inv-import-title" class="text-base font-semibold">Import Koleksi (Excel / Template)</h2>
          </div>
          <button
            type="button"
            aria-label="Tutup"
            class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="showImportModal = false"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div
          v-if="importFeedback"
          role="status"
          class="rounded-lg border px-3.5 py-2.5 text-xs font-medium"
          :class="
            importFeedback.type === 'success'
              ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
              : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
          "
        >
          {{ importFeedback.message }}
        </div>

        <!-- Langkah 1: Contoh Format & Unduh Template -->
        <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">
              1. Unduh Template &amp; Contoh Format Upload
            </p>
            <div class="flex flex-wrap gap-2">
              <button
                type="button"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="downloadInvExcelTemplate"
              >
                <Download class="h-3.5 w-3.5 text-[#008037]" />
                Template Excel (AACR)
              </button>
              <button
                type="button"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="downloadSampleCsv"
              >
                <Download class="h-3.5 w-3.5 text-emerald-600" />
                Contoh CSV
              </button>
            </div>
          </div>

          <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <table class="w-full text-left text-[11px]">
              <thead class="bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <tr>
                  <th class="px-3 py-1.5 font-semibold">title</th>
                  <th class="px-3 py-1.5 font-semibold">author</th>
                  <th class="px-3 py-1.5 font-semibold">call_number</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-mono text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                <tr>
                  <td class="px-3 py-1.5 font-sans">Budidaya Kelapa Sawit Modern</td>
                  <td class="px-3 py-1.5 font-sans">Pusat Penelitian Kelapa Sawit</td>
                  <td class="px-3 py-1.5">633.851 PPK b</td>
                </tr>
                <tr>
                  <td class="px-3 py-1.5 font-sans">Analisis Tanah Perkebunan Tropis</td>
                  <td class="px-3 py-1.5 font-sans">Dr. Ir. Suryanto</td>
                  <td class="px-3 py-1.5">631.4 SUR a</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p class="text-[11px] text-slate-500">
            Format Excel resmi menggunakan template AACR2 INLISLite (maksimal 200 baris per upload). Untuk upload CSV massal juga tersedia di tab <strong>Import Data dari Excel</strong>.
          </p>
        </div>

        <!-- Langkah 2: Upload File Excel -->
        <div class="space-y-2.5">
          <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">
            2. Pilih File Excel (.xlsx / .xls)
          </p>
          <input
            ref="importExcelInputRef"
            type="file"
            accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#E6F4EC] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @change="onInvExcelFileSelected"
          />
          <ul
            v-if="importErrors.length > 0"
            class="max-h-32 space-y-1 overflow-y-auto rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300"
          >
            <li v-for="(err, idx) in importErrors" :key="idx">{{ err }}</li>
          </ul>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
            @click="showImportModal = false"
          >
            Tutup
          </button>
          <button
            type="button"
            :disabled="!importExcelFile || invImportExcelMutation.isPending.value"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:cursor-not-allowed disabled:opacity-50"
            @click="invImportExcelMutation.mutate()"
          >
            <Loader2 v-if="invImportExcelMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
            <Upload v-else class="h-3.5 w-3.5" />
            {{ invImportExcelMutation.isPending.value ? 'Mengimpor...' : 'Proses Import Excel' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Detail Usulan Koleksi -->
    <div
      v-if="activeProposalDetail"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-slate-800">
          <h3 class="text-sm font-bold">Detail Usulan Koleksi</h3>
          <button type="button" aria-label="Tutup" class="rounded p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="activeProposalDetail = null">
            <X class="h-4 w-4" />
          </button>
        </div>
        <dl class="grid grid-cols-3 gap-x-3 gap-y-2.5 text-xs">
          <dt class="font-semibold text-slate-500">Judul</dt>
          <dd class="col-span-2 font-semibold text-slate-900 dark:text-white">{{ activeProposalDetail.title }}</dd>
          <dt class="font-semibold text-slate-500">Pengarang</dt>
          <dd class="col-span-2">{{ activeProposalDetail.author ?? '-' }}</dd>
          <dt class="font-semibold text-slate-500">Penerbit</dt>
          <dd class="col-span-2">{{ activeProposalDetail.publisher ?? '-' }}</dd>
          <dt class="font-semibold text-slate-500">Tahun Terbit</dt>
          <dd class="col-span-2">{{ activeProposalDetail.publish_year ?? '-' }}</dd>
          <dt class="font-semibold text-slate-500">ISBN</dt>
          <dd class="col-span-2 font-mono">{{ activeProposalDetail.isbn ?? '-' }}</dd>
          <dt class="font-semibold text-slate-500">Tanggal Request</dt>
          <dd class="col-span-2">{{ activeProposalDetail.created_at ?? '-' }}</dd>
          <dt class="font-semibold text-slate-500">Pengusul</dt>
          <dd class="col-span-2">{{ activeProposalDetail.proposed_by }}</dd>
          <dt class="font-semibold text-slate-500">Jumlah Eksemplar</dt>
          <dd class="col-span-2">{{ activeProposalDetail.copies_requested }} eks</dd>
          <dt class="font-semibold text-slate-500">Status</dt>
          <dd class="col-span-2">
            <StatusBadge :variant="proposalBadge(activeProposalDetail.status)" :label="proposalStatusLabel(activeProposalDetail.status)" />
          </dd>
          <dt class="font-semibold text-slate-500">Catatan</dt>
          <dd class="col-span-2 whitespace-pre-line text-slate-600 dark:text-slate-300">{{ activeProposalDetail.notes || '-' }}</dd>
        </dl>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
          <div class="flex items-center gap-2">
            <button
              v-if="activeProposalDetail.status === 'PENDING'"
              type="button"
              class="h-9 rounded-lg px-3 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
              @click="confirmProposalAction = { id: activeProposalDetail.id, action: 'reject' }; activeProposalDetail = null"
            >
              Tolak Usulan
            </button>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800" @click="activeProposalDetail = null">
              Tutup
            </button>
            <button
              v-if="activeProposalDetail.status === 'PENDING'"
              type="button"
              class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E]"
              @click="actionProposalMutation.mutate({ id: activeProposalDetail.id, action: 'approve' }); activeProposalDetail = null"
            >
              <Check class="h-3.5 w-3.5" />
              Setujui
            </button>
            <button
              v-else-if="activeProposalDetail.status === 'APPROVED'"
              type="button"
              class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E]"
              @click="confirmProposalAction = { id: activeProposalDetail.id, action: 'acquire', copies: activeProposalDetail.copies_requested }; activeProposalDetail = null"
            >
              <PackageCheck class="h-3.5 w-3.5" />
              Terima Koleksi
            </button>
          </div>
        </div>
      </div>
    </div>

    <CollectionLabelPrintDialog ref="printDialog" />
  </div>
</template>
