<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  ArrowLeft,
  BookOpen,
  ChevronDown,
  Copy,
  Download,
  ExternalLink,
  FileText,
  Globe,
  ImagePlus,
  Loader2,
  Printer,
  RotateCcw,
  Save,
  ShieldAlert,
  Trash2,
  Upload,
} from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { parity100Service } from '@/services/parity100Service'
import { task2Service } from '@/services/task2Service'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { autoCompressUpload, formatCompressionSummary } from '@/utils/fileCompress'
import { CATALOG_EXPORT_FORMATS, downloadCatalogExport, type CatalogExportFormat } from '@/utils/catalogExport'
import { WORKSHEET_OPTIONS, resolveWorksheetOption } from '@/constants/worksheets'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'
import type { MarcTag } from '@/types/api'

const route = useRoute()
const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()

const catalogId = computed(() => Number(route.params.id))
const activeSection = ref<'bibliografis' | 'marc' | 'collections' | 'cover' | 'digital'>('bibliografis')
const downloadMenuOpen = ref(false)
const confirmQuarantine = ref(false)
const uploadingCover = ref(false)
const coverInput = ref<HTMLInputElement | null>(null)
const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const detailQuery = useQuery({
  queryKey: computed(() => ['catalog-detail', catalogId.value]),
  queryFn: () => catalogService.get(catalogId.value),
  enabled: computed(() => Number.isFinite(catalogId.value) && catalogId.value > 0),
})

const catalog = computed(() => detailQuery.data.value?.data ?? null)

const form = reactive({
  worksheet_name: WORKSHEET_OPTIONS[0].label as string,
  title: '',
  author: '',
  publisher: '',
  publish_location: '',
  publish_year: '',
  isbn: '',
  subject: '',
  dewey_no: '',
  call_number: '',
  marc_tags: [] as MarcTag[],
})

watch(
  catalog,
  (c) => {
    if (!c) return
    form.worksheet_name = c.worksheet_name || WORKSHEET_OPTIONS[0].label
    form.title = c.title ?? ''
    form.author = c.author ?? ''
    form.publisher = c.publisher ?? ''
    form.publish_location = (c as unknown as Record<string, string | null>).publish_location ?? ''
    form.publish_year = c.publish_year ?? ''
    form.isbn = c.isbn ?? ''
    form.subject = c.subject ?? ''
    form.dewey_no = c.dewey_no ?? ''
    form.call_number = c.call_number ?? ''
    form.marc_tags = Array.isArray(c.marc_tags) ? c.marc_tags.map((t) => ({ ...t })) : []
  },
  { immediate: true },
)

const saveMutation = useMutation({
  mutationFn: () =>
    catalogService.update(catalogId.value, {
      worksheet_id: resolveWorksheetOption(form.worksheet_name).id,
      worksheet_name: form.worksheet_name,
      title: form.title.trim(),
      author: form.author.trim() || null,
      publisher: form.publisher.trim() || null,
      publish_location: form.publish_location.trim() || null,
      publish_year: form.publish_year.trim() || null,
      isbn: form.isbn.trim() || null,
      subject: form.subject.trim() || null,
      dewey_no: form.dewey_no.trim() || null,
      call_number: form.call_number.trim() || null,
      marc_tags: form.marc_tags,
    }),
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Perubahan data katalog berhasil disimpan.' }
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menyimpan perubahan katalog.',
    }
  },
})

const publishMutation = useMutation({
  mutationFn: () => catalogService.publish(catalogId.value),
  onSuccess: () => {
    toast.success('Katalog tayang di OPAC', 'Status katalog berhasil diperbarui ke Tampil OPAC.')
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    toast.error('Gagal menayangkan katalog', err instanceof ApiClientError ? err.message : 'Periksa No. Panggil terlebih dahulu.')
  },
})

async function handleCoverUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  uploadingCover.value = true
  try {
    const processed = await autoCompressUpload(file, 'cover')
    await adminMediaService.uploadCatalogCover(catalogId.value, processed.file)
    toast.success('Cover berhasil diperbarui', formatCompressionSummary(processed) || file.name)
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  } catch (err) {
    toast.error('Gagal mengunggah cover', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  } finally {
    uploadingCover.value = false
    if (coverInput.value) coverInput.value.value = ''
  }
}

