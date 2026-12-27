<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { ChevronDown, ClipboardCheck, Download, FileSpreadsheet, RotateCcw, Trash2 } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import { useToast } from '@/composables/useToast'
import PaginationBar from '@/components/PaginationBar.vue'

type GuestTab = 'anggota' | 'nonanggota' | 'rombongan'

const route = useRoute()
const queryClient = useQueryClient()
const toast = useToast()

const activeTab = computed<GuestTab>(() => {
  const t = String(route.query.tab ?? 'anggota')
  if (t === 'nonanggota' || t === 'rombongan') return t
  return 'anggota'
})

const tabTitle = computed(() => {
  if (activeTab.value === 'nonanggota') return 'Buku Tamu — Non Anggota'
  if (activeTab.value === 'rombongan') return 'Buku Tamu — Rombongan'
  return 'Buku Tamu — Anggota'
})

const page = ref(1)
const perPage = ref(10)
const showExportMenu = ref(false)
const showQuickForm = ref(false)
const formError = ref('')
const highlightedId = ref<number | null>(null)
let highlightTimer: number | undefined

const filters = ref({
  waktu: '',
  member_no: '',
  no_pengunjung: '',
  nama: '',
  jenis_anggota: '',
  jenis_kelamin: '',
  alamat: '',
  asal_instansi: '',
  jumlah_personel: '',
  lokasi_ruang: '',
  lokasi_perpus: '',
  tujuan: '',
})

const form = ref({
  member_no: '',
  visitor_name: '',
  jenis_kelamin: 'Laki-laki',
  alamat: '',
  nama_ketua: '',
  asal_instansi: '',
  count_personel: 1,
  purpose: 'Membaca / Riset',
  location: 'Ruang Layanan Utama',
  location_library: 'Perpustakaan Pusat Penelitian Kelapa Sawit',
})

watch(activeTab, () => {
  page.value = 1
  showExportMenu.value = false
  resetFilters()
})

function resetFilters() {
  filters.value = {
    waktu: '',
    member_no: '',
    no_pengunjung: '',
    nama: '',
    jenis_anggota: '',
    jenis_kelamin: '',
    alamat: '',
    asal_instansi: '',
    jumlah_personel: '',
    lokasi_ruang: '',
    lokasi_perpus: '',
    tujuan: '',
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
  waktu: filters.value.waktu || undefined,
  member_no: filters.value.member_no.trim() || undefined,
  no_pengunjung: filters.value.no_pengunjung.trim() || undefined,
  nama: filters.value.nama.trim() || undefined,
  jenis_anggota: filters.value.jenis_anggota.trim() || undefined,
  jenis_kelamin: filters.value.jenis_kelamin.trim() || undefined,
  alamat: filters.value.alamat.trim() || undefined,
  asal_instansi: filters.value.asal_instansi.trim() || undefined,
  jumlah_personel: filters.value.jumlah_personel.trim() || undefined,
  lokasi_ruang: filters.value.lokasi_ruang.trim() || undefined,
  lokasi_perpus: filters.value.lokasi_perpus.trim() || undefined,
  tujuan: filters.value.tujuan.trim() || undefined,
}))

const guestsQuery = useQuery({
  queryKey: computed(() => ['guests', queryParams.value]),
  queryFn: () => task2Service.listGuests(queryParams.value),
  placeholderData: keepPreviousData,
})

const guestItems = computed(() => guestsQuery.data.value?.data ?? [])
const guestMeta = computed(() => {
  const m = guestsQuery.data.value?.meta
  return {
    page: m?.page ?? page.value,
    perPage: m?.per_page ?? perPage.value,
    total: m?.total ?? guestItems.value.length,
    totalPages: m?.total_pages ?? 1,
  }
})

