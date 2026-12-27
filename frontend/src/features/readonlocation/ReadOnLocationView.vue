<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { BookOpen, ChevronDown, Download, FileSpreadsheet, RotateCcw, Trash2 } from 'lucide-vue-next'
import { supportService } from '@/services/supportService'
import { useToast } from '@/composables/useToast'
import PaginationBar from '@/components/PaginationBar.vue'

type ReadTab = 'anggota' | 'nonanggota' | 'returned'

const route = useRoute()
const queryClient = useQueryClient()
const toast = useToast()

const activeTab = computed<ReadTab>(() => {
  const t = String(route.query.tab ?? 'anggota')
  if (t === 'nonanggota' || t === 'returned') return t
  return 'anggota'
})

const tabTitle = computed(() => {
  if (activeTab.value === 'nonanggota') return 'Koleksi Yang Dibaca — Non Anggota'
  if (activeTab.value === 'returned') return 'Pengembalian Koleksi Baca Ditempat'
  return 'Koleksi Yang Dibaca — Anggota'
})

const page = ref(1)
const perPage = ref(10)
const showExportMenu = ref(false)
const showQuickForm = ref(false)
const formError = ref('')
const highlightedId = ref<number | null>(null)
const returnFlash = ref(false)
let highlightTimer: number | undefined

// Form scan pengembalian (khusus tab Pengembalian Koleksi Baca Ditempat)
const returnBarcode = ref('')

// Quick form catat baca ditempat (tab Anggota / Non Anggota)
const scanForm = ref({
  barcode: '',
  member_no: '',
  visitor_name: '',
  location: 'Ruang Baca Umum',
})

const filters = ref({
  tgl_kembali: '',
  barcode: '',
  member_no: '',
  member_name: '',
  no_pengunjung: '',
  visitor_name: '',
  title: '',
  media_name: '',
  location_library: '',
  location_name: '',
})

watch(activeTab, () => {
  page.value = 1
  showExportMenu.value = false
  returnBarcode.value = ''
  resetFilters()
})

function resetFilters() {
  filters.value = {
    tgl_kembali: '',
    barcode: '',
    member_no: '',
    member_name: '',
    no_pengunjung: '',
    visitor_name: '',
    title: '',
    media_name: '',
    location_library: '',
    location_name: '',
  }
  page.value = 1
}

function onFilterChange() {
  page.value = 1
}

const queryParams = computed(() => ({
  tab: activeTab.value,
  page: page.value,
  per_page: perPage.value,
  tgl_kembali: activeTab.value === 'returned' ? filters.value.tgl_kembali || undefined : undefined,
  barcode: filters.value.barcode.trim() || undefined,
  member_no: filters.value.member_no.trim() || undefined,
  member_name: filters.value.member_name.trim() || undefined,
  no_pengunjung: filters.value.no_pengunjung.trim() || undefined,
  visitor_name: filters.value.visitor_name.trim() || undefined,
  title: filters.value.title.trim() || undefined,
  media_name: filters.value.media_name.trim() || undefined,
  location_library: filters.value.location_library.trim() || undefined,
  location_name: filters.value.location_name.trim() || undefined,
}))

const readQuery = useQuery({
  queryKey: computed(() => ['read-on-location', queryParams.value]),
  queryFn: () => supportService.listReadOnLocation(queryParams.value),
  placeholderData: keepPreviousData,
})

const readItems = computed(() => readQuery.data.value?.data ?? [])
const readMeta = computed(() => {
  const m = readQuery.data.value?.meta
  return {
    page: m?.page ?? page.value,
    perPage: m?.per_page ?? perPage.value,
    total: m?.total ?? readItems.value.length,
    totalPages: m?.total_pages ?? 1,
  }
})

const returnMutation = useMutation({
  mutationFn: () => supportService.scanReadOnLocation({ barcode: returnBarcode.value.trim(), mode: 'out' }),
  onSuccess: (res) => {
    toast.success(res.message || 'Koleksi baca di tempat berhasil dikembalikan.')
    returnBarcode.value = ''
    returnFlash.value = true
    page.value = 1
    if (highlightTimer) window.clearTimeout(highlightTimer)
    highlightTimer = window.setTimeout(() => {
      returnFlash.value = false
    }, 1800)
    queryClient.invalidateQueries({ queryKey: ['read-on-location'] })
  },
  onError: (err: Error) => toast.error(err.message || 'Gagal memproses pengembalian.'),
})