const quarantineMutation = useMutation({
  mutationFn: () => catalogService.batchAction('quarantine', [catalogId.value]),
  onSuccess: () => {
    confirmQuarantine.value = false
    toast.success('Dipindahkan ke karantina', 'Katalog dan eksemplar terkait telah dikarantina.')
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    goBack()
  },
  onError: (err) => {
    confirmQuarantine.value = false
    toast.error('Gagal mengkarantina katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

const restoreMutation = useMutation({
  mutationFn: () => catalogService.batchAction('restore', [catalogId.value]),
  onSuccess: () => {
    toast.success('Katalog dipulihkan', 'Status katalog dikembalikan ke tahap katalogisasi.')
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    toast.error('Gagal memulihkan katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

const copyMutation = useMutation({
  mutationFn: () => task2Service.copyCatalog(catalogId.value),
  onSuccess: (res) => {
    toast.success('Katalog disalin', `${res.message} (${res.data.bibid})`)
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    toast.error('Gagal menyalin katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

async function handlePrintCard() {
  try {
    const res = await parity100Service.getCatalogCardPrint(catalogId.value)
    printDialog.value?.open('catalog-card', 'Cetak Kartu Katalog Standar', res.data)
  } catch (err) {
    toast.error('Gagal memuat kartu katalog', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  }
}

function handleDownload(format: CatalogExportFormat) {
  downloadMenuOpen.value = false
  if (!catalog.value) return
  downloadCatalogExport(catalog.value, format)
  const label = CATALOG_EXPORT_FORMATS.find((f) => f.key === format)?.label ?? format
  toast.success('Katalog diunduh', label)
}

// Digital upload inside detail page
const uploadingDigital = ref(false)
const digitalFileInput = ref<HTMLInputElement | null>(null)
const confirmDeleteDigitalId = ref<number | null>(null)

async function handleDigitalUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  uploadingDigital.value = true
  try {
    const processed = await autoCompressUpload(file, 'digital')
    await adminMediaService.uploadCatalogDigitalFile(catalogId.value, processed.file)
    toast.success('Konten digital diunggah', formatCompressionSummary(processed) || file.name)
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalog-digital-files'] })
  } catch (err) {
    toast.error('Gagal mengunggah file', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  } finally {
    uploadingDigital.value = false
    if (digitalFileInput.value) digitalFileInput.value.value = ''
  }
}

const deleteDigitalMutation = useMutation({
  mutationFn: (id: number) => catalogService.deleteDigitalFile(id),
  onSuccess: () => {
    confirmDeleteDigitalId.value = null
    toast.success('Konten digital dihapus', 'File berhasil dihapus dari katalog.')
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId.value] })
    queryClient.invalidateQueries({ queryKey: ['catalog-digital-files'] })
  },
  onError: (err) => {
    confirmDeleteDigitalId.value = null
    toast.error('Gagal menghapus file', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

function statusLabel(status: string): string {
  if (status === 'AKUISISI_DRAFT') return 'Draft'
  if (status === 'KATALOGISASI') return 'Katalogisasi'
  if (status === 'SIAP_LAYAN') return 'Tampil OPAC'
  if (status === 'KARANTINA') return 'Karantina'
  return status.replace(/_/g, ' ')
}

function statusVariant(status: string): 'success' | 'danger' | 'primary' | 'warning' {
  if (status === 'SIAP_LAYAN') return 'success'
  if (status === 'KARANTINA') return 'danger'
  if (status === 'KATALOGISASI') return 'primary'
  return 'warning'
}

function isSafeUrl(raw: string | null | undefined): boolean {
  if (!raw) return false
  return /^https?:\/\//i.test(raw) || raw.startsWith('/')
}

function goBack() {
  router.push({ name: 'catalogs', query: { tab: 'catalogs' } })
}
</script>

<template>
  <div class="space-y-5">
    <!-- Top Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex min-w-0 items-center gap-3">
        <button
          type="button"
          class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="goBack"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Kembali
        </button>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="truncate text-base font-bold text-slate-900 dark:text-white">
              {{ catalog?.title ?? 'Detail Katalog' }}
            </h1>
            <StatusBadge
              v-if="catalog"
              :variant="statusVariant(catalog.workflow_status)"
              :label="statusLabel(catalog.workflow_status)"
            />
          </div>
          <p v-if="catalog" class="font-mono text-xs text-slate-500">
            BIBID: {{ catalog.bibid }} • Control: {{ catalog.control_number }}
          </p>
        </div>
      </div>

      <div v-if="catalog" class="flex flex-wrap items-center gap-2">
        <!-- Unduh Katalog Dropdown (6 INLISLite 3 Formats) -->
        <div class="relative">
          <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            @click.stop="downloadMenuOpen = !downloadMenuOpen"
          >
            <Download class="h-3.5 w-3.5 text-[#008037]" />
            Unduh Katalog
            <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform" :class="downloadMenuOpen ? 'rotate-180' : ''" />
          </button>

          <div v-if="downloadMenuOpen" class="fixed inset-0 z-20" @click="downloadMenuOpen = false" />

          <div
            v-if="downloadMenuOpen"
            role="menu"
            class="absolute right-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-900"
          >
            <button
              v-for="fmt in CATALOG_EXPORT_FORMATS"
              :key="fmt.key"
              type="button"
              role="menuitem"
              class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
              @click="handleDownload(fmt.key)"
            >
              <Download class="h-3.5 w-3.5 shrink-0 text-slate-400" />
              {{ fmt.label }}
            </button>
          </div>
        </div>

        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="handlePrintCard"
        >
          <Printer class="h-3.5 w-3.5" />
          Cetak Kartu
        </button>

        <button
          type="button"
          :disabled="copyMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="copyMutation.mutate()"
        >
          <Copy class="h-3.5 w-3.5" />
          Salin Katalog
        </button>

        <button
          v-if="catalog.workflow_status === 'KARANTINA'"
          type="button"
          :disabled="restoreMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300"
          @click="restoreMutation.mutate()"
        >
          <RotateCcw class="h-3.5 w-3.5" />
          Pulihkan
        </button>
        <button
          v-else
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
          @click="confirmQuarantine = true"
        >
          <ShieldAlert class="h-3.5 w-3.5" />
          Pindahkan ke Karantina
        </button>

        <button
          v-if="catalog.workflow_status !== 'SIAP_LAYAN' && catalog.workflow_status !== 'KARANTINA'"
          type="button"
          :disabled="publishMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          @click="publishMutation.mutate()"
        >
          <Globe class="h-3.5 w-3.5" />
          Tampil OPAC
        </button>
      </div>
    </div>

    <div
      v-if="feedback"
      role="alert"
      class="flex items-center justify-between rounded-xl border px-4 py-2.5 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
      "
    >
      <span>{{ feedback.message }}</span>
      <button type="button" class="underline" @click="feedback = null">Tutup</button>
    </div>

    <!-- Loading / Error States -->
    <div v-if="!Number.isFinite(catalogId) || catalogId <= 0" class="rounded-xl border border-rose-200 bg-rose-50 p-6 text-center text-xs text-rose-700">
      ID katalog tidak valid.
    </div>
    <div v-else-if="detailQuery.isLoading.value" class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white p-12 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
      <Loader2 class="h-4 w-4 animate-spin" />
      Memuat detail katalog...
    </div>
    <div v-else-if="detailQuery.isError.value || !catalog" class="rounded-xl border border-rose-200 bg-rose-50 p-8 text-center text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
      <p class="font-semibold">Gagal memuat detail katalog.</p>
      <button type="button" class="mt-3 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700" @click="detailQuery.refetch()">
        Coba Lagi
      </button>
    </div>

    <!-- Main Full-Page Content -->
    <template v-else>
      <!-- Section Tabs -->
      <div class="flex flex-wrap gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-900">
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeSection === 'bibliografis' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeSection = 'bibliografis'"
        >
          Data Bibliografis
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeSection === 'marc' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeSection = 'marc'"
        >
          MARC Tags ({{ form.marc_tags.length }})
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeSection === 'collections' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeSection = 'collections'"
        >
          Eksemplar ({{ catalog.collections?.length ?? 0 }})
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeSection === 'cover' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeSection = 'cover'"
        >
          Cover
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeSection === 'digital' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeSection = 'digital'"
        >
          Konten Digital ({{ catalog.digital_files?.length ?? 0 }})
        </button>
      </div>

      <!-- TAB 1: DATA BIBLIOGRAFIS -->
      <form
        v-if="activeSection === 'bibliografis'"
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        @submit.prevent="saveMutation.mutate()"
      >
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <div class="sm:col-span-2 lg:col-span-2">
            <label for="det_title" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Judul Utama *</label>
            <input id="det_title" v-model="form.title" type="text" required class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_ws" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Jenis Bahan</label>
            <select id="det_ws" v-model="form.worksheet_name" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
              <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="ws.label">{{ ws.label }}</option>
            </select>
          </div>
          <div>
            <label for="det_author" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Pengarang</label>
            <input id="det_author" v-model="form.author" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_pub_loc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Tempat Terbit</label>
            <input id="det_pub_loc" v-model="form.publish_location" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_publisher" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Penerbit</label>
            <input id="det_publisher" v-model="form.publisher" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_year" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Tahun Terbit</label>
            <input id="det_year" v-model="form.publish_year" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_isbn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">ISBN</label>
            <input id="det_isbn" v-model="form.isbn" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_subject" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Subjek</label>
            <input id="det_subject" v-model="form.subject" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_udc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">No. Klas UDC</label>
            <input id="det_udc" v-model="form.dewey_no" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
          <div>
            <label for="det_call" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">No. Panggil</label>
            <input id="det_call" v-model="form.call_number" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
        </div>

        <div class="mt-5 flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
          <button
            type="submit"
            :disabled="saveMutation.isPending.value || !form.title.trim()"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          >
            <Loader2 v-if="saveMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
            <Save v-else class="h-3.5 w-3.5" />
            {{ saveMutation.isPending.value ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </form>

      <!-- TAB 2: MARC TAGS -->
      <div v-else-if="activeSection === 'marc'" class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="form.marc_tags.length === 0" class="p-8 text-center text-xs text-slate-500">
          Belum ada tag MARC21 tersimpan.
        </div>
        <table v-else class="w-full text-left font-mono text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th class="w-20 px-4 py-2.5 font-medium">Tag</th>
              <th class="w-16 px-2 py-2.5 font-medium">Ind 1</th>
              <th class="w-16 px-2 py-2.5 font-medium">Ind 2</th>
              <th class="px-4 py-2.5 font-medium">Isi Ruas</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="(tag, idx) in form.marc_tags" :key="idx">
              <td class="px-4 py-2 font-bold text-[#008037]">{{ tag.tag }}</td>
              <td class="px-2 py-2">{{ tag.ind1 || '#' }}</td>
              <td class="px-2 py-2">{{ tag.ind2 || '#' }}</td>
              <td class="px-4 py-2 text-slate-700 dark:text-slate-200">{{ tag.value }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TAB 3: EKSEMPLAR / KOLEKSI -->
      <div v-else-if="activeSection === 'collections'" class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="(catalog.collections?.length ?? 0) === 0" class="p-8 text-center text-xs text-slate-500">
          Belum ada eksemplar koleksi yang terhubung ke katalog ini.
        </div>
        <table v-else class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th class="px-4 py-2.5 font-medium">Barcode</th>
              <th class="px-4 py-2.5 font-medium">No. Induk</th>
              <th class="px-4 py-2.5 font-medium">No. Panggil</th>
              <th class="px-4 py-2.5 font-medium">Status</th>
              <th class="px-4 py-2.5 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="col in catalog.collections" :key="col.id">
              <td class="px-4 py-2.5 font-mono font-semibold text-[#008037]">{{ col.barcode }}</td>
              <td class="px-4 py-2.5 font-mono">{{ col.no_induk ?? '-' }}</td>
              <td class="px-4 py-2.5 font-mono">{{ col.call_number ?? '-' }}</td>
              <td class="px-4 py-2.5">
                <StatusBadge :variant="col.status_label === 'Tersedia' ? 'success' : col.status_label === 'Dipinjam' ? 'warning' : 'danger'" :label="col.status_label" />
              </td>
              <td class="px-4 py-2.5 text-right">
                <RouterLink
                  :to="{ name: 'collection-detail', params: { id: col.id } }"
                  class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
                >
                  <BookOpen class="h-3 w-3" />
                  Detail
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TAB 4: COVER -->
      <div v-else-if="activeSection === 'cover'" class="flex flex-col items-start gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:flex-row dark:border-slate-800 dark:bg-slate-900">
        <div class="flex h-56 w-40 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
          <img
            v-if="catalog.cover_url"
            :src="catalog.cover_url"
            :alt="`Cover ${catalog.title}`"
            class="h-full w-full object-cover"
          />
          <div v-else class="text-center text-xs text-slate-400">
            <ImagePlus class="mx-auto mb-1 h-7 w-7 opacity-60" />
            Belum ada cover
          </div>
        </div>
        <div class="space-y-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Sampul / Cover Katalog</h2>
            <p class="text-xs text-slate-500">Gambar otomatis dioptimasi ke format ringan (WebP) agar cepat dimuat di OPAC.</p>
          </div>
          <label class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E]">
            <Loader2 v-if="uploadingCover" class="h-3.5 w-3.5 animate-spin" />
            <Upload v-else class="h-3.5 w-3.5" />
            {{ uploadingCover ? 'Mengunggah...' : 'Unggah Cover Baru' }}
            <input ref="coverInput" type="file" accept="image/*" class="hidden" :disabled="uploadingCover" @change="handleCoverUpload" />
          </label>
        </div>
      </div>

      <!-- TAB 5: KONTEN DIGITAL -->
      <div v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">File Konten Digital</h2>
            <p class="text-xs text-slate-500">PDF otomatis dikompresi tanpa merusak kualitas tampilan.</p>
          </div>
          <label class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E]">
            <Loader2 v-if="uploadingDigital" class="h-3.5 w-3.5 animate-spin" />
            <Upload v-else class="h-3.5 w-3.5" />
            {{ uploadingDigital ? 'Mengunggah...' : 'Unggah File' }}
            <input ref="digitalFileInput" type="file" accept=".pdf,.epub,.mp3,.mp4,.doc,.docx" class="hidden" :disabled="uploadingDigital" @change="handleDigitalUpload" />
          </label>
        </div>

        <div v-if="(catalog.digital_files?.length ?? 0) === 0" class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500 dark:border-slate-700">
          Belum ada konten digital yang diunggah untuk katalog ini.
        </div>
        <div v-else class="divide-y divide-slate-100 rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
          <div v-for="df in catalog.digital_files" :key="df.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-xs">
            <div class="flex min-w-0 items-center gap-2.5">
              <FileText class="h-4 w-4 shrink-0 text-[#008037]" />
              <div class="min-w-0">
                <p class="truncate font-mono font-semibold text-slate-900 dark:text-white">{{ df.file_name }}</p>
                <p class="text-[11px] text-slate-500">{{ df.file_type }} • {{ df.is_publish ? 'Publik (OPAC)' : 'Internal' }}</p>
              </div>
            </div>
            <div class="flex items-center gap-1.5">
              <a
                v-if="isSafeUrl(df.file_url)"
                :href="df.file_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-7 items-center gap-1 rounded-md border border-slate-200 px-2.5 text-[11px] font-medium hover:bg-slate-50 dark:border-slate-700"
              >
                <ExternalLink class="h-3 w-3" />
                Buka
              </a>
              <div v-if="confirmDeleteDigitalId === df.id" class="inline-flex items-center gap-1">
                <button type="button" class="rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white" @click="deleteDigitalMutation.mutate(df.id)">Ya</button>
                <button type="button" class="rounded border border-slate-300 px-2 py-1 text-[11px]" @click="confirmDeleteDigitalId = null">Batal</button>
              </div>
              <button
                v-else
                type="button"
                class="inline-flex h-7 items-center gap-1 rounded-md border border-slate-200 px-2 text-[11px] font-medium text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400"
                @click="confirmDeleteDigitalId = df.id"
              >
                <Trash2 class="h-3 w-3" />
                Hapus
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- MODAL KONFIRMASI KARANTINA -->
    <div
      v-if="confirmQuarantine"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmQuarantine = false"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Pindahkan ke Karantina?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Katalog <strong>{{ catalog?.title }}</strong> akan disembunyikan dari OPAC dan seluruh eksemplar terkait ikut dikarantina.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button type="button" class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" @click="confirmQuarantine = false">
            Batal
          </button>
          <button type="button" :disabled="quarantineMutation.isPending.value" class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50" @click="quarantineMutation.mutate()">
            {{ quarantineMutation.isPending.value ? 'Memproses...' : 'Ya, Karantina' }}
          </button>
        </div>
      </div>
    </div>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
