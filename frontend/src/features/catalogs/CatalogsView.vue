<script setup lang="ts">
import { ref, computed, watch } from 'vue'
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
  Copy,
  Download,
  Printer,
} from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { adminMediaService } from '@/services/adminMediaService'
import { task2Service } from '@/services/task2Service'
import { parity100Service } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'
import CatalogArticlesPanel from './CatalogArticlesPanel.vue'
import CatalogCopyPanel from './CatalogCopyPanel.vue'
import CatalogExportTagPanel from './CatalogExportTagPanel.vue'
import type { AuthoritySuggestion, CatalogDetail, MarcTag } from '@/types/api'

const queryClient = useQueryClient()
const route = useRoute()
const router = useRouter()

type CatalogSubTab =
  | 'entry'
  | 'entry-rda'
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
    'entry-rda',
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

const newEntryForm = ref({
  title: '',
  author: '',
  publisher: '',
  publish_year: String(new Date().getFullYear()),
  isbn: '',
  subject: '',
  dewey_no: '',
  call_number: '',
})

const createEntryMutation = useMutation({
  mutationFn: () =>
    catalogService.create({
      title: newEntryForm.value.title.trim(),
      author: newEntryForm.value.author.trim() || undefined,
      publisher: newEntryForm.value.publisher.trim() || undefined,
      publish_year: newEntryForm.value.publish_year.trim() || undefined,
      isbn: newEntryForm.value.isbn.trim() || undefined,
      subject: newEntryForm.value.subject.trim() || undefined,
      dewey_no: newEntryForm.value.dewey_no.trim() || undefined,
      call_number: newEntryForm.value.call_number.trim() || undefined,
    }),
  onSuccess: (res) => {
    newEntryForm.value = {
      title: '',
      author: '',
      publisher: '',
      publish_year: String(new Date().getFullYear()),
      isbn: '',
      subject: '',
      dewey_no: '',
      call_number: '',
    }
    feedback.value = { type: 'success', message: `Katalog baru (${res.data.bibid}) berhasil dibuat.` }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    router.push({ name: 'catalogs', query: { tab: 'catalogs' } })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal membuat katalog.' }
  },
})

const copyCatalogMutation = useMutation({
  mutationFn: (id: number) => task2Service.copyCatalog(id),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: `${res.message} (${res.data.bibid})` }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
})

const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)

async function openCatalogCardPrint(id: number) {
  try {
    const res = await parity100Service.getCatalogCardPrint(id)
    printDialog.value?.open('catalog-card', 'Cetak Kartu Katalog Standar', res.data)
  } catch (err) {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal memuat kartu katalog.' }
  }
}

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

const queryKey = computed(() => ['catalogs', { page: page.value, search: search.value, status: statusFilter.value }])

const catalogsQuery = useQuery({
  queryKey,
  queryFn: () =>
    catalogService.list({
      page: page.value,
      search: search.value.trim() || undefined,
      workflow_status: statusFilter.value || undefined,
    }),
})

// --- BATCH ACTIONS (No reload) ---
const batchMutation = useMutation({
  mutationFn: (action: 'send_to_cataloging' | 'quarantine' | 'restore' | 'publish') =>
    catalogService.batchAction(action, selectedIds.value),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: `${res.data.affected_count} katalog berhasil diproses.` }
    selectedIds.value = []
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Batch action gagal.' }
  },
})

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

async function openEditor(id: number) {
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
}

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

async function handleCoverUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || !editingDetail.value) return
  editorError.value = ''
  try {
    const res = await adminMediaService.uploadCatalogCover(editingDetail.value.id, file)
    editingDetail.value.cover_url = res.data.cover_url
    feedback.value = { type: 'success', message: 'Cover katalog berhasil diunggah.' }
  } catch (err) {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal mengunggah cover katalog.'
  } finally {
    input.value = ''
  }
}