const createMutation = useMutation({
  mutationFn: () =>
    task2Service.createGuest(
      activeTab.value === 'rombongan'
        ? {
            type: 'rombongan',
            nama_ketua: form.value.nama_ketua,
            asal_instansi: form.value.asal_instansi,
            count_personel: form.value.count_personel,
            purpose: form.value.purpose,
            location: form.value.location,
            location_library: form.value.location_library,
          }
        : {
            type: activeTab.value,
            member_no: activeTab.value === 'anggota' ? form.value.member_no : undefined,
            visitor_name: activeTab.value === 'nonanggota' ? form.value.visitor_name : undefined,
            jenis_kelamin: activeTab.value === 'nonanggota' ? form.value.jenis_kelamin : undefined,
            alamat: activeTab.value === 'nonanggota' ? form.value.alamat : undefined,
            purpose: form.value.purpose,
            location: form.value.location,
            location_library: form.value.location_library,
          }
    ),
  onSuccess: (res) => {
    formError.value = ''
    toast.success('Kunjungan berhasil dicatat.')
    highlightedId.value = res.data?.id ?? null
    if (highlightTimer) window.clearTimeout(highlightTimer)
    highlightTimer = window.setTimeout(() => {
      highlightedId.value = null
    }, 2200)
    showQuickForm.value = false
    page.value = 1
    form.value.member_no = ''
    form.value.visitor_name = ''
    form.value.alamat = ''
    form.value.nama_ketua = ''
    form.value.asal_instansi = ''
    form.value.count_personel = 1
    queryClient.invalidateQueries({ queryKey: ['guests'] })
  },
  onError: (err: Error) => {
    const msg = err.message || 'Gagal mencatat kunjungan.'
    formError.value = msg
    toast.error(msg)
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => task2Service.deleteGuest(id, activeTab.value),
  onSuccess: () => {
    toast.success('Data kunjungan berhasil dihapus.')
    queryClient.invalidateQueries({ queryKey: ['guests'] })
  },
  onError: (err: Error) => toast.error(err.message || 'Gagal menghapus data kunjungan.'),
})

function confirmDelete(id: number) {
  if (window.confirm('Apakah Anda yakin ingin menghapus data kunjungan ini?')) {
    deleteMutation.mutate(id)
  }
}

async function exportData(format: 'csv' | 'excel') {
  showExportMenu.value = false
  const res = await task2Service.listGuests({ ...queryParams.value, all: true, page: 1 })
  const rows = res.data ?? []
  if (rows.length === 0) return

  let headers: string[] = []
  let mapped: string[][] = []

  if (activeTab.value === 'anggota') {
    headers = ['No', 'Waktu Kunjungan', 'No Anggota', 'Nama Lengkap', 'Jenis Anggota', 'Lokasi Ruang', 'Lokasi Perpustakaan', 'Tujuan Kunjungan']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.visited_at ?? '-',
      r.member_no ?? '-',
      r.visitor_name ?? '-',
      r.jenis_anggota ?? '-',
      r.location ?? '-',
      r.location_library ?? '-',
      r.purpose ?? '-',
    ])
  } else if (activeTab.value === 'nonanggota') {
    headers = ['No', 'Waktu Kunjungan', 'Nomor Pengunjung', 'Nama', 'Jenis Kelamin', 'Alamat', 'Lokasi Ruang', 'Lokasi Perpustakaan', 'Tujuan Kunjungan']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.visited_at ?? '-',
      r.no_pengunjung ?? '-',
      r.visitor_name ?? '-',
      r.jenis_kelamin ?? '-',
      r.alamat ?? '-',
      r.location ?? '-',
      r.location_library ?? '-',
      r.purpose ?? '-',
    ])
  } else {
    headers = ['No', 'Waktu Kunjungan', 'No. Rombongan', 'Ketua Rombongan', 'Asal Instansi', 'Jumlah Personil', 'Lokasi Ruang', 'Lokasi Perpustakaan', 'Tujuan Kunjungan']
    mapped = rows.map((r, i) => [
      String(i + 1),
      r.visited_at ?? '-',
      r.no_pengunjung ?? '-',
      r.nama_ketua ?? '-',
      r.asal_instansi ?? '-',
      String(r.jumlah_personel ?? 0),
      r.location ?? '-',
      r.location_library ?? '-',
      r.purpose ?? '-',
    ])
  }

  if (format === 'csv') {
    const lines = [
      headers.map((h) => `"${h}"`).join(','),
      ...mapped.map((r) => r.map((v) => `"${v.replace(/"/g, '""')}"`).join(',')),
    ]
    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
    triggerDownload(blob, `buku-tamu-${activeTab.value}.csv`)
    return
  }

  const ths = headers.map((h) => `<th>${h}</th>`).join('')
  const trs = mapped.map((r) => `<tr>${r.map((v) => `<td>${v}</td>`).join('')}</tr>`).join('')
  const html = `<html><head><meta charset="UTF-8" /></head><body><h3>${tabTitle.value}</h3><table border="1"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></body></html>`
  const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8;' })
  triggerDownload(blob, `buku-tamu-${activeTab.value}.xls`)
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
          <ClipboardCheck class="h-5 w-5 text-[#008037]" />
          {{ tabTitle }}
        </h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          Daftar checkpoint kunjungan perpustakaan dengan filter per kolom, export, reset, dan hapus data.
        </p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-[#008037] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]"
        @click="showQuickForm = !showQuickForm"
      >
        {{ showQuickForm ? 'Tutup Form Catat' : '+ Catat Kunjungan' }}
      </button>
    </div>

    <!-- Form Quick Check-in (opsional, sesuai tab aktif) -->
    <Transition name="panel-slide">
      <section
        v-if="showQuickForm"
        class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      >
      <h2 class="mb-3 text-sm font-semibold">Catat Kunjungan ({{ activeTab === 'anggota' ? 'Anggota' : activeTab === 'nonanggota' ? 'Non Anggota' : 'Rombongan' }})</h2>
      <div
        v-if="formError"
        role="alert"
        class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
      >
        {{ formError }}
      </div>
      <form class="grid grid-cols-1 gap-3 md:grid-cols-4" @submit.prevent="formError = ''; createMutation.mutate()">
        <template v-if="activeTab === 'anggota'">
          <input
            v-model="form.member_no"
            type="text"
            required
            placeholder="Nomor Anggota *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @input="formError = ''"
          />
        </template>

        <template v-else-if="activeTab === 'nonanggota'">
          <input
            v-model="form.visitor_name"
            type="text"
            required
            placeholder="Nama Pengunjung *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
          <select
            v-model="form.jenis_kelamin"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          >
            <option value="Laki-laki">Laki-laki</option>
            <option value="Perempuan">Perempuan</option>
          </select>
          <input
            v-model="form.alamat"
            type="text"
            placeholder="Alamat"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
        </template>

        <template v-else>
          <input
            v-model="form.nama_ketua"
            type="text"
            required
            placeholder="Ketua Rombongan *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
          <input
            v-model="form.asal_instansi"
            type="text"
            required
            placeholder="Asal Instansi *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
          <input
            v-model.number="form.count_personel"
            type="number"
            min="1"
            required
            placeholder="Jumlah Personil *"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
        </template>

        <input
          v-model="form.purpose"
          type="text"
          placeholder="Tujuan Kunjungan"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
        />
        <input
          v-model="form.location"
          type="text"
          placeholder="Lokasi Ruang"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
        />
          <div class="flex items-center">
            <button
              type="submit"
              :disabled="createMutation.isPending.value"
              class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
            >
              {{ createMutation.isPending.value ? 'Menyimpan...' : 'Simpan Kunjungan' }}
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
              <th class="px-3 py-2.5 font-semibold">Waktu Kunjungan</th>

              <template v-if="activeTab === 'anggota'">
                <th class="px-3 py-2.5 font-semibold">No Anggota</th>
                <th class="px-3 py-2.5 font-semibold">Nama Lengkap</th>
                <th class="px-3 py-2.5 font-semibold">Jenis Anggota</th>
              </template>
              <template v-else-if="activeTab === 'nonanggota'">
                <th class="px-3 py-2.5 font-semibold">Nomor Pengunjung</th>
                <th class="px-3 py-2.5 font-semibold">Nama</th>
                <th class="px-3 py-2.5 font-semibold">Jenis Kelamin</th>
                <th class="px-3 py-2.5 font-semibold">Alamat</th>
              </template>
              <template v-else>
                <th class="px-3 py-2.5 font-semibold">No. Rombongan</th>
                <th class="px-3 py-2.5 font-semibold">Ketua Rombongan</th>
                <th class="px-3 py-2.5 font-semibold">Asal Instansi</th>
                <th class="px-3 py-2.5 font-semibold text-right">Jumlah Personil</th>
              </template>

              <th class="px-3 py-2.5 font-semibold">Lokasi Ruang</th>
              <th class="px-3 py-2.5 font-semibold">Lokasi Perpustakaan</th>
              <th class="px-3 py-2.5 font-semibold">Tujuan Kunjungan</th>
              <th class="w-20 px-3 py-2.5 text-center font-semibold">Aksi</th>
            </tr>

            <!-- Inline Filter Row -->
            <tr class="border-t border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
              <th class="px-3 py-1.5"></th>
              <th class="px-3 py-1.5">
                <input v-model="filters.waktu" type="date" class="w-full min-w-[125px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @change="onFilterChange" />
              </th>

              <template v-if="activeTab === 'anggota'">
                <th class="px-3 py-1.5"><input v-model="filters.member_no" type="text" placeholder="No. anggota..." class="w-full min-w-[95px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.nama" type="text" placeholder="Nama..." class="w-full min-w-[120px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.jenis_anggota" type="text" placeholder="Jenis..." class="w-full min-w-[95px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              </template>
              <template v-else-if="activeTab === 'nonanggota'">
                <th class="px-3 py-1.5"><input v-model="filters.no_pengunjung" type="text" placeholder="No. pengunjung..." class="w-full min-w-[100px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.nama" type="text" placeholder="Nama..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.jenis_kelamin" type="text" placeholder="Gender..." class="w-full min-w-[85px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.alamat" type="text" placeholder="Alamat..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              </template>
              <template v-else>
                <th class="px-3 py-1.5"><input v-model="filters.no_pengunjung" type="text" placeholder="No. rombongan..." class="w-full min-w-[100px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.nama" type="text" placeholder="Ketua..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.asal_instansi" type="text" placeholder="Instansi..." class="w-full min-w-[110px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
                <th class="px-3 py-1.5"><input v-model="filters.jumlah_personel" type="text" placeholder="Jml..." class="w-full min-w-[65px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              </template>

              <th class="px-3 py-1.5"><input v-model="filters.lokasi_ruang" type="text" placeholder="Lokasi ruang..." class="w-full min-w-[105px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              <th class="px-3 py-1.5"><input v-model="filters.lokasi_perpus" type="text" placeholder="Lokasi perpus..." class="w-full min-w-[115px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              <th class="px-3 py-1.5"><input v-model="filters.tujuan" type="text" placeholder="Tujuan..." class="w-full min-w-[100px] rounded border border-slate-300 px-2 py-1 text-[11px] font-normal dark:border-slate-700 dark:bg-slate-950" @input="onFilterChange" /></th>
              <th class="px-3 py-1.5"></th>
            </tr>
          </thead>

          <TransitionGroup name="row-fade" tag="tbody" class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="guestsQuery.isLoading.value" key="loading">
              <td :colspan="activeTab === 'anggota' ? 9 : 10" class="px-4 py-8 text-center text-xs text-slate-500">
                Memuat data kunjungan...
              </td>
            </tr>
            <tr v-else-if="guestItems.length === 0" key="empty">
              <td :colspan="activeTab === 'anggota' ? 9 : 10" class="px-4 py-8 text-center text-xs text-slate-500">
                Belum ada data kunjungan yang sesuai.
              </td>
            </tr>
            <tr
              v-for="(g, idx) in guestItems"
              v-else
              :key="g.id"
              class="transition-colors duration-700"
              :class="
                highlightedId === g.id
                  ? 'bg-emerald-50/90 dark:bg-emerald-950/40'
                  : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40'
              "
            >
              <td class="px-3 py-2.5 text-xs text-slate-400">{{ (guestMeta.page - 1) * guestMeta.perPage + idx + 1 }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ g.visited_at ?? '-' }}</td>

              <template v-if="activeTab === 'anggota'">
                <td class="px-3 py-2.5 font-mono text-xs">{{ g.member_no ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ g.visitor_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ g.jenis_anggota ?? '-' }}</td>
              </template>
              <template v-else-if="activeTab === 'nonanggota'">
                <td class="px-3 py-2.5 font-mono text-xs">{{ g.no_pengunjung ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ g.visitor_name ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ g.jenis_kelamin ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ g.alamat ?? '-' }}</td>
              </template>
              <template v-else>
                <td class="px-3 py-2.5 font-mono text-xs">{{ g.no_pengunjung ?? '-' }}</td>
                <td class="px-3 py-2.5 font-medium">{{ g.nama_ketua ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ g.asal_instansi ?? '-' }}</td>
                <td class="px-3 py-2.5 text-right tabular-nums text-xs">{{ g.jumlah_personel ?? 0 }}</td>
              </template>

              <td class="px-3 py-2.5 text-xs">{{ g.location ?? '-' }}</td>
              <td class="px-3 py-2.5 text-xs">{{ g.location_library ?? '-' }}</td>
              <td class="px-3 py-2.5 text-xs">{{ g.purpose ?? '-' }}</td>
              <td class="px-3 py-2.5 text-center">
                <button
                  type="button"
                  title="Hapus"
                  class="inline-flex h-7 w-7 items-center justify-center rounded bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                  @click="confirmDelete(g.id)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </td>
            </tr>
          </TransitionGroup>
        </table>
      </div>

      <PaginationBar
        :page="guestMeta.page"
        :per-page="guestMeta.perPage"
        :total="guestMeta.total"
        :total-pages="guestMeta.totalPages"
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
