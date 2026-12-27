<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  ArrowLeft,
  BookOpen,
  CheckCircle2,
  ChevronDown,
  Eye,
  ImagePlus,
  Link2,
  Loader2,
  Plus,
  Save,
  Search,
  Sparkles,
  Trash2,
  Unlink,
  Upload,
  Wand2,
  X,
} from 'lucide-vue-next'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  DEFAULT_WORKSHEET_LABEL,
  WORKSHEET_OPTIONS,
  isSerialWorksheet,
  resolveWorksheetOption,
} from '@/constants/worksheets'
import { acquisitionService } from '@/services/acquisitionService'
import { adminMediaService } from '@/services/adminMediaService'
import { catalogService } from '@/services/catalogService'
import { parity100Service } from '@/services/parity100Service'
import { useToast } from '@/composables/useToast'
import {
  autoCompressUpload,
  formatCompressionSummary,
  formatFileSize,
  type CompressionResult,
} from '@/utils/fileCompress'
import type { CatalogListItem } from '@/types/api'

const props = withDefaults(
  defineProps<{
    embedded?: boolean
  }>(),
  { embedded: false },
)

const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()

const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const syncNoInduk = ref(true)

const selectedCatalog = ref<CatalogListItem | null>(null)
const showCatalogPicker = ref(false)
const catalogSearch = ref('')

const createdResult = ref<{
  id: number
  title: string
  barcodes: string[]
} | null>(null)

const ACCEPTED_COVER_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp'])
const coverInputRef = ref<HTMLInputElement | null>(null)
const coverPreviewUrl = ref<string | null>(null)
const compressedCoverFile = ref<File | null>(null)
const coverCompression = ref<CompressionResult | null>(null)
const coverCompressing = ref(false)
const coverError = ref<string | null>(null)
const isUploadingCover = ref(false)
let coverSelectionToken = 0

function revokeCoverPreview() {
  if (coverPreviewUrl.value) {
    URL.revokeObjectURL(coverPreviewUrl.value)
    coverPreviewUrl.value = null
  }
}

function clearCoverSelection() {
  coverSelectionToken += 1
  revokeCoverPreview()
  compressedCoverFile.value = null
  coverCompression.value = null
  coverCompressing.value = false
  coverError.value = null
  if (coverInputRef.value) {
    coverInputRef.value.value = ''
  }
}

async function handleCoverSelect(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return

  if (!ACCEPTED_COVER_TYPES.has(file.type)) {
    coverError.value = 'Format file tidak didukung. Pilih gambar JPG, PNG, atau WebP.'
    if (coverInputRef.value) coverInputRef.value.value = ''
    return
  }

  const token = ++coverSelectionToken
  revokeCoverPreview()
  coverPreviewUrl.value = URL.createObjectURL(file)
  coverError.value = null
  compressedCoverFile.value = null
  coverCompression.value = null
  coverCompressing.value = true

  try {
    const result = await autoCompressUpload(file, 'cover')
    if (token !== coverSelectionToken) return
    compressedCoverFile.value = result.file
    coverCompression.value = result
  } finally {
    if (token === coverSelectionToken) {
      coverCompressing.value = false
    }
  }
}

onBeforeUnmount(() => {
  revokeCoverPreview()
})

const openSections = reactive({
  bibliografis: true,
  cardex: true,
  pengadaan: true,
})

const form = reactive({
  worksheet_name: DEFAULT_WORKSHEET_LABEL,

  // Judul
  title: '',
  title_prefix: '',
  sub_title: '',
  responsibility_statement: '',
  former_title: '',

  // Tajuk Pengarang
  author: '',
  author_type: 'Nama Depan',
  additional_author: '',
  additional_author_type: 'Nama Depan',

  // Penerbitan
  publish_location: '',
  publisher: '',
  publish_year: String(new Date().getFullYear()),
  current_frequency: '',
  former_frequency: '',

  // Deskripsi Fisik
  physical_pages: '',
  illustration_info: '',
  dimensions: '',
  accompanying_material: '',

  // Edisi, Subjek, Klasifikasi & ISBN/ISSN
  edition: '',
  subject: '',
  subject_type: 'Tdk Ada Info Tambahan',
  dewey_no: '',
  call_number: '',
  isbn: '',
  issn: '',

  // Catatan & Daring
  note_type: 'Catatan Umum',
  notes: '',
  online_location: '',

  // Cardex (Edisi Serial)
  serial_edition: '',
  serial_publish_date: '',
  serial_accompanying_material: '',
  serial_other_info: '',

  // Data Pengadaan
  copies_count: 1,
  no_induk: '',
  barcode: '',
  rfid: '',
  tanggal_pengadaan: new Date().toISOString().slice(0, 10),
  source_name: 'Pembelian',
  source_detail: '',
  media_name: 'Buku',
  category_name: 'Koleksi Umum',
  rule_name: 'Dapat dipinjam',
  location_library_name: 'Pusat',
  location_name: 'Ruang Layanan Utama',
  status_id: 1,
  currency: 'IDR',
  price: '' as string | number,
  loan_duration_days: 7,
  is_opac: true,
})

const isSerial = computed(() => isSerialWorksheet(form.worksheet_name))

watch(
  [() => form.barcode, syncNoInduk],
  ([val, synced]) => {
    if (synced) {
      form.no_induk = val
    }
  },
)

watch(isSerial, (serial) => {
  if (serial) {
    openSections.cardex = true
  }
})

// Master Data queries (with safe fallback lists if empty or error)
const sourcesMasterQuery = useQuery({
  queryKey: ['masters', 'collection_sources'],
  queryFn: () => parity100Service.listMasters('collection_sources'),
  staleTime: 5 * 60 * 1000,
})
const partnersMasterQuery = useQuery({
  queryKey: ['masters', 'partners'],
  queryFn: () => parity100Service.listMasters('partners'),
  staleTime: 5 * 60 * 1000,
})
const categoriesMasterQuery = useQuery({
  queryKey: ['masters', 'collection_categories'],
  queryFn: () => parity100Service.listMasters('collection_categories'),
  staleTime: 5 * 60 * 1000,
})
const rulesMasterQuery = useQuery({
  queryKey: ['masters', 'loan_rules'],
  queryFn: () => parity100Service.listMasters('loan_rules'),
  staleTime: 5 * 60 * 1000,
})
const currenciesMasterQuery = useQuery({
  queryKey: ['masters', 'currencies'],
  queryFn: () => parity100Service.listMasters('currencies'),
  staleTime: 5 * 60 * 1000,
})
const locationsMasterQuery = useQuery({
  queryKey: ['masters', 'locations'],
  queryFn: () => parity100Service.listMasters('locations'),
  staleTime: 5 * 60 * 1000,
})

