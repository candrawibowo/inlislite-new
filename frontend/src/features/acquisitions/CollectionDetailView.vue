<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  ArrowLeft,
  BookOpen,
  CheckCircle2,
  ChevronDown,
  Eye,
  History,
  Link2,
  Save,
  ShieldAlert,
  Sparkles,
} from 'lucide-vue-next'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  DEFAULT_WORKSHEET_LABEL,
  WORKSHEET_OPTIONS,
  resolveWorksheetOption,
} from '@/constants/worksheets'
import { acquisitionService } from '@/services/acquisitionService'
import { catalogService } from '@/services/catalogService'
import type { CatalogWorkflowStatus } from '@/types/api'

const route = useRoute()
const router = useRouter()
const queryClient = useQueryClient()

const collectionId = computed(() => Number(route.params.id))

const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const syncNoInduk = ref(true)
const showChangeTitleModal = ref(false)
const catalogSearch = ref('')

const openSections = reactive({
  bibliografis: true,
  cardex: false,
  pengadaan: true,
})

const form = reactive({
  // Data Pengadaan (Koleksi)
  barcode: '',
  rfid: '',
  no_induk: '',
  tanggal_pengadaan: '',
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

  // Cardex (Edisi Serial)
  serial_edition: '',
  serial_publish_date: '',
  serial_accompanying_material: '',
  serial_other_info: '',

  // Data Bibliografis
  worksheet_name: DEFAULT_WORKSHEET_LABEL,
  title: '',
  title_prefix: '',
  sub_title: '',
  responsibility_statement: '',
  former_title: '',
  author: '',
  author_type: 'Nama Depan',
  additional_author: '',
  additional_author_type: 'Nama Depan',
  publish_location: '',
  publisher: '',
  publish_year: '',
  current_frequency: '',
  former_frequency: '',
  physical_pages: '',
  illustration_info: '',
  dimensions: '',
  accompanying_material: '',
  subject: '',
  subject_type: 'Tdk Ada Info Tambahan',
  dewey_no: '',
  call_number: '',
  isbn: '',
  issn: '',
  note_type: 'Catatan Umum',
  notes: '',
  online_location: '',
  workflow_status: 'SIAP_LAYAN' as CatalogWorkflowStatus,
})

const detailQuery = useQuery({
  queryKey: computed(() => ['collection-detail', collectionId.value]),
  queryFn: () => acquisitionService.getCollection(collectionId.value),
  enabled: computed(() => Number.isFinite(collectionId.value) && collectionId.value > 0),
})