async function handleDigitalFileUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || !editingDetail.value) return
  editorError.value = ''
  try {
    await adminMediaService.uploadCatalogDigitalFile(editingDetail.value.id, file)
    const refreshed = await catalogService.get(editingDetail.value.id)
    editingDetail.value = refreshed.data
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  } catch (err) {
    editorError.value = err instanceof ApiClientError ? err.message : 'Gagal mengunggah file konten digital.'
  } finally {
    input.value = ''
  }
}

function statusBadgeVariant(status: string) {
  if (status === 'SIAP_LAYAN') return 'success'
  if (status === 'KARANTINA') return 'danger'
  if (status === 'KATALOGISASI') return 'primary'
  return 'warning'
}

const pipelineTabs = [
  { value: '', label: 'Semua' },
  { value: 'AKUISISI_DRAFT', label: 'Draft Akuisisi' },
  { value: 'KATALOGISASI', label: 'Katalogisasi' },
  { value: 'SIAP_LAYAN', label: 'Siap Layan' },
  { value: 'KARANTINA', label: 'Karantina' },
]

const pageHeader = computed(() => {
  switch (mainTab.value) {
    case 'entry':
      return { title: 'Entri Katalog', subtitle: 'Pengisian data bibliografis katalog standar AACR2.' }
    case 'entry-rda':
      return { title: 'Entri Katalog (RDA)', subtitle: 'Pengisian data bibliografis katalog standar Resource Description and Access (RDA).' }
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
      return { title: 'Daftar Katalog', subtitle: 'Pengolahan metadata MARC21, tajuk kendali DDC, konten digital, dan publikasi ke OPAC.' }
  }
})