const sourceOptions = computed(() => {
  const items = sourcesMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.length > 0
    ? items.map((i) => i.name)
    : ['Pembelian', 'Hadiah / Hibah', 'Deposit', 'Tukar Menukar']
})

const partnerOptions = computed(() => {
  const items = partnersMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.map((i) => i.name)
})

const categoryOptions = computed(() => {
  const items = categoriesMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.length > 0
    ? items.map((i) => i.name)
    : ['Koleksi Umum', 'Koleksi Referensi', 'Koleksi Cadangan', 'Terbitan Berkala']
})

const ruleOptions = computed(() => {
  const items = rulesMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.length > 0
    ? items.map((i) => i.name)
    : ['Dapat dipinjam', 'Baca di tempat', 'Referensi terbatas']
})

const currencyOptions = computed(() => {
  const items = currenciesMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.length > 0
    ? items.map((i) => ({ code: i.code || i.name, label: i.code ? `${i.code} (${i.name})` : i.name }))
    : [
        { code: 'IDR', label: 'IDR (Rupiah)' },
        { code: 'USD', label: 'USD' },
        { code: 'EUR', label: 'EUR' },
      ]
})

const locationOptions = computed(() => {
  const items = locationsMasterQuery.data.value?.data?.items?.filter((i) => i.is_active) ?? []
  return items.map((i) => i.name)
})

// Catalog Picker Query
const catalogsQuery = useQuery({
  queryKey: computed(() => ['catalog-picker-create', catalogSearch.value]),
  queryFn: () => catalogService.list({ search: catalogSearch.value.trim() || undefined, page: 1 }),
  enabled: showCatalogPicker,
})

function selectCatalog(cat: CatalogListItem) {
  selectedCatalog.value = cat
  openSections.bibliografis = false
  if (!form.call_number && cat.call_number) {
    form.call_number = cat.call_number
  }
  showCatalogPicker.value = false
  feedback.value = null
}

function clearSelectedCatalog() {
  selectedCatalog.value = null
  openSections.bibliografis = true
}

function generateCallNumber() {
  const ddc = form.dewey_no.trim() || selectedCatalog.value?.dewey_no?.trim() || ''
  const rawAuthor = (form.author || selectedCatalog.value?.author || '').trim()
  const rawTitle = (form.title || selectedCatalog.value?.title || '').trim()

  const authorPart = rawAuthor
    .replace(/[^a-zA-Z]/g, '')
    .slice(0, 3)
    .toUpperCase()
  const titlePart = rawTitle
    .replace(/[^a-zA-Z]/g, '')
    .slice(0, 1)
    .toLowerCase()

  const parts = [ddc, authorPart, titlePart].filter(Boolean)
  if (parts.length === 0) {
    feedback.value = { type: 'error', message: 'Isi No. Klas UDC, Pengarang, atau Judul terlebih dahulu untuk Auto-isi No. Panggil.' }
    return
  }
  form.call_number = parts.join(' ')
  feedback.value = null
}

function clampCopiesCount(): number {
  const n = Math.floor(Number(form.copies_count))
  if (!Number.isFinite(n) || n < 1) return 1
  if (n > 50) return 50
  return n
}