watch(
  () => detailQuery.data.value?.data,
  (d) => {
    if (!d) return
    form.barcode = d.barcode ?? ''
    form.rfid = d.rfid ?? ''
    form.no_induk = d.no_induk ?? d.barcode ?? ''
    syncNoInduk.value = form.no_induk === form.barcode
    form.tanggal_pengadaan = d.tanggal_pengadaan ?? ''
    form.source_name = d.source_name ?? 'Pembelian'
    form.source_detail = d.source_detail ?? ''
    form.media_name = d.media_name ?? 'Buku'
    form.category_name = d.category_name ?? 'Koleksi Umum'
    form.rule_name = d.rule_name ?? 'Dapat dipinjam'
    form.location_library_name = d.location_library_name ?? 'Pusat'
    form.location_name = d.location_name ?? 'Ruang Layanan Utama'
    form.status_id = d.status_id ?? 1
    form.currency = d.currency ?? 'IDR'
    form.price = d.price ?? ''
    form.loan_duration_days = d.loan_duration_days ?? 7
    form.is_opac = Boolean(d.is_opac)

    form.serial_edition = d.serial_edition ?? ''
    form.serial_publish_date = d.serial_publish_date ?? ''
    form.serial_accompanying_material = d.serial_accompanying_material ?? ''
    form.serial_other_info = d.serial_other_info ?? ''

    const c = d.catalog
    form.worksheet_name = resolveWorksheetOption(
      d.worksheet_name ?? d.worksheet_id ?? c?.worksheet_name ?? c?.worksheet_id,
    ).label
    form.title = c?.title ?? ''
    form.title_prefix = c?.title_prefix ?? ''
    form.sub_title = c?.sub_title ?? ''
    form.responsibility_statement = c?.responsibility_statement ?? ''
    form.former_title = c?.former_title ?? ''
    form.author = c?.author ?? ''
    form.author_type = c?.author_type ?? 'Nama Depan'
    form.additional_author = c?.additional_author ?? ''
    form.additional_author_type = c?.additional_author_type ?? 'Nama Depan'
    form.publish_location = c?.publish_location ?? ''
    form.publisher = c?.publisher ?? ''
    form.publish_year = c?.publish_year ?? ''
    form.current_frequency = c?.current_frequency ?? ''
    form.former_frequency = c?.former_frequency ?? ''
    form.physical_pages = c?.physical_pages ?? ''
    form.illustration_info = c?.illustration_info ?? ''
    form.dimensions = c?.dimensions ?? ''
    form.accompanying_material = c?.accompanying_material ?? ''
    form.subject = c?.subject ?? ''
    form.subject_type = c?.subject_type ?? 'Tdk Ada Info Tambahan'
    form.dewey_no = c?.dewey_no ?? ''
    form.call_number = c?.call_number ?? ''
    form.isbn = c?.isbn ?? ''
    form.issn = c?.issn ?? ''
    form.note_type = c?.note_type ?? 'Catatan Umum'
    form.notes = c?.notes ?? ''
    form.online_location = c?.online_location ?? ''
    form.workflow_status = c?.workflow_status ?? 'SIAP_LAYAN'
  },
  { immediate: true },
)

watch(
  [() => form.barcode, syncNoInduk],
  ([val, synced]) => {
    if (synced) {
      form.no_induk = val
    }
  },
)

const catalogsQuery = useQuery({
  queryKey: computed(() => ['catalog-picker', catalogSearch.value]),
  queryFn: () => catalogService.list({ search: catalogSearch.value || undefined, page: 1 }),
  enabled: showChangeTitleModal,
})