const createMutation = useMutation({
  mutationFn: () =>
    supportService.scanReadOnLocation({
      barcode: scanForm.value.barcode.trim(),
      mode: 'in',
      member_no: activeTab.value === 'anggota' ? scanForm.value.member_no.trim() || undefined : undefined,
      visitor_name: activeTab.value === 'nonanggota' ? scanForm.value.visitor_name.trim() || undefined : undefined,
      location: scanForm.value.location.trim() || undefined,
    }),
  onSuccess: (res) => {
    formError.value = ''
    toast.success(res.message || 'Koleksi tercatat dibaca di tempat.')
    highlightedId.value = res.data?.id ?? null
    if (highlightTimer) window.clearTimeout(highlightTimer)
    highlightTimer = window.setTimeout(() => {
      highlightedId.value = null
    }, 2200)
    showQuickForm.value = false
    page.value = 1
    scanForm.value.barcode = ''
    scanForm.value.member_no = ''
    scanForm.value.visitor_name = ''
    queryClient.invalidateQueries({ queryKey: ['read-on-location'] })
  },
  onError: (err: Error) => {
    const msg = err.message || 'Gagal mencatat baca di tempat.'
    formError.value = msg
    toast.error(msg)
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => supportService.deleteReadOnLocation(id),
  onSuccess: () => {
    toast.success('Data baca di tempat berhasil dihapus.')
    queryClient.invalidateQueries({ queryKey: ['read-on-location'] })
  },
  onError: (err: Error) => toast.error(err.message || 'Gagal menghapus data.'),
})

function confirmDelete(id: number) {
  if (window.confirm('Apakah Anda yakin ingin menghapus data baca di tempat ini?')) {
    deleteMutation.mutate(id)
  }
}

async function exportData(format: 'csv' | 'excel') {
  showExportMenu.value = false
  const res = await supportService.listReadOnLocation({ ...queryParams.value, all: true, page: 1 })
  const rows = res.data ?? []
  if (rows.length === 0) return

  let headers: string[] = []
  let mapped: string[][] = []

  if (activeTab.value === 'anggota') {
    headers = ['No', 'Waktu Kunjungan', 'No Barcode', 'No Anggota', 'Nama', 'Judul', 'Bentuk Fisik', 'Lokasi Perpustakaan', 'Lokasi Ruang']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.read_at ?? '-',
      r.barcode ?? '-',
      r.member_no ?? '-',
      r.member_name ?? '-',
      r.title ?? '-',
      r.media_name ?? '-',
      r.location_library ?? '-',
      r.location ?? '-',
    ])
  } else if (activeTab.value === 'nonanggota') {
    headers = ['No', 'Waktu Kunjungan', 'No Barcode', 'No Pengunjung', 'Nama', 'Judul', 'Bentuk Fisik', 'Lokasi Perpustakaan', 'Lokasi Ruang']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.read_at ?? '-',
      r.barcode ?? '-',
      r.no_pengunjung ?? '-',
      r.visitor_name ?? '-',
      r.title ?? '-',
      r.media_name ?? '-',
      r.location_library ?? '-',
      r.location ?? '-',
    ])
  } else {
    headers = ['No', 'Tgl. Pengembalian', 'Nomor Barcode', 'Judul', 'Nomor Anggota', 'Nama Anggota', 'Nomor Pengunjung', 'Nama Pengunjung', 'Waktu Mulai Baca']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.returned_at ?? '-',
      r.barcode ?? '-',
      r.title ?? '-',
      r.member_no ?? '-',
      r.member_name ?? '-',
      r.no_pengunjung ?? '-',
      r.visitor_name ?? '-',
      r.read_at ?? '-',
    ])
  }

  if (format === 'csv') {
    const lines = [
      headers.map((h) => `"${h}"`).join(','),
      ...mapped.map((r) => r.map((v) => `"${v.replace(/"/g, '""')}"`).join(',')),
    ]
    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
    triggerDownload(blob, `baca-ditempat-${activeTab.value}.csv`)
    return
  }

  const ths = headers.map((h) => `<th>${h}</th>`).join('')
  const trs = mapped.map((r) => `<tr>${r.map((v) => `<td>${v}</td>`).join('')}</tr>`).join('')
  const html = `<html><head><meta charset="UTF-8" /></head><body><h3>${tabTitle.value}</h3><table border="1"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></body></html>`
  const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8;' })
  triggerDownload(blob, `baca-ditempat-${activeTab.value}.xls`)
}

function triggerDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  a.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="flex items-center gap-2 text-xl font-semibold tracking-tight">
          <BookOpen class="h-5 w-5 text-[#008037]" />
          {{ tabTitle }}
        </h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          {{
            activeTab === 'returned'
              ? 'Scan nomor barcode koleksi untuk menandai pengembalian ke rak dan memperbarui status koleksi menjadi Tersedia.'
              : 'Daftar koleksi yang sedang/pernah dibaca di tempat dengan filter per kolom, export, reset, dan hapus data.'
          }}
        </p>
      </div>
      <button
        v-if="activeTab !== 'returned'"
        type="button"
        class="rounded-lg bg-[#008037] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]"
        @click="showQuickForm = !showQuickForm"
      >
        {{ showQuickForm ? 'Tutup Form Catat' : '+ Catat Baca Ditempat' }}
      </button>
    </div>

    <!-- Form Scan Pengembalian (khusus Pengembalian Koleksi Baca Ditempat, sesuai inlislite3) -->
    <section
      v-if="activeTab === 'returned'"
      class="rounded-xl border bg-white p-5 transition-colors duration-500 dark:bg-slate-900"
      :class="returnFlash ? 'border-emerald-400 bg-emerald-50/40 dark:border-emerald-700' : 'border-slate-200 dark:border-slate-800'"
    >
      <form class="flex flex-wrap items-center gap-3" @submit.prevent="returnMutation.mutate()">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Barcode :</label>
        <input
          v-model="returnBarcode"
          type="text"
          autofocus
          required
          placeholder="Enter No.Barcode"
          class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
        />
        <button
          type="submit"
          :disabled="returnMutation.isPending.value"
          class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-amber-600 disabled:opacity-60"
        >
          {{ returnMutation.isPending.value ? 'Memproses...' : 'Ok' }}
        </button>
      </form>
    </section>

    <!-- Form Catat Baca Ditempat (opsional pada tab Anggota / Non Anggota) -->
    <Transition v-else name="panel-slide">
      <section
        v-if="showQuickForm"
        class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      >
        <div
          v-if="formError"
          role="alert"
          class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
        >
          {{ formError }}
        </div>
        <form class="grid grid-cols-1 gap-3 md:grid-cols-4" @submit.prevent="formError = ''; createMutation.mutate()">
          <input
            v-model="scanForm.barcode"
            type="text"
            required
            placeholder="Nomor Barcode Koleksi *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @input="formError = ''"
          />
          <input
            v-if="activeTab === 'anggota'"
            v-model="scanForm.member_no"
            type="text"
            required
            placeholder="Nomor Anggota *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @input="formError = ''"
          />
          <input
            v-else
            v-model="scanForm.visitor_name"
            type="text"
            required
            placeholder="Nama Pengunjung *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
          <input
            v-model="scanForm.location"
            type="text"
            placeholder="Lokasi Ruang"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
          <div>
            <button
              type="submit"
              :disabled="createMutation.isPending.value"
              class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
            >
              {{ createMutation.isPending.value ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </section>
    </Transition>

    <!-- GridView Table (sesuai inlislite3) -->
    <section class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
        <div class="flex items-center gap-2 text-xs">
          <label class="font-medium text-slate-600 dark:text-slate-300">Tampilkan :</label>
          <select
            v-model.number="perPage"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @change="page = 1"
          >
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
        </div>

        <div class="flex items-center gap-2">
          <div class="relative">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
              @click="showExportMenu = !showExportMenu"
            >
              <Download class="h-3.5 w-3.5" />
              Export
              <ChevronDown class="h-3.5 w-3.5" />
            </button>
            <div
              v-if="showExportMenu"
              class="absolute right-0 z-20 mt-1 w-40 rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-900"
            >
              <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800" @click="exportData('excel')">
                <FileSpreadsheet class="h-3.5 w-3.5 text-emerald-600" />
                Excel (.xls)
              </button>
              <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800" @click="exportData('csv')">
                <Download class="h-3.5 w-3.5 text-[#008037]" />
                CSV (.csv)
              </button>
            </div>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#0284C7] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#0369A1]"
            @click="resetFilters"
          >
            <RotateCcw class="h-3.5 w-3.5" />
            Reset List
          </button>
        </div>
      </div>

      <div tabindex="0" role="region" :aria-label="tabTitle" class="table-region overflow-x-auto">
        <table class="min-w-full text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
            <!-- Headers -->
            <tr>
              <th class="w-12 px-3 py-2.5 font-semibold">#</th>

              <template v-if="activeTab === 'returned'">
                <th class="px-3 py-2.5 font-semibold">Tgl. Pengembalian</th>
                <th class="px-3 py-2.5 font-semibold">Nomor Barcode</th>
                <th class="px-3 py-2.5 font-semibold">Judul</th>
                <th class="px-3 py-2.5 font-semibold">Nomor Anggota</th>
                <th class="px-3 py-2.5 font-semibold">Nama Anggota</th>
                <th class="px-3 py-2.5 font-semibold">Nomor Pengunjung</th>
                <th class="px-3 py-2.5 font-semibold">Nama Pengunjung</th>
                <th class="px-3 py-2.5 font-semibold">Waktu Mulai Baca</th>
              </template>
              <template v-else-if="activeTab === 'anggota'">
                <th class="px-3 py-2.5 font-semibold">Waktu Kunjungan</th>
                <th class="px-3 py-2.5 font-semibold">No Barcode</th>
                <th class="px-3 py-2.5 font-semibold">No Anggota</th>
                <th class="px-3 py-2.5 font-semibold">Nama</th>
                <th class="px-3 py-2.5 font-semibold">Judul</th>
                <th class="px-3 py-2.5 font-semibold">Bentuk Fisik</th>
                <th class="px-3 py-2.5 font-semibold">Lokasi Perpustakaan</th>
                <th class="px-3 py-2.5 font-semibold">Lokasi Ruang</th>
              </template>
              <template v-else>
                <th class="px-3 py-2.5 font-semibold">Waktu Kunjungan</th>
                <th class="px-3 py-2.5 font-semibold">No Barcode</th>
                <th class="px-3 py-2.5 font-semibold">No Pengunjung</th>
                <th class="px-3 py-2.5 font-semibold">Nama</th>
                <th class="px-3 py-2.5 font-semibold">Judul</th>
                <th class="px-3 py-2.5 font-semibold">Bentuk Fisik</th>
                <th class="px-3 py-2.5 font-semibold">Lokasi Perpustakaan</th>
                <th class="px-3 py-2.5 font-semibold">Lokasi Ruang</th>
              </template>
              <th class="w-20 px-3 py-2.5 text-center font-semibold">Aksi</th>
            </tr>

            <!-- Inline Filter Row -->
            <tr class="border-t border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
              <th class="px-3 py-1.5"></th>

              <template v-if="activeTab === 'returned'">
                <th class="px-3 py-1.5"><input v-model="filters.tgl_kembali" type="date" class="w-full min-w-[125px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @change="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.barcode" type="text" placeholder="Barcode..." class="w-full min-w-[95px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.title" type="text" placeholder="Judul..." class="w-full min-w-[130px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.member_no" type="text" placeholder="No. anggota..." class="w-full min-w-[90px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.member_name" type="text" placeholder="Nama anggota..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.no_pengunjung" type="text" placeholder="No. pengunjung..." class="w-full min-w-[95px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.visitor_name" type="text" placeholder="Nama tamu..." class="w-full min-w-[105px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"></th>
              </template>
              <template v-else-if="activeTab === 'anggota'">
                <th class="px-3 py-1.5"></th>
                <th class="px-3 py-1.5"></th>
                <th class="px-3 py-1.5"><input v-model="filters.member_no" type="text" placeholder="No. anggota..." class="w-full min-w-[90px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.member_name" type="text" placeholder="Nama..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.title" type="text" placeholder="Judul..." class="w-full min-w-[130px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.media_name" type="text" placeholder="Bentuk..." class="w-full min-w-[85px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.location_library" type="text" placeholder="Perpus..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.location_name" type="text" placeholder="Ruang..." class="w-full min-w-[100px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              </template>
              <template v-else>
                <th class="px-3 py-1.5"></th>
                <th class="px-3 py-1.5"></th>
                <th class="px-3 py-1.5"><input v-model="filters.no_pengunjung" type="text" placeholder="No. pengunjung..." class="w-full min-w-[95px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.visitor_name" type="text" placeholder="Nama..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.title" type="text" placeholder="Judul..." class="w-full min-w-[130px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.media_name" type="text" placeholder="Bentuk..." class="w-full min-w-[85px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.location_library" type="text" placeholder="Perpus..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.location_name" type="text" placeholder="Ruang..." class="w-full min-w-[100px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              </template>
              <th class="px-3 py-1.5"></th>
            </tr>
          </thead>

          <TransitionGroup name="row-fade" tag="tbody" class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="readQuery.isLoading.value" key="loading">
              <td colspan="10" class="px-4 py-8 text-center text-xs text-slate-500">Memuat data baca di tempat...</td>
            </tr>
            <tr v-else-if="readItems.length === 0" key="empty">
              <td colspan="10" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada data baca di tempat yang sesuai.</td>
            </tr>
            <tr
              v-for="(r, idx) in readItems"
              v-else
              :key="r.id"
              class="transition-colors duration-700"
              :class="
                highlightedId === r.id
                  ? 'bg-emerald-50/90 dark:bg-emerald-950/40'
                  : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40'
              "
            >
              <td class="px-3 py-2.5 text-xs text-slate-400">{{ (readMeta.page - 1) * readMeta.perPage + idx + 1 }}</td>

              <template v-if="activeTab === 'returned'">
                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ r.returned_at ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.barcode ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ r.title ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.member_no ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.member_name ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.no_pengunjung ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.visitor_name ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ r.read_at ?? '-' }}</td>
              </template>
              <template v-else-if="activeTab === 'anggota'">
                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ r.read_at ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.barcode ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.member_no ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ r.member_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.title ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.media_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.location_library ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.location ?? '-' }}</td>
              </template>
              <template v-else>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ r.read_at ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.barcode ?? '-' }}</td>
                <td class="px-3 py-2.5 font-mono text-xs">{{ r.no_pengunjung ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ r.visitor_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.title ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.media_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.location_library ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ r.location ?? '-' }}</td>
              </template>

              <td class="px-3 py-2.5 text-center">
                <button
                  type="button"
                  title="Hapus"
                  class="inline-flex h-7 w-7 items-center justify-center rounded bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                  @click="confirmDelete(r.id)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </td>
            </tr>
          </TransitionGroup>
        </table>
      </div>

      <PaginationBar
        :page="readMeta.page"
        :per-page="readMeta.perPage"
        :total="readMeta.total"
        :total-pages="readMeta.totalPages"
        @update:page="page = $event"
      />
    </section>
  </div>
</template>

<style scoped>
.panel-slide-enter-active,
.panel-slide-leave-active {
  transition: opacity 0.2s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.panel-slide-enter-from,
.panel-slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.row-fade-enter-active {
  transition: opacity 0.25s ease, transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.row-fade-leave-active {
  transition: opacity 0.15s ease;
}
.row-fade-enter-from {
  opacity: 0;
  transform: translateY(-4px);
}
.row-fade-leave-to {
  opacity: 0;
}
</style>