async function uploadPendingCover(collectionId: number, responseCatalogId?: number | null): Promise<void> {
  const fileToUpload = compressedCoverFile.value
  if (!fileToUpload) return

  isUploadingCover.value = true
  try {
    let catalogId: number | null = responseCatalogId ?? selectedCatalog.value?.id ?? null
    if (!catalogId) {
      const detailRes = await acquisitionService.getCollection(collectionId)
      catalogId = detailRes.data.catalog_id ?? detailRes.data.catalog?.id ?? null
    }

    if (!catalogId) {
      toast.warning(
        'Cover belum terunggah',
        'Koleksi berhasil disimpan, namun ID katalog tidak ditemukan untuk mengunggah cover.',
      )
      return
    }

    await adminMediaService.uploadCatalogCover(catalogId, fileToUpload)
    queryClient.invalidateQueries({ queryKey: ['catalog-detail', catalogId] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    queryClient.invalidateQueries({ queryKey: ['collection-detail', collectionId] })
  } catch (err) {
    const message = err instanceof Error && err.message ? err.message : 'Terjadi kesalahan saat mengunggah cover.'
    toast.warning(
      'Koleksi tersimpan, cover gagal diunggah',
      `${message} Anda dapat mengunggah ulang cover dari halaman detail koleksi/katalog.`,
    )
  } finally {
    isUploadingCover.value = false
  }
}

const createMutation = useMutation({
  mutationFn: () => {
    const copies = clampCopiesCount()
    form.copies_count = copies
    const attachingExisting = selectedCatalog.value !== null

    const worksheet = resolveWorksheetOption(form.worksheet_name)

    return acquisitionService.createCollection({
      catalog_id: selectedCatalog.value?.id,
      worksheet_id: worksheet.id,
      worksheet_name: worksheet.label,

      // Bibliographic fields (only send when creating a new catalog)
      ...(attachingExisting
        ? {}
        : {
            title: form.title.trim(),
            title_prefix: form.title_prefix.trim() || undefined,
            sub_title: form.sub_title.trim() || undefined,
            responsibility_statement: form.responsibility_statement.trim() || undefined,
            former_title: isSerial.value ? form.former_title.trim() || undefined : undefined,
            author: form.author.trim() || undefined,
            author_type: form.author_type || undefined,
            additional_author: form.additional_author.trim() || undefined,
            additional_author_type: form.additional_author_type || undefined,
            publish_location: form.publish_location.trim() || undefined,
            publisher: form.publisher.trim() || undefined,
            publish_year: form.publish_year.trim() || undefined,
            current_frequency: isSerial.value ? form.current_frequency.trim() || undefined : undefined,
            former_frequency: isSerial.value ? form.former_frequency.trim() || undefined : undefined,
            physical_pages: form.physical_pages.trim() || undefined,
            illustration_info: form.illustration_info.trim() || undefined,
            dimensions: form.dimensions.trim() || undefined,
            accompanying_material: form.accompanying_material.trim() || undefined,
            subject: form.subject.trim() || undefined,
            subject_type: form.subject_type || undefined,
            dewey_no: form.dewey_no.trim() || undefined,
            isbn: !isSerial.value ? form.isbn.trim() || undefined : undefined,
            issn: isSerial.value ? form.issn.trim() || undefined : undefined,
            note_type: form.note_type || undefined,
            notes: form.notes.trim() || undefined,
            online_location: form.online_location.trim() || undefined,
          }),

      // Call number can still be passed
      call_number: form.call_number.trim() || undefined,

      // Cardex (serial only)
      ...(isSerial.value
        ? {
            serial_edition: form.serial_edition.trim() || undefined,
            serial_publish_date: form.serial_publish_date || undefined,
            serial_accompanying_material: form.serial_accompanying_material.trim() || undefined,
            serial_other_info: form.serial_other_info.trim() || undefined,
          }
        : {}),

      // Acquisition / copy fields
      copies_count: copies,
      barcode: form.barcode.trim() || undefined,
      no_induk: (syncNoInduk.value ? form.barcode : form.no_induk).trim() || undefined,
      rfid: form.rfid.trim() || undefined,
      tanggal_pengadaan: form.tanggal_pengadaan || undefined,
      source_name: form.source_name,
      source_detail: form.source_detail.trim() || undefined,
      media_name: form.media_name,
      category_name: form.category_name,
      rule_name: form.rule_name,
      location_library_name: form.location_library_name.trim() || undefined,
      location_name: form.location_name.trim() || undefined,
      status_id: Number(form.status_id),
      currency: form.currency,
      price: form.price === '' ? undefined : Math.max(0, Number(form.price)),
      loan_duration_days: Math.max(1, Math.floor(Number(form.loan_duration_days) || 7)),
      is_opac: Boolean(form.is_opac),
    })
  },
  onSuccess: async (res) => {
    feedback.value = null
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })

    const responseCatalogId = (res.data as { catalog_id?: number | null }).catalog_id ?? null
    await uploadPendingCover(res.data.id, responseCatalogId)

    const barcodes = res.data.barcodes?.length ? res.data.barcodes : [res.data.barcode]
    if (barcodes.length > 1) {
      createdResult.value = {
        id: res.data.id,
        title: res.data.title,
        barcodes,
      }
      toast.success('Eksemplar berhasil disimpan', `${barcodes.length} barcode berhasil dibuat untuk "${res.data.title}".`)
    } else {
      toast.success('Data telah disimpan', `Koleksi "${res.data.title}" berhasil disimpan.`)
      router.push({ name: 'collection-detail', params: { id: res.data.id } })
    }
  },
  onError: (err: Error) => {
    feedback.value = { type: 'error', message: err.message }
  },
})

function handleSubmit() {
  feedback.value = null

  if (!selectedCatalog.value && !form.title.trim()) {
    feedback.value = { type: 'error', message: 'Judul Utama wajib diisi atau pilih judul katalog yang sudah ada.' }
    openSections.bibliografis = true
    return
  }

  form.copies_count = clampCopiesCount()

  if (form.price !== '' && Number(form.price) < 0) {
    feedback.value = { type: 'error', message: 'Harga tidak boleh bernilai negatif.' }
    openSections.pengadaan = true
    return
  }

  const onlineUrl = form.online_location.trim()
  if (onlineUrl !== '' && !/^https?:\/\//i.test(onlineUrl)) {
    feedback.value = { type: 'error', message: 'Tautan Koleksi Daring harus diawali dengan http:// atau https://.' }
    openSections.bibliografis = true
    return
  }

  createMutation.mutate()
}

const isSaving = computed(() => createMutation.isPending.value || isUploadingCover.value)

const canSubmit = computed(() => {
  if (isSaving.value || coverCompressing.value) return false
  return Boolean(selectedCatalog.value) || Boolean(form.title.trim())
})

const previewTitle = computed(() => selectedCatalog.value?.title || form.title || '(Judul belum diisi)')
const previewAuthor = computed(() => selectedCatalog.value?.author || form.author || 'Pengarang tidak diketahui')
const previewPublisherLine = computed(() => {
  if (selectedCatalog.value) {
    return `${selectedCatalog.value.publisher || '-'}, ${selectedCatalog.value.publish_year || '-'}`
  }
  return `${form.publish_location || '-'} : ${form.publisher || '-'}, ${form.publish_year || '-'}`
})
const previewCallNumber = computed(() => form.call_number || selectedCatalog.value?.call_number || 'NO-CALL')

const statusLabelPreview = computed(() => (Number(form.status_id) === 1 ? 'Tersedia' : 'Rusak / Karantina'))
const statusVariantPreview = computed(() => (Number(form.status_id) === 1 ? 'success' : 'danger'))
</script>