const saveMutation = useMutation({
  mutationFn: () => {
    const worksheet = resolveWorksheetOption(form.worksheet_name)
    return acquisitionService.updateCollection(collectionId.value, {
      worksheet_id: worksheet.id,
      worksheet_name: worksheet.label,
      barcode: form.barcode.trim(),
      rfid: form.rfid.trim() || null,
      no_induk: (syncNoInduk.value ? form.barcode : form.no_induk).trim(),
      tanggal_pengadaan: form.tanggal_pengadaan || null,
      media_name: form.media_name || null,
      source_name: form.source_name || null,
      source_detail: form.source_detail.trim() || null,
      category_name: form.category_name || null,
      rule_name: form.rule_name || null,
      status_id: Number(form.status_id),
      location_library_name: form.location_library_name || null,
      location_name: form.location_name || null,
      currency: form.currency || 'IDR',
      price: form.price === '' ? null : Number(form.price),
      serial_edition: form.serial_edition.trim() || null,
      serial_publish_date: form.serial_publish_date || null,
      serial_accompanying_material: form.serial_accompanying_material.trim() || null,
      serial_other_info: form.serial_other_info.trim() || null,
      is_opac: Boolean(form.is_opac),
      loan_duration_days: Number(form.loan_duration_days),
      title: form.title.trim(),
      title_prefix: form.title_prefix.trim() || null,
      sub_title: form.sub_title.trim() || null,
      responsibility_statement: form.responsibility_statement.trim() || null,
      former_title: form.former_title.trim() || null,
      author: form.author.trim() || null,
      author_type: form.author_type || null,
      additional_author: form.additional_author.trim() || null,
      additional_author_type: form.additional_author_type || null,
      publisher: form.publisher.trim() || null,
      publish_location: form.publish_location.trim() || null,
      publish_year: form.publish_year.trim() || null,
      current_frequency: form.current_frequency.trim() || null,
      former_frequency: form.former_frequency.trim() || null,
      physical_pages: form.physical_pages.trim() || null,
      illustration_info: form.illustration_info.trim() || null,
      dimensions: form.dimensions.trim() || null,
      accompanying_material: form.accompanying_material.trim() || null,
      isbn: form.isbn.trim() || null,
      issn: form.issn.trim() || null,
      subject: form.subject.trim() || null,
      subject_type: form.subject_type || null,
      dewey_no: form.dewey_no.trim() || null,
      call_number: form.call_number.trim() || null,
      note_type: form.note_type || null,
      notes: form.notes.trim() || null,
      online_location: form.online_location.trim() || null,
      workflow_status: form.workflow_status,
    })
  },
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Perubahan Data Bibliografis, Cardex, dan Data Pengadaan berhasil disimpan.' }
    queryClient.invalidateQueries({ queryKey: ['collection-detail', collectionId.value] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err: Error) => {
    feedback.value = { type: 'error', message: err.message }
  },
})

const showQuarantineConfirm = ref(false)
const changeTitleError = ref('')

const quarantineMutation = useMutation({
  mutationFn: () => acquisitionService.quarantineCollection(collectionId.value),
  onSuccess: () => {
    showQuarantineConfirm.value = false
    feedback.value = { type: 'success', message: 'Eksemplar dipindahkan ke karantina dan disembunyikan dari OPAC.' }
    queryClient.invalidateQueries({ queryKey: ['collection-detail', collectionId.value] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err: Error) => {
    showQuarantineConfirm.value = false
    feedback.value = { type: 'error', message: err.message }
  },
})

const changeTitleMutation = useMutation({
  mutationFn: (catalogId: number) => acquisitionService.changeCollectionTitle(collectionId.value, catalogId),
  onSuccess: () => {
    showChangeTitleModal.value = false
    changeTitleError.value = ''
    feedback.value = { type: 'success', message: 'Judul bibliografis eksemplar berhasil diganti.' }
    queryClient.invalidateQueries({ queryKey: ['collection-detail', collectionId.value] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err: Error) => {
    changeTitleError.value = err.message
  },
})

function handleSave() {
  feedback.value = null
  if (!form.title.trim()) {
    feedback.value = { type: 'error', message: 'Judul Utama wajib diisi.' }
    return
  }
  if (!form.barcode.trim()) {
    feedback.value = { type: 'error', message: 'No Barcode wajib diisi.' }
    return
  }
  if (form.price !== '' && Number(form.price) < 0) {
    feedback.value = { type: 'error', message: 'Harga tidak boleh bernilai negatif.' }
    return
  }
  if (!Number.isFinite(Number(form.loan_duration_days)) || Number(form.loan_duration_days) < 1) {
    feedback.value = { type: 'error', message: 'Durasi pinjam minimal 1 hari.' }
    return
  }
  const onlineUrl = form.online_location.trim()
  if (onlineUrl !== '' && !/^https?:\/\//i.test(onlineUrl)) {
    feedback.value = { type: 'error', message: 'Tautan Koleksi Daring harus diawali dengan http:// atau https://.' }
    return
  }
  saveMutation.mutate()
}

function handleQuarantine() {
  showQuarantineConfirm.value = true
}

function goBack() {
  router.push({ name: 'acquisitions', query: { tab: 'inventory' } })
}

const statusLabelPreview = computed(() => {
  if (Number(form.status_id) === 1) return 'Tersedia'
  if (Number(form.status_id) === 5) return 'Dipinjam'
  return 'Rusak / Karantina'
})
</script>

<template>
  <div class="space-y-5">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          @click="goBack"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Selesai
        </button>
        <div>
          <h1 class="text-base font-bold text-slate-900 dark:text-white">
            Edit Koleksi &amp; Data Bibliografis
          </h1>
          <p class="text-xs text-slate-500">
            No Barcode <span class="font-mono font-semibold text-[#008037]">{{ form.barcode || '-' }}</span>
            <span v-if="detailQuery.data.value?.data.catalog?.bibid">
              • BIBID <span class="font-mono">{{ detailQuery.data.value?.data.catalog?.bibid }}</span>
            </span>
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          @click="showChangeTitleModal = true"
        >
          <Link2 class="h-3.5 w-3.5" />
          Ganti Judul
        </button>
        <button
          type="button"
          :disabled="quarantineMutation.isPending.value || form.status_id === 5"
          class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-50 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
          @click="handleQuarantine"
        >
          <ShieldAlert class="h-3.5 w-3.5" />
          Pindahkan ke Karantina
        </button>
        <button
          type="button"
          :disabled="saveMutation.isPending.value || !form.title.trim() || !form.barcode.trim()"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          @click="handleSave"
        >
          <Save class="h-3.5 w-3.5" />
          {{ saveMutation.isPending.value ? 'Menyimpan...' : 'Simpan Perubahan' }}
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

    <div
      v-if="!Number.isFinite(collectionId) || collectionId <= 0"
      class="rounded-xl border border-rose-200 bg-rose-50 p-6 text-center text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
    >
      <p class="font-semibold">ID koleksi tidak valid.</p>
      <button type="button" class="mt-3 rounded-lg border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-300" @click="goBack">
        Kembali ke Daftar Koleksi
      </button>
    </div>
    <div
      v-else-if="detailQuery.isError.value"
      class="rounded-xl border border-rose-200 bg-rose-50 p-6 text-center text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
    >
      <p class="font-semibold">Gagal memuat detail koleksi.</p>
      <div class="mt-3 flex items-center justify-center gap-2">
        <button type="button" class="rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700" @click="detailQuery.refetch()">
          Coba Lagi
        </button>
        <button type="button" class="rounded-lg border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-300" @click="goBack">
          Kembali
        </button>
      </div>
    </div>

    <div v-if="detailQuery.isLoading.value" class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">
      Memuat detail koleksi &amp; data bibliografis...
    </div>

    <!-- Layout 2 Kolom (Opsi A): Kiri 3 Accordion Form INLISLite 3, Kanan Live Preview OPAC -->
    <div v-else-if="detailQuery.data.value?.data" class="grid grid-cols-1 gap-5 xl:grid-cols-12">
      <!-- KOLOM KIRI -->
      <div class="space-y-4 xl:col-span-8">
        <!-- Jenis Bahan -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
            <label for="detail_worksheet_name" class="text-xs font-bold text-slate-700 dark:text-slate-200 sm:col-span-3">Jenis Bahan</label>
            <select
              id="detail_worksheet_name"
              v-model="form.worksheet_name"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-9"
            >
              <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="ws.label">
                {{ ws.label }}
              </option>
            </select>
          </div>
        </section>

        <!-- ACCORDION 1: DATA BIBLIOGRAFIS (#collapseTwo) -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            @click="openSections.bibliografis = !openSections.bibliografis"
          >
            <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Data Bibliografis</span>
            <ChevronDown
              class="h-4 w-4 text-slate-500 transition-transform"
              :class="openSections.bibliografis ? 'rotate-180' : ''"
            />
          </button>

          <div v-if="openSections.bibliografis" class="space-y-6 p-5">
            <!-- Sub-kelompok: Judul -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Judul</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-8">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Utama *</label>
                  <input v-model="form.title" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-4">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Diawali kata sandang</label>
                  <input v-model="form.title_prefix" type="text" placeholder="The / A / An..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-6">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Anak Judul</label>
                  <input v-model="form.sub_title" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-6">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penanggung Jawab</label>
                  <input v-model="form.responsibility_statement" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-12">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Sebelumnya</label>
                  <input v-model="form.former_title" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
              </div>
            </div>

            <!-- Sub-kelompok: Tajuk Pengarang -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Tajuk Pengarang</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-7">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tajuk Pengarang Utama</label>
                  <input v-model="form.author" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-5">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Format Nama Utama</label>
                  <select v-model="form.author_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                    <option value="Nama Depan">Nama Depan</option>
                    <option value="Nama Belakang">Nama Belakang</option>
                    <option value="Nama Keluarga">Nama Keluarga</option>
                  </select>
                </div>
                <div class="sm:col-span-7">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tajuk Pengarang Tambahan</label>
                  <input v-model="form.additional_author" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-5">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Format Nama Tambahan</label>
                  <select v-model="form.additional_author_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                    <option value="Nama Depan">Nama Depan</option>
                    <option value="Nama Belakang">Nama Belakang</option>
                    <option value="Nama Keluarga">Nama Keluarga</option>
                  </select>
                </div>
              </div>
            </div>

            <!-- Sub-kelompok: Penerbitan -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Penerbitan</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Terbit</label>
                  <input v-model="form.publish_location" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penerbit</label>
                  <input v-model="form.publisher" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Terbit</label>
                  <input v-model="form.publish_year" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Frekuensi Saat Ini</label>
                  <input v-model="form.current_frequency" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-2">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Frekuensi Publikasi Sebelumnya</label>
                  <input v-model="form.former_frequency" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
              </div>
            </div>

            <!-- Sub-kelompok: Deskripsi Fisik -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Deskripsi Fisik</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Halaman</label>
                  <input v-model="form.physical_pages" type="text" placeholder="xii, 240 hlm." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ket. Ilustrasi</label>
                  <input v-model="form.illustration_info" type="text" placeholder="ilus." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Dimensi</label>
                  <input v-model="form.dimensions" type="text" placeholder="23 cm" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bahan Sertaan</label>
                  <input v-model="form.accompanying_material" type="text" placeholder="1 CD-ROM" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
              </div>
            </div>

            <!-- Sub-kelompok: Subjek, Klasifikasi, ISSN/ISBN -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Subjek, Klasifikasi &amp; Standar</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Subjek</label>
                  <input v-model="form.subject" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Info Tambahan Subjek</label>
                  <select v-model="form.subject_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                    <option value="Tdk Ada Info Tambahan">Tdk Ada Info Tambahan</option>
                    <option value="Nama Orang">Nama Orang</option>
                    <option value="Nama Badan">Nama Badan</option>
                    <option value="Nama Geografis">Nama Geografis</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Klas UDC</label>
                  <input v-model="form.dewey_no" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Panggil</label>
                  <input v-model="form.call_number" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">ISSN</label>
                  <input v-model="form.issn" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">ISBN</label>
                  <input v-model="form.isbn" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="sm:col-span-2">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Koleksi Daring</label>
                  <input v-model="form.online_location" type="text" placeholder="https://..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
              </div>
            </div>

            <!-- Sub-kelompok: Catatan -->
            <div class="space-y-3">
              <h3 class="border-b border-slate-100 pb-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">Catatan</h3>
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Catatan</label>
                  <select v-model="form.note_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                    <option value="Abstrak / Anotasi">Abstrak / Anotasi</option>
                    <option value="Catatan Disertasi">Catatan Disertasi</option>
                    <option value="Catatan Bibliografi">Catatan Bibliografi</option>
                    <option value="Rincian Isi">Rincian Isi</option>
                    <option value="Catatan Umum">Catatan Umum</option>
                  </select>
                </div>
                <div class="sm:col-span-8">
                  <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan</label>
                  <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- ACCORDION 2: CARDEX (EDISI SERIAL) (#collapseTwo2) -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            @click="openSections.cardex = !openSections.cardex"
          >
            <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Cardex (Edisi Serial)</span>
            <ChevronDown
              class="h-4 w-4 text-slate-500 transition-transform"
              :class="openSections.cardex ? 'rotate-180' : ''"
            />
          </button>

          <div v-if="openSections.cardex" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Edisi Serial</label>
              <input v-model="form.serial_edition" type="text" placeholder="Vol. 1 No. 1" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal terbit edisi serial</label>
              <input v-model="form.serial_publish_date" type="date" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bahan Sertaan</label>
              <input v-model="form.serial_accompanying_material" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain</label>
              <input v-model="form.serial_other_info" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </section>

        <!-- ACCORDION 3: DATA PENGADAAN (#collapseThree) -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            @click="openSections.pengadaan = !openSections.pengadaan"
          >
            <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Data Pengadaan</span>
            <ChevronDown
              class="h-4 w-4 text-slate-500 transition-transform"
              :class="openSections.pengadaan ? 'rotate-180' : ''"
            />
          </button>

          <div v-if="openSections.pengadaan" class="space-y-4 p-5">
            <div class="flex items-center justify-end">
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input v-model="form.is_opac" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#008037] focus:ring-[#008037]" />
                Tampil di OPAC
              </label>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <div>
                <div class="mb-1 flex items-center justify-between">
                  <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">No. Induk *</label>
                  <label class="inline-flex cursor-pointer items-center gap-1 text-[11px] text-[#008037]">
                    <input v-model="syncNoInduk" type="checkbox" class="h-3 w-3 rounded" />
                    Samakan Barcode
                  </label>
                </div>
                <input
                  v-model="form.no_induk"
                  type="text"
                  :readonly="syncNoInduk"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700"
                  :class="syncNoInduk ? 'bg-slate-100 text-slate-600 dark:bg-slate-800/60 dark:text-slate-400' : 'bg-white dark:bg-slate-800'"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No Barcode *</label>
                <input v-model="form.barcode" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">RFID</label>
                <input v-model="form.rfid" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pengadaan</label>
                <input v-model="form.tanggal_pengadaan" type="date" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Sumber</label>
                <select v-model="form.source_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Pembelian">Pembelian</option>
                  <option value="Hadiah / Hibah">Hadiah / Hibah</option>
                  <option value="Deposit">Deposit</option>
                  <option value="Tukar Menukar">Tukar Menukar</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Sumber</label>
                <input v-model="form.source_detail" type="text" placeholder="Nama rekanan / penyumbang" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bentuk Fisik</label>
                <select v-model="form.media_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Buku">Buku</option>
                  <option value="Majalah">Majalah</option>
                  <option value="Referensi">Referensi</option>
                  <option value="Audio Visual">Audio Visual</option>
                  <option value="Sumber Elektronik">Sumber Elektronik</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori</label>
                <select v-model="form.category_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Koleksi Umum">Koleksi Umum</option>
                  <option value="Koleksi Referensi">Koleksi Referensi</option>
                  <option value="Koleksi Cadangan">Koleksi Cadangan</option>
                  <option value="Terbitan Berkala">Terbitan Berkala</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Akses</label>
                <select v-model="form.rule_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Dapat dipinjam">Dapat dipinjam</option>
                  <option value="Baca di tempat">Baca di tempat</option>
                  <option value="Referensi terbatas">Referensi terbatas</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Perpustakaan</label>
                <input v-model="form.location_library_name" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Ruang</label>
                <input v-model="form.location_name" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ketersediaan</label>
                <select v-model.number="form.status_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option :value="1">Tersedia</option>
                  <option :value="5">Dipinjam</option>
                  <option :value="3">Rusak / Karantina</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Mata Uang</label>
                <select v-model="form.currency" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="IDR">IDR (Rupiah)</option>
                  <option value="USD">USD</option>
                  <option value="EUR">EUR</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Harga</label>
                <input v-model="form.price" type="number" min="0" step="100" placeholder="0" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Panggil</label>
                <input v-model="form.call_number" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Durasi Pinjam (Hari) *</label>
                <input v-model.number="form.loan_duration_days" type="number" min="1" max="365" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status Alur Kerja</label>
                <select v-model="form.workflow_status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                  <option value="AKUISISI_DRAFT">Draft Akuisisi</option>
                  <option value="KATALOGISASI">Katalogisasi</option>
                  <option value="SIAP_LAYAN">Siap Layan</option>
                  <option value="KARANTINA">Karantina</option>
                </select>
              </div>
            </div>
          </div>
        </section>

        <!-- Histori Perubahan -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="mb-3 flex items-center gap-2">
            <History class="h-4 w-4 text-slate-500" />
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Histori Perubahan</h2>
          </div>
          <div v-if="(detailQuery.data.value.data.history?.length ?? 0) === 0" class="text-xs text-slate-500">
            Belum ada catatan perubahan untuk eksemplar ini.
          </div>
          <ul v-else class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
            <li v-for="h in detailQuery.data.value.data.history" :key="h.id" class="flex items-center justify-between py-2">
              <div>
                <span class="font-semibold text-slate-800 dark:text-slate-100">{{ h.user_name }}</span>
                <span class="ml-2 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                  {{ h.action }}
                </span>
              </div>
              <span class="text-slate-400">{{ h.created_at ? new Date(h.created_at).toLocaleString('id-ID') : '-' }}</span>
            </li>
          </ul>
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

          <div
            class="rounded-xl border p-4 transition-opacity"
            :class="
              form.is_opac
                ? 'border-[#B3DFC5] bg-slate-50/70 dark:border-slate-700 dark:bg-slate-800/50'
                : 'border-dashed border-slate-300 bg-slate-50/40 opacity-70 dark:border-slate-700 dark:bg-slate-800/30'
            "
          >
            <div class="flex gap-3.5">
              <div class="flex h-28 w-20 shrink-0 flex-col items-center justify-center rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] text-[#008037] dark:border-blue-900/50 dark:bg-blue-950/40">
                <BookOpen class="h-6 w-6" />
                <span class="mt-1 text-[10px] font-bold uppercase">{{ form.media_name || 'Buku' }}</span>
              </div>
              <div class="min-w-0 flex-1 space-y-1">
                <span class="inline-block rounded bg-[#008037]/10 px-2 py-0.5 font-mono text-[11px] font-bold text-[#008037]">
                  {{ form.call_number || 'NO-CALL' }}
                </span>
                <h3 class="text-sm font-bold leading-snug text-slate-900 dark:text-white">
                  {{ form.title || '(Judul belum diisi)' }}
                  <span v-if="form.sub_title" class="font-normal text-slate-600 dark:text-slate-300"> : {{ form.sub_title }}</span>
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                  {{ form.author || 'Pengarang tidak diketahui' }}
                  <span v-if="form.additional_author">; {{ form.additional_author }}</span>
                </p>
                <p class="text-[11px] text-slate-500">
                  {{ form.publish_location || '-' }} : {{ form.publisher || '-' }}, {{ form.publish_year || '-' }}
                </p>
              </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-200/80 pt-3 text-xs dark:border-slate-700">
              <div>
                <dt class="text-[11px] text-slate-400">ISBN / ISSN</dt>
                <dd class="font-mono font-medium text-slate-700 dark:text-slate-200">{{ form.isbn || form.issn || '-' }}</dd>
              </div>
              <div>
                <dt class="text-[11px] text-slate-400">Subjek</dt>
                <dd class="font-medium text-slate-700 dark:text-slate-200">{{ form.subject || '-' }}</dd>
              </div>
              <div>
                <dt class="text-[11px] text-slate-400">No. Klas UDC</dt>
                <dd class="font-mono font-medium text-slate-700 dark:text-slate-200">{{ form.dewey_no || '-' }}</dd>
              </div>
              <div>
                <dt class="text-[11px] text-slate-400">Deskripsi Fisik</dt>
                <dd class="font-medium text-slate-700 dark:text-slate-200">
                  {{ [form.physical_pages, form.illustration_info, form.dimensions].filter(Boolean).join(' ; ') || '-' }}
                </dd>
              </div>
            </dl>
          </div>

          <!-- Ringkasan Ketersediaan Eksemplar di OPAC -->
          <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-700">
            <p class="mb-2 flex items-center gap-1.5 text-xs font-bold text-slate-800 dark:text-slate-100">
              <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
              Ketersediaan Eksemplar Ini di OPAC
            </p>
            <div class="space-y-1.5 text-xs">
              <div class="flex justify-between">
                <span class="text-slate-500">No Barcode / Induk</span>
                <span class="font-mono font-semibold text-slate-800 dark:text-slate-100">{{ form.barcode || '-' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Lokasi</span>
                <span class="text-right font-medium text-slate-800 dark:text-slate-100">
                  {{ form.location_library_name }} — {{ form.location_name }}
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Akses Layanan</span>
                <span class="font-medium text-slate-800 dark:text-slate-100">{{ form.rule_name }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Status</span>
                <StatusBadge :variant="Number(form.status_id) === 1 ? 'success' : 'primary'" :label="statusLabelPreview" />
              </div>
            </div>
          </div>

          <div class="flex items-start gap-2 rounded-lg bg-[#E6F4EC]/80 p-3 text-[11px] text-blue-800 dark:bg-blue-950/30 dark:text-emerald-200">
            <Sparkles class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            <span>Preview diperbarui secara langsung saat Anda mengubah form di sebelah kiri. Klik <b>Simpan Perubahan</b> untuk menerapkan ke database &amp; OPAC.</span>
          </div>
        </div>
      </aside>
    </div>

    <!-- Modal Ganti Judul -->
    <div
      v-if="showChangeTitleModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-xl rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex items-center justify-between">
          <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ganti Judul Bibliografis</h3>
          <button type="button" class="text-xs text-slate-500 hover:text-slate-800" @click="showChangeTitleModal = false">
            Tutup
          </button>
        </div>
        <input
          v-model="catalogSearch"
          type="search"
          placeholder="Cari judul, pengarang, atau BIBID katalog..."
          class="mb-3 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
        />
        <div
          v-if="changeTitleError"
          role="alert"
          class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
        >
          {{ changeTitleError }}
        </div>
        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
          <div v-if="catalogsQuery.isLoading.value" class="p-4 text-center text-xs text-slate-500">
            Mencari katalog...
          </div>
          <div
            v-else-if="(catalogsQuery.data.value?.data ?? []).length === 0"
            class="p-4 text-center text-xs text-slate-400"
          >
            Tidak ada katalog yang cocok dengan pencarian.
          </div>
          <button
            v-for="cat in catalogsQuery.data.value?.data ?? []"
            :key="cat.id"
            type="button"
            class="flex w-full items-center justify-between px-3 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-800/60"
            @click="changeTitleMutation.mutate(cat.id)"
          >
            <div>
              <p class="text-xs font-semibold text-slate-900 dark:text-white">{{ cat.title }}</p>
              <p class="text-[11px] text-slate-500">{{ cat.author ?? '-' }} • {{ cat.bibid }}</p>
            </div>
            <span class="rounded bg-[#E6F4EC] px-2 py-0.5 text-[11px] font-semibold text-[#008037]">Pilih</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Karantina -->
    <div
      v-if="showQuarantineConfirm"
      role="dialog"
      aria-modal="true"
      aria-labelledby="quarantine-confirm-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <h3 id="quarantine-confirm-title" class="text-sm font-bold text-slate-900 dark:text-white">
          Konfirmasi Karantina Koleksi
        </h3>
        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
          Eksemplar <strong>{{ form.barcode || '-' }}</strong> akan dipindahkan ke Karantina Koleksi dan disembunyikan dari OPAC. Lanjutkan?
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="showQuarantineConfirm = false"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="quarantineMutation.isPending.value"
            class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
            @click="quarantineMutation.mutate()"
          >
            {{ quarantineMutation.isPending.value ? 'Memproses...' : 'Ya, Karantina' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