const displayedCatalogs = computed(() => {
  const rows = catalogsQuery.data.value?.data ?? []
  if (mainTab.value === 'digital') {
    return rows.filter((c) => c.digital_files_count > 0)
  }
  if (mainTab.value === 'basket') {
    return rows.filter((c) => selectedIds.value.includes(c.id))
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
        <button
          v-if="mainTab === 'basket' && selectedIds.length > 0"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:bg-slate-900"
          @click="selectedIds = []"
        >
          Kosongkan Keranjang
        </button>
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
              ? 'bg-[#2563EB] text-white hover:bg-[#1D4ED8]'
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
            class="rounded-lg bg-[#2563EB] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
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

    <!-- ENTRI KATALOG (AACR / RDA) -->
    <section
      v-else-if="mainTab === 'entry' || mainTab === 'entry-rda'"
      class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-slate-800">
        <div>
          <h2 class="text-base font-semibold">
            {{ mainTab === 'entry-rda' ? 'Entri Katalog (RDA)' : 'Entri Katalog (AACR2)' }}
          </h2>
          <p class="text-xs text-slate-500">
            {{
              mainTab === 'entry-rda'
                ? 'Form pengkatalogan berbasis standar Resource Description and Access (RDA).'
                : 'Form pengkatalogan bibliografis standar AACR2.'
            }}
          </p>
        </div>
        <StatusBadge
          :variant="mainTab === 'entry-rda' ? 'primary' : 'neutral'"
          :label="mainTab === 'entry-rda' ? 'Standar RDA' : 'Standar AACR2'"
        />
      </div>

      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="createEntryMutation.mutate()">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-semibold">Judul Utama *</label>
          <input v-model="newEntryForm.title" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Tajuk Pengarang</label>
          <input v-model="newEntryForm.author" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">ISBN / ISSN</label>
          <input v-model="newEntryForm.isbn" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Penerbit</label>
          <input v-model="newEntryForm.publisher" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Tahun Terbit</label>
          <input v-model="newEntryForm.publish_year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Subjek</label>
          <input v-model="newEntryForm.subject" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mb-1 block text-xs font-semibold">No. Klas DDC</label>
            <input v-model="newEntryForm.dewey_no" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">No. Panggil</label>
            <input v-model="newEntryForm.call_number" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <button
            type="submit"
            :disabled="createEntryMutation.isPending.value || !newEntryForm.title.trim()"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
          >
            <Plus class="h-3.5 w-3.5" />
            {{ createEntryMutation.isPending.value ? 'Menyimpan...' : 'Simpan Katalog' }}
          </button>
        </div>
      </form>
    </section>

    <template v-else>
    <!-- Pipeline Filter Pills -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="tab in pipelineTabs"
          :key="tab.value"
          type="button"
          class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
          :class="
            statusFilter === tab.value
              ? 'bg-blue-600 text-white'
              : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
          "
          @click="statusFilter = tab.value; page = 1"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="relative w-full sm:w-72">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari judul, BIBID, ISBN, call number..."
          aria-label="Cari katalog"
          class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-sm outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>
    </div>

    <!-- Batch Action Toolbar -->
    <div
      v-if="selectedIds.length > 0"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm dark:border-blue-900 dark:bg-blue-950/40"
    >
      <span class="font-medium text-blue-800 dark:text-blue-200">{{ selectedIds.length }} katalog dipilih</span>
      <div class="flex flex-wrap gap-2">
        <button
          type="button"
          class="rounded-lg bg-white px-3 py-1 text-xs font-medium text-slate-700 shadow-xs hover:bg-slate-50 dark:bg-slate-800 dark:text-slate-200"
          @click="batchMutation.mutate('send_to_cataloging')"
        >
          Kirim ke Katalogisasi
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-medium text-white hover:bg-emerald-700"
          @click="batchMutation.mutate('publish')"
        >
          <Globe class="h-3.5 w-3.5" />
          Publish OPAC
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-3 py-1 text-xs font-medium text-white hover:bg-rose-700"
          @click="batchMutation.mutate('quarantine')"
        >
          <Archive class="h-3.5 w-3.5" />
          Karantina
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="batchMutation.mutate('restore')"
        >
          <RotateCcw class="h-3.5 w-3.5" />
          Restore
        </button>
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

    <!-- Table -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="catalogsQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
        Memuat data katalog MARC...
      </div>
      <div
        v-else-if="displayedCatalogs.length === 0"
        class="p-10 text-center text-sm text-slate-500"
      >
        {{
          mainTab === 'basket'
            ? 'Keranjang katalog masih kosong. Centang katalog pada Daftar Katalog untuk menambahkannya ke keranjang.'
            : mainTab === 'digital'
              ? 'Belum ada katalog yang memiliki berkas konten digital pada halaman ini.'
              : 'Tidak ada katalog pada status ini.'
        }}
      </div>
      <div
        v-else-if="catalogsQuery.data.value"
        tabindex="0"
        role="region"
        aria-label="Tabel Katalog MARC"
        class="table-region"
      >
        <table class="text-left text-sm">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="w-10 px-4 py-3" />
              <th scope="col" class="px-4 py-3 font-medium">BIBID &amp; Judul</th>
              <th scope="col" class="px-4 py-3 font-medium">DDC / Call Number</th>
              <th scope="col" class="px-4 py-3 font-medium">Eksemplar / Digital</th>
              <th scope="col" class="px-4 py-3 font-medium">Status</th>
              <th scope="col" class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in displayedCatalogs" :key="c.id">
              <td class="px-4 py-3">
                <input
                  type="checkbox"
                  :checked="selectedIds.includes(c.id)"
                  :aria-label="`Pilih katalog ${c.title}`"
                  class="h-4 w-4 rounded border-slate-300 text-blue-600"
                  @change="toggleSelect(c.id)"
                />
              </td>
              <td class="px-4 py-3">
                <p class="font-medium">{{ c.title }}</p>
                <p class="text-xs text-slate-500">
                  <code>{{ c.bibid }}</code> • {{ c.author ?? '-' }} • {{ c.publish_year ?? '-' }}
                </p>
              </td>
              <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                <p>{{ c.call_number ?? '-' }}</p>
                <p class="text-[11px] text-slate-500">DDC: {{ c.dewey_no ?? '-' }}</p>
              </td>
              <td class="whitespace-nowrap px-4 py-3 text-xs">
                {{ c.collections_count }} eks • {{ c.digital_files_count }} file
              </td>
              <td class="whitespace-nowrap px-4 py-3">
                <StatusBadge :variant="statusBadgeVariant(c.workflow_status)" :label="c.workflow_status" />
              </td>
              <td class="whitespace-nowrap px-4 py-3 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300"
                    @click="openCatalogCardPrint(c.id)"
                  >
                    <Printer class="h-3.5 w-3.5" />
                    Kartu
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    @click="copyCatalogMutation.mutate(c.id)"
                  >
                    <Copy class="h-3.5 w-3.5" />
                    Salin
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    @click="openEditor(c.id)"
                  >
                    <Edit3 class="h-3.5 w-3.5" />
                    Edit MARC
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="catalogsQuery.data.value"
        :page="page"
        :per-page="catalogsQuery.data.value.meta.per_page"
        :total="catalogsQuery.data.value.meta.total"
        :total-pages="catalogsQuery.data.value.meta.total_pages"
        @update:page="page = $event"
      />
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
            :class="editorTab === 'structured' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'"
            @click="editorTab = 'structured'"
          >
            Form Terstruktur
          </button>
          <button
            type="button"
            class="border-b-2 pb-2.5 text-xs font-medium"
            :class="editorTab === 'marc' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'"
            @click="editorTab = 'marc'"
          >
            Raw MARC Tags ({{ editingDetail.marc_tags.length }})
          </button>
          <button
            type="button"
            class="border-b-2 pb-2.5 text-xs font-medium"
            :class="editorTab === 'assets' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'"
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
              <input v-model="editingDetail.title" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium">Pengarang (Tag 100)</label>
                <input v-model="editingDetail.author" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">ISBN (Tag 020)</label>
                <input v-model="editingDetail.isbn" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-medium">Penerbit (Tag 260$b)</label>
                <input v-model="editingDetail.publisher" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">Kota Terbit</label>
                <input v-model="editingDetail.publish_location" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">Tahun</label>
                <input v-model="editingDetail.publish_year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
            </div>

            <!-- Authority Suggest -->
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/40">
              <div class="mb-2 flex items-center justify-between">
                <span class="text-xs font-semibold">Tajuk Subjek &amp; Klasifikasi DDC</span>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-500/15 dark:text-blue-300"
                  @click="loadAuthoritySuggestions"
                >
                  <Sparkles class="h-3.5 w-3.5" />
                  Auto-Suggest Tajuk/DDC
                </button>
              </div>
              <div class="grid gap-3 sm:grid-cols-3">
                <input v-model="editingDetail.subject" placeholder="Subjek (Tag 650)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
                <input v-model="editingDetail.dewey_no" placeholder="No. DDC (Tag 082)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
                <input v-model="editingDetail.call_number" placeholder="Call Number *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950" />
              </div>
              <div v-if="suggestions.length > 0" class="mt-2 flex flex-wrap gap-1.5">
                <button
                  v-for="s in suggestions"
                  :key="s.dewey"
                  type="button"
                  class="rounded-full border border-blue-200 bg-white px-2.5 py-1 text-xs text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-300"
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
              <input v-model="tag.tag" aria-label="MARC Tag" class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.ind1" aria-label="Indikator 1" maxlength="1" class="w-10 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.ind2" aria-label="Indikator 2" maxlength="1" class="w-10 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-center font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <input v-model="tag.value" aria-label="Subruas MARC" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
              <button type="button" aria-label="Hapus tag" class="rounded p-1.5 text-slate-400 hover:text-rose-600" @click="removeMarcTag(idx)">
                <Trash2 class="h-4 w-4" />
              </button>
            </div>
            <button type="button" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline" @click="addMarcTag">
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
                  <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-blue-700">
                    <Upload class="h-3.5 w-3.5" />
                    Upload File Fisik (PDF/EPUB)
                    <input type="file" accept=".pdf,.epub,.mp3,.mp4,.txt" class="hidden" @change="handleDigitalFileUpload" />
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
                    <FileText class="h-3.5 w-3.5 text-blue-600" />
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
              class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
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