<template>
  <form class="space-y-5" @submit.prevent="handleSubmit">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center gap-3">
        <button
          v-if="!props.embedded"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          @click="router.push({ name: 'acquisitions', query: { tab: 'inventory' } })"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Kembali ke Daftar Koleksi
        </button>
        <div>
          <h1 class="text-base font-bold text-slate-900 dark:text-white">Entri Koleksi</h1>
          <p class="text-xs text-slate-500">Pilih Judul yang sudah ada atau isi Data Bibliografis baru beserta Data Pengadaan.</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          @click="showCatalogPicker = true"
        >
          <Link2 class="h-3.5 w-3.5 text-[#008037]" />
          Pilih Judul
        </button>

        <button
          type="submit"
          :disabled="!canSubmit"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
        >
          <Loader2 v-if="isSaving" class="h-3.5 w-3.5 animate-spin" />
          <Save v-else class="h-3.5 w-3.5" />
          {{
            isUploadingCover
              ? 'Mengunggah Cover...'
              : createMutation.isPending.value
                ? 'Menyimpan...'
                : 'Simpan & Generate Barcode'
          }}
        </button>
      </div>
    </div>

    <!-- Feedback Error Banner -->
    <div
      v-if="feedback"
      role="alert"
      class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200"
    >
      <span>{{ feedback.message }}</span>
      <button type="button" class="ml-3 underline" @click="feedback = null">Tutup</button>
    </div>

    <!-- Selected Existing Catalog Banner -->
    <div
      v-if="selectedCatalog"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-3 text-xs dark:border-blue-900/50 dark:bg-blue-950/30"
    >
      <div class="min-w-0 flex-1 space-y-0.5">
        <div class="flex flex-wrap items-center gap-2">
          <StatusBadge variant="primary" label="Terhubung ke Katalog" />
          <span class="font-mono font-semibold text-[#006B2E] dark:text-emerald-300">BIBID: {{ selectedCatalog.bibid }}</span>
        </div>
        <p class="truncate font-bold text-slate-900 dark:text-white">{{ selectedCatalog.title }}</p>
        <p class="text-[11px] text-slate-600 dark:text-slate-300">
          {{ selectedCatalog.author ?? '-' }} • {{ selectedCatalog.publisher ?? '-' }} ({{ selectedCatalog.publish_year ?? '-' }})
        </p>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:bg-slate-900 dark:text-rose-300"
        @click="clearSelectedCatalog"
      >
        <Unlink class="h-3.5 w-3.5" />
        Lepas Judul
      </button>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
      <!-- KOLOM KIRI -->
      <div class="space-y-4 xl:col-span-8">
        <!-- Jenis Bahan -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
            <label for="worksheet_name" class="text-xs font-bold text-slate-700 dark:text-slate-200 sm:col-span-3">Jenis Bahan</label>
            <select
              id="worksheet_name"
              v-model="form.worksheet_name"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-9"
            >
              <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="ws.label">
                {{ ws.label }}
              </option>
            </select>
          </div>
        </section>

        <!-- Thumbnail / Cover Koleksi -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#008037]/10 text-[#008037]">
                <ImagePlus class="h-4 w-4" />
              </div>
              <div>
                <h2 class="text-xs font-bold text-slate-900 dark:text-white">Thumbnail / Cover Koleksi</h2>
                <p class="text-[11px] text-slate-500">Opsional • Format JPG, PNG, atau WebP (otomatis dikompres ke WebP).</p>
              </div>
            </div>

            <button
              v-if="coverPreviewUrl"
              type="button"
              aria-label="Hapus cover koleksi"
              class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50 dark:border-rose-900/60 dark:bg-slate-900 dark:text-rose-300 dark:hover:bg-rose-950/30"
              @click="clearCoverSelection"
            >
              <Trash2 class="h-3.5 w-3.5" />
              Hapus
            </button>
          </div>

          <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <!-- Live Thumbnail Preview -->
            <div
              class="relative flex h-32 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-dashed transition-colors"
              :class="
                coverPreviewUrl
                  ? 'border-[#008037]/40 bg-slate-100 dark:bg-slate-800'
                  : 'border-slate-300 bg-slate-50 text-slate-400 dark:border-slate-700 dark:bg-slate-800/50'
              "
            >
              <img
                v-if="coverPreviewUrl"
                :src="coverPreviewUrl"
                alt="Preview cover koleksi"
                class="h-full w-full object-cover"
              />
              <div v-else class="flex flex-col items-center px-2 text-center">
                <ImagePlus class="mb-1 h-6 w-6 opacity-60" />
                <span class="text-[10px] font-medium leading-tight">Belum ada cover</span>
              </div>
            </div>

            <!-- Upload Control & Compression Status -->
            <div class="min-w-0 flex-1 space-y-2.5">
              <div class="flex flex-wrap items-center gap-2">
                <label
                  for="collection_cover_input"
                  class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-[#006B2E] focus-within:ring-2 focus-within:ring-[#008037]/40"
                >
                  <Upload class="h-3.5 w-3.5" />
                  {{ coverPreviewUrl ? 'Ganti Cover' : 'Pilih Gambar Cover' }}
                  <input
                    id="collection_cover_input"
                    ref="coverInputRef"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    @change="handleCoverSelect"
                  />
                </label>

                <span v-if="compressedCoverFile" class="truncate text-xs font-medium text-slate-700 dark:text-slate-200">
                  {{ compressedCoverFile.name }}
                </span>
              </div>

              <!-- Auto-compression status indicator -->
              <div
                v-if="coverCompressing"
                role="status"
                class="inline-flex items-center gap-2 rounded-lg border border-[#008037]/25 bg-[#008037]/10 px-3 py-1.5 text-xs font-medium text-[#008037]"
              >
                <Loader2 class="h-3.5 w-3.5 animate-spin" />
                Mengompresi gambar ke format WebP...
              </div>

              <div
                v-else-if="coverCompression"
                role="status"
                class="flex flex-wrap items-center gap-2 rounded-lg border border-[#008037]/25 bg-[#008037]/10 px-3 py-2 text-xs text-[#006B2E] dark:border-[#008037]/40 dark:bg-[#008037]/15 dark:text-emerald-300"
              >
                <CheckCircle2 class="h-4 w-4 shrink-0 text-[#008037] dark:text-emerald-400" />
                <span class="font-medium">{{ formatCompressionSummary(coverCompression) }}</span>
                <span
                  v-if="coverCompression.compressed"
                  class="rounded bg-[#008037] px-1.5 py-0.5 font-mono text-[10px] font-bold text-white"
                >
                  WEBP • -{{ coverCompression.savedPercent }}%
                </span>
                <span
                  v-else
                  class="rounded bg-[#008037]/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#006B2E] dark:text-emerald-300"
                >
                  {{ formatFileSize(coverCompression.finalSize) }}
                </span>
              </div>

              <p
                v-if="coverError"
                role="alert"
                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
              >
                {{ coverError }}
              </p>

              <p v-else-if="!coverPreviewUrl && !coverCompressing" class="text-[11px] text-slate-500">
                Cover akan otomatis diunggah setelah data koleksi berhasil disimpan.
              </p>
            </div>
          </div>
        </section>

        <!-- ACCORDION 1: DATA BIBLIOGRAFIS (AACR2 for=coll) -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            :aria-expanded="openSections.bibliografis"
            @click="openSections.bibliografis = !openSections.bibliografis"
          >
            <span class="flex items-center gap-2 text-sm font-bold text-[#008037] dark:text-emerald-400">
              Data Bibliografis
              <span v-if="selectedCatalog" class="rounded bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-[#006B2E] dark:bg-blue-900/40 dark:text-emerald-300">
                Menggunakan Katalog Terpilih
              </span>
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openSections.bibliografis ? 'rotate-180' : ''" />
          </button>

          <div v-if="openSections.bibliografis" class="space-y-6 p-5">
            <fieldset :disabled="Boolean(selectedCatalog)" class="space-y-6 disabled:opacity-60">
              <!-- Sub-kelompok: Judul -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Judul</h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-12">
                  <div class="sm:col-span-8">
                    <label for="bib_title" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                      Judul Utama <span v-if="!selectedCatalog" class="text-rose-500">*</span>
                    </label>
                    <input
                      id="bib_title"
                      v-model="form.title"
                      type="text"
                      :required="!selectedCatalog"
                      placeholder="Masukkan judul koleksi..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-4">
                    <label for="bib_title_prefix" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Diawali kata sandang</label>
                    <input
                      id="bib_title_prefix"
                      v-model="form.title_prefix"
                      type="text"
                      placeholder="The / A / An..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-6">
                    <label for="bib_sub_title" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Anak Judul</label>
                    <input
                      id="bib_sub_title"
                      v-model="form.sub_title"
                      type="text"
                      placeholder="Subjudul (opsional)..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-6">
                    <label for="bib_responsibility" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penanggung Jawab</label>
                    <input
                      id="bib_responsibility"
                      v-model="form.responsibility_statement"
                      type="text"
                      placeholder="Pernyataan tanggung jawab..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div v-if="isSerial" class="sm:col-span-12">
                    <label for="bib_former_title" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Sebelumnya</label>
                    <input
                      id="bib_former_title"
                      v-model="form.former_title"
                      type="text"
                      placeholder="Judul sebelumnya untuk terbitan berkala..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                </div>
              </div>

              <!-- Sub-kelompok: Tajuk Pengarang -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Tajuk Pengarang</h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-12">
                  <div class="sm:col-span-7">
                    <label for="bib_author" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tajuk Pengarang Utama</label>
                    <input
                      id="bib_author"
                      v-model="form.author"
                      type="text"
                      placeholder="Masukkan pengarang utama..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-5">
                    <label for="bib_author_type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Format Nama Utama</label>
                    <select
                      id="bib_author_type"
                      v-model="form.author_type"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    >
                      <option value="Nama Depan">Nama Depan</option>
                      <option value="Nama Belakang">Nama Belakang</option>
                      <option value="Nama Keluarga">Nama Keluarga</option>
                    </select>
                  </div>
                  <div class="sm:col-span-7">
                    <label for="bib_add_author" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tajuk Pengarang Tambahan</label>
                    <input
                      id="bib_add_author"
                      v-model="form.additional_author"
                      type="text"
                      placeholder="Editor, penerjemah, atau pengarang tambahan..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-5">
                    <label for="bib_add_author_type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Format Nama Tambahan</label>
                    <select
                      id="bib_add_author_type"
                      v-model="form.additional_author_type"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    >
                      <option value="Nama Depan">Nama Depan</option>
                      <option value="Nama Belakang">Nama Belakang</option>
                      <option value="Nama Keluarga">Nama Keluarga</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Sub-kelompok: Penerbitan -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Penerbitan</h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
                  <div>
                    <label for="bib_pub_loc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Terbit</label>
                    <input
                      id="bib_pub_loc"
                      v-model="form.publish_location"
                      type="text"
                      placeholder="Masukkan tempat terbit..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_publisher" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penerbit</label>
                    <input
                      id="bib_publisher"
                      v-model="form.publisher"
                      type="text"
                      placeholder="Masukkan nama penerbit..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_pub_year" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Terbit</label>
                    <input
                      id="bib_pub_year"
                      v-model="form.publish_year"
                      type="text"
                      placeholder="cth: 2025"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <template v-if="isSerial">
                    <div>
                      <label for="bib_cur_freq" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Frekuensi Saat Ini</label>
                      <input
                        id="bib_cur_freq"
                        v-model="form.current_frequency"
                        type="text"
                        placeholder="cth: Bulanan / Triwulan"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                      />
                    </div>
                    <div class="sm:col-span-2">
                      <label for="bib_former_freq" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Frekuensi Publikasi Sebelumnya</label>
                      <input
                        id="bib_former_freq"
                        v-model="form.former_frequency"
                        type="text"
                        placeholder="Frekuensi terbit sebelumnya (opsional)..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                      />
                    </div>
                  </template>
                </div>
              </div>

              <!-- Sub-kelompok: Deskripsi Fisik -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Deskripsi Fisik</h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-4">
                  <div>
                    <label for="bib_pages" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Halaman</label>
                    <input
                      id="bib_pages"
                      v-model="form.physical_pages"
                      type="text"
                      placeholder="xii, 240 hlm."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_illus" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ket. Ilustrasi</label>
                    <input
                      id="bib_illus"
                      v-model="form.illustration_info"
                      type="text"
                      placeholder="ilus."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_dims" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Dimensi</label>
                    <input
                      id="bib_dims"
                      v-model="form.dimensions"
                      type="text"
                      placeholder="23 cm"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_acc_mat" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bahan Sertaan</label>
                    <input
                      id="bib_acc_mat"
                      v-model="form.accompanying_material"
                      type="text"
                      placeholder="1 CD-ROM"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                </div>
              </div>

              <!-- Sub-kelompok: Edisi, Subjek, Klasifikasi & ISBN/ISSN -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">
                  Edisi, Subjek, Klasifikasi &amp; {{ isSerial ? 'ISSN' : 'ISBN' }}
                </h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
                  <div v-if="!isSerial" class="sm:col-span-3">
                    <label for="bib_edition" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Edisi</label>
                    <input
                      id="bib_edition"
                      v-model="form.edition"
                      type="text"
                      placeholder="cth: Cet. 1 / Ed. Revisi"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div class="sm:col-span-2">
                    <label for="bib_subject" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Subjek</label>
                    <input
                      id="bib_subject"
                      v-model="form.subject"
                      type="text"
                      placeholder="Masukkan subjek koleksi..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <label for="bib_subject_type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Info Tambahan Subjek</label>
                    <select
                      id="bib_subject_type"
                      v-model="form.subject_type"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    >
                      <option value="Tdk Ada Info Tambahan">Tdk Ada Info Tambahan</option>
                      <option value="Nama Orang">Nama Orang</option>
                      <option value="Nama Badan">Nama Badan</option>
                      <option value="Nama Geografis">Nama Geografis</option>
                    </select>
                  </div>
                  <div>
                    <label for="bib_ddc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Klas UDC</label>
                    <input
                      id="bib_ddc"
                      v-model="form.dewey_no"
                      type="text"
                      placeholder="cth: 025.3"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div>
                    <div class="mb-1 flex items-center justify-between">
                      <label for="bib_call_number" class="text-xs font-semibold text-slate-700 dark:text-slate-300">No. Panggil</label>
                      <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-semibold text-[#008037] hover:bg-[#E6F4EC] dark:hover:bg-blue-950/40"
                        @click="generateCallNumber"
                      >
                        <Wand2 class="h-3 w-3" />
                        Auto-isi
                      </button>
                    </div>
                    <input
                      id="bib_call_number"
                      v-model="form.call_number"
                      type="text"
                      placeholder="cth: 025.3 SUD m"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div v-if="!isSerial">
                    <label for="bib_isbn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">ISBN</label>
                    <input
                      id="bib_isbn"
                      v-model="form.isbn"
                      type="text"
                      placeholder="cth: 978-602-..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                  <div v-else>
                    <label for="bib_issn" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">ISSN</label>
                    <input
                      id="bib_issn"
                      v-model="form.issn"
                      type="text"
                      placeholder="cth: 2085-1234"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                </div>
              </div>

              <!-- Sub-kelompok: Catatan -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Catatan</h3>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-12">
                  <div class="sm:col-span-4">
                    <label for="bib_note_type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Catatan</label>
                    <select
                      id="bib_note_type"
                      v-model="form.note_type"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    >
                      <option value="Catatan Umum">Catatan Umum</option>
                      <option value="Abstrak / Anotasi">Abstrak / Anotasi</option>
                      <option value="Catatan Disertasi">Catatan Disertasi</option>
                      <option value="Catatan Bibliografi">Catatan Bibliografi</option>
                      <option value="Rincian Isi">Rincian Isi</option>
                    </select>
                  </div>
                  <div class="sm:col-span-8">
                    <label for="bib_notes" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan</label>
                    <textarea
                      id="bib_notes"
                      v-model="form.notes"
                      rows="2"
                      placeholder="Isi catatan bibliografis..."
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                  </div>
                </div>
              </div>

              <!-- Sub-kelompok: Lokasi Koleksi Daring -->
              <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
                <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">Lokasi Koleksi Daring</h3>
                <div class="p-4">
                  <label for="bib_online_loc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tautan Koleksi Daring</label>
                  <input
                    id="bib_online_loc"
                    v-model="form.online_location"
                    type="url"
                    placeholder="https://..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
              </div>
            </fieldset>
          </div>
        </section>

        <!-- ACCORDION 2: CARDEX (EDISI SERIAL) -->
        <section
          v-if="isSerial"
          class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            :aria-expanded="openSections.cardex"
            @click="openSections.cardex = !openSections.cardex"
          >
            <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Cardex (Edisi Serial)</span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openSections.cardex ? 'rotate-180' : ''" />
          </button>

          <div v-if="openSections.cardex" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
            <div>
              <label for="serial_edition" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Edisi Serial</label>
              <input
                id="serial_edition"
                v-model="form.serial_edition"
                type="text"
                placeholder="Vol. 1 No. 1"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
            <div>
              <label for="serial_publish_date" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal terbit edisi serial</label>
              <input
                id="serial_publish_date"
                v-model="form.serial_publish_date"
                type="date"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
            <div>
              <label for="serial_acc" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bahan Sertaan</label>
              <input
                id="serial_acc"
                v-model="form.serial_accompanying_material"
                type="text"
                placeholder="Suplemen / lampiran edisi..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
            <div>
              <label for="serial_other" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain</label>
              <input
                id="serial_other"
                v-model="form.serial_other_info"
                type="text"
                placeholder="Keterangan tambahan edisi..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
          </div>
        </section>

        <!-- ACCORDION 3: DATA PENGADAAN -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            :aria-expanded="openSections.pengadaan"
            @click="openSections.pengadaan = !openSections.pengadaan"
          >
            <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Data Pengadaan</span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openSections.pengadaan ? 'rotate-180' : ''" />
          </button>

          <div v-if="openSections.pengadaan" class="space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 text-xs">
                <Plus class="h-3.5 w-3.5 text-[#008037]" />
                <span class="text-slate-500">Kosongkan No Barcode/No Induk untuk generate otomatis berurutan.</span>
              </div>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input v-model="form.is_opac" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#008037] focus:ring-[#008037]" />
                Tampil di OPAC
              </label>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <div>
                <label for="acq_copies" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Eksemplar *</label>
                <input
                  id="acq_copies"
                  v-model.number="form.copies_count"
                  type="number"
                  min="1"
                  max="50"
                  required
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <div class="mb-1 flex items-center justify-between">
                  <label for="acq_no_induk" class="text-xs font-semibold text-slate-700 dark:text-slate-300">No Induk</label>
                  <label class="inline-flex cursor-pointer items-center gap-1 text-[11px] text-[#008037]">
                    <input v-model="syncNoInduk" type="checkbox" class="h-3 w-3 rounded" />
                    Samakan Barcode
                  </label>
                </div>
                <input
                  id="acq_no_induk"
                  v-model="form.no_induk"
                  type="text"
                  :readonly="syncNoInduk"
                  placeholder="Otomatis"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700"
                  :class="syncNoInduk ? 'bg-slate-100 text-slate-600 dark:bg-slate-800/60 dark:text-slate-400' : 'bg-white dark:bg-slate-800'"
                />
              </div>

              <div>
                <label for="acq_barcode" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No Barcode</label>
                <input
                  id="acq_barcode"
                  v-model="form.barcode"
                  type="text"
                  placeholder="Otomatis jika kosong"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <label for="acq_rfid" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No RFID</label>
                <input
                  id="acq_rfid"
                  v-model="form.rfid"
                  type="text"
                  placeholder="Scan / masukkan kode RFID..."
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <label for="acq_date" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pengadaan</label>
                <input
                  id="acq_date"
                  v-model="form.tanggal_pengadaan"
                  type="date"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <label for="acq_source" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Sumber</label>
                <select
                  id="acq_source"
                  v-model="form.source_name"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option v-for="opt in sourceOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
              </div>

              <div>
                <label for="acq_partner" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Sumber</label>
                <input
                  id="acq_partner"
                  v-model="form.source_detail"
                  type="text"
                  list="partners-datalist"
                  placeholder="Nama rekanan / penyumbang"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
                <datalist id="partners-datalist">
                  <option v-for="p in partnerOptions" :key="p" :value="p" />
                </datalist>
              </div>

              <div>
                <label for="acq_media" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bentuk Fisik</label>
                <select
                  id="acq_media"
                  v-model="form.media_name"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="Buku">Buku</option>
                  <option value="Majalah">Majalah</option>
                  <option value="Referensi">Referensi</option>
                  <option value="Audio Visual">Audio Visual</option>
                  <option value="Sumber Elektronik">Sumber Elektronik</option>
                </select>
              </div>

              <div>
                <label for="acq_category" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori</label>
                <select
                  id="acq_category"
                  v-model="form.category_name"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option v-for="opt in categoryOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
              </div>

              <div>
                <label for="acq_rule" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Akses</label>
                <select
                  id="acq_rule"
                  v-model="form.rule_name"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option v-for="opt in ruleOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
              </div>

              <div>
                <label for="acq_lib" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Perpustakaan</label>
                <input
                  id="acq_lib"
                  v-model="form.location_library_name"
                  type="text"
                  placeholder="cth: Pusat"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <label for="acq_room" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Ruang</label>
                <input
                  id="acq_room"
                  v-model="form.location_name"
                  type="text"
                  list="locations-datalist"
                  placeholder="cth: Ruang Layanan Utama"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
                <datalist id="locations-datalist">
                  <option v-for="loc in locationOptions" :key="loc" :value="loc" />
                </datalist>
              </div>

              <div>
                <label for="acq_status" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ketersediaan</label>
                <select
                  id="acq_status"
                  v-model.number="form.status_id"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option :value="1">Tersedia</option>
                  <option :value="3">Rusak / Karantina</option>
                </select>
              </div>

              <div>
                <label for="acq_currency" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Mata Uang</label>
                <select
                  id="acq_currency"
                  v-model="form.currency"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                >
                  <option v-for="cur in currencyOptions" :key="cur.code" :value="cur.code">{{ cur.label }}</option>
                </select>
              </div>

              <div>
                <label for="acq_price" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Harga</label>
                <input
                  id="acq_price"
                  v-model="form.price"
                  type="number"
                  min="0"
                  step="100"
                  placeholder="0"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div>
                <label for="acq_loan_days" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Durasi Pinjam (Hari)</label>
                <input
                  id="acq_loan_days"
                  v-model.number="form.loan_duration_days"
                  type="number"
                  min="1"
                  max="365"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <div v-if="selectedCatalog" class="sm:col-span-2">
                <div class="mb-1 flex items-center justify-between">
                  <label for="acq_call_override" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Panggil</label>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-semibold text-[#008037] hover:bg-[#E6F4EC] dark:hover:bg-blue-950/40"
                    @click="generateCallNumber"
                  >
                    <Wand2 class="h-3 w-3" />
                    Auto-isi
                  </button>
                </div>
                <input
                  id="acq_call_override"
                  v-model="form.call_number"
                  type="text"
                  placeholder="Masukkan nomor panggil..."
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- KOLOM KANAN: LIVE PREVIEW OPAC -->
      <aside class="xl:col-span-4">
        <div class="sticky top-20 space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
            <div class="flex items-center gap-2">
              <Eye class="h-4 w-4 text-[#008037]" />
              <h2 class="text-sm font-bold text-slate-900 dark:text-white">Preview Tampilan OPAC</h2>
            </div>
            <StatusBadge
              :variant="form.is_opac ? 'success' : 'neutral'"
              :label="form.is_opac ? 'Tayang di OPAC' : 'Disembunyikan'"
            />
          </div>

          <div class="rounded-xl border border-[#B3DFC5] bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
            <div class="flex gap-3.5">
              <div class="flex h-24 w-18 shrink-0 flex-col items-center justify-center overflow-hidden rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] text-[#008037] dark:border-blue-900/50 dark:bg-blue-950/40">
                <img
                  v-if="coverPreviewUrl"
                  :src="coverPreviewUrl"
                  alt="Preview sampul OPAC"
                  class="h-full w-full object-cover"
                />
                <template v-else>
                  <BookOpen class="h-5 w-5" />
                  <span class="mt-1 text-[10px] font-bold uppercase">{{ form.media_name }}</span>
                </template>
              </div>
              <div class="min-w-0 flex-1 space-y-1">
                <span class="inline-block rounded bg-[#008037]/10 px-2 py-0.5 font-mono text-[11px] font-bold text-[#008037]">
                  {{ previewCallNumber }}
                </span>
                <h3 class="text-sm font-bold leading-snug text-slate-900 dark:text-white">
                  {{ previewTitle }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">{{ previewAuthor }}</p>
                <p class="text-[11px] text-slate-500">
                  {{ previewPublisherLine }}
                </p>
              </div>
            </div>
          </div>

          <div class="rounded-lg border border-slate-200 p-3 text-xs dark:border-slate-700">
            <p class="mb-2 flex items-center gap-1.5 font-bold text-slate-800 dark:text-slate-100">
              <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
              Ringkasan Pengadaan ({{ form.copies_count }} eksemplar)
            </p>
            <div class="space-y-1.5">
              <div class="flex justify-between gap-2">
                <span class="text-slate-500">Jenis Bahan</span>
                <span class="truncate text-right font-medium">{{ form.worksheet_name }}</span>
              </div>
              <div class="flex justify-between gap-2">
                <span class="text-slate-500">Lokasi</span>
                <span class="truncate text-right font-medium">{{ form.location_library_name }} — {{ form.location_name }}</span>
              </div>
              <div class="flex justify-between gap-2">
                <span class="text-slate-500">Durasi Pinjam</span>
                <span class="font-medium">{{ form.loan_duration_days }} hari</span>
              </div>
              <div class="flex justify-between gap-2">
                <span class="text-slate-500">Status</span>
                <StatusBadge :variant="statusVariantPreview" :label="statusLabelPreview" />
              </div>
            </div>
          </div>

          <div class="flex items-start gap-2 rounded-lg bg-[#E6F4EC]/80 p-3 text-[11px] text-blue-800 dark:bg-blue-950/30 dark:text-emerald-200">
            <Sparkles class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            <span v-if="Number(form.copies_count) > 1">
              Setelah disimpan, sistem membuat {{ form.copies_count }} barcode &amp; menampilkan daftar seluruh barcode yang dibuat.
            </span>
            <span v-else>
              Setelah disimpan, sistem otomatis membuat 1 barcode &amp; membuka halaman edit lengkapnya.
            </span>
          </div>
        </div>
      </aside>
    </div>

    <!-- MODAL: PILIH JUDUL KATALOG -->
    <div
      v-if="showCatalogPicker"
      role="dialog"
      aria-modal="true"
      aria-labelledby="catalog-picker-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="showCatalogPicker = false"
    >
      <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
          <div>
            <h2 id="catalog-picker-title" class="text-sm font-bold text-slate-900 dark:text-white">Pilih Judul Katalog</h2>
            <p class="text-xs text-slate-500">Lampirkan eksemplar baru ke data bibliografis yang sudah tersedia.</p>
          </div>
          <button
            type="button"
            aria-label="Tutup modal pilih judul"
            class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="showCatalogPicker = false"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="border-b border-slate-100 p-4 dark:border-slate-800">
          <div class="relative">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
              v-model="catalogSearch"
              type="search"
              placeholder="Cari judul, pengarang, ISBN, atau BIBID..."
              aria-label="Cari katalog"
              class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
        </div>

        <div class="flex-1 overflow-y-auto p-4">
          <div v-if="catalogsQuery.isLoading.value" class="flex items-center justify-center gap-2 py-10 text-xs text-slate-500">
            <Loader2 class="h-4 w-4 animate-spin" />
            Memuat daftar katalog...
          </div>

          <div
            v-else-if="catalogsQuery.isError.value"
            class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            Gagal memuat daftar katalog. Silakan coba lagi.
          </div>

          <div
            v-else-if="catalogsQuery.data.value && catalogsQuery.data.value.data.length === 0"
            class="py-10 text-center text-xs text-slate-500"
          >
            Tidak ada katalog yang cocok dengan pencarian "{{ catalogSearch }}".
          </div>

          <ul v-else-if="catalogsQuery.data.value" class="divide-y divide-slate-100 dark:divide-slate-800">
            <li
              v-for="cat in catalogsQuery.data.value.data"
              :key="cat.id"
              class="flex items-center justify-between gap-3 py-3"
            >
              <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ cat.title }}</p>
                <p class="mt-0.5 text-[11px] text-slate-500">
                  <span class="font-mono font-semibold text-[#008037]">{{ cat.bibid }}</span>
                  • {{ cat.author ?? '-' }}
                  • {{ cat.publisher ?? '-' }} ({{ cat.publish_year ?? '-' }})
                  <span v-if="cat.isbn"> • ISBN: {{ cat.isbn }}</span>
                </p>
              </div>
              <button
                type="button"
                class="shrink-0 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
                @click="selectCatalog(cat)"
              >
                Pilih
              </button>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- MODAL: HASIL GENERATE MULTIPLE BARCODE -->
    <div
      v-if="createdResult"
      role="dialog"
      aria-modal="true"
      aria-labelledby="created-barcodes-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
          <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400">
            <CheckCircle2 class="h-5 w-5" />
            <h2 id="created-barcodes-title" class="text-sm font-bold text-slate-900 dark:text-white">
              {{ createdResult.barcodes.length }} Eksemplar Berhasil Dibuat
            </h2>
          </div>
          <p class="mt-1 text-xs text-slate-500">
            Judul: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ createdResult.title }}</span>
          </p>
        </div>

        <div class="max-h-64 overflow-y-auto px-6 py-4">
          <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Daftar Barcode Tergenerate</p>
          <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <div
              v-for="bc in createdResult.barcodes"
              :key="bc"
              class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-center font-mono text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            >
              {{ bc }}
            </div>
          </div>
        </div>

        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-6 py-4 dark:border-slate-800">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="router.push({ name: 'acquisitions', query: { tab: 'inventory' } })"
          >
            Kembali ke Daftar Koleksi
          </button>
          <button
            type="button"
            class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]"
            @click="router.push({ name: 'collection-detail', params: { id: createdResult.id } })"
          >
            Lihat Detail Eksemplar Pertama
          </button>
        </div>
      </div>
    </div>
  </form>
</template>
