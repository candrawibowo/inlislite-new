<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { RefreshCw, CheckCircle, ClipboardCheck, Eye, Lock, Plus, Printer, Trash2, X } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const props = withDefaults(
  defineProps<{
    section?: 'extend' | 'bookings' | 'opname' | 'all'
  }>(),
  {
    section: 'all',
  },
)

const emit = defineEmits<{
  notify: [payload: { type: 'success' | 'error'; message: string }]
}>()

const queryClient = useQueryClient()

// --- ENTRI PERPANJANGAN ---
const renewDate = ref(new Date().toISOString().slice(0, 10))
const renewBarcode = ref('')
const renewDays = ref(7)
const renewResult = ref<{ barcode: string; title: string; new_due_date: string } | null>(null)

const renewMutation = useMutation({
  mutationFn: () => circulationService.renewLoan(renewBarcode.value.trim(), renewDays.value),
  onSuccess: (res) => {
    renewBarcode.value = ''
    renewResult.value = res.data
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['circulation-list'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Perpanjangan gagal.' })
  },
})

// --- BOOKINGS / DAFTAR KOLEKSI DIPESAN ---
const bookingsQuery = useQuery({
  queryKey: ['circulation-bookings'],
  enabled: computed(() => props.section === 'bookings' || props.section === 'all'),
  queryFn: () => circulationService.listBookings(),
})

const fulfillBookingMutation = useMutation({
  mutationFn: (id: number) => circulationService.fulfillBooking(id),
  onSuccess: (res) => {
    emit('notify', { type: 'success', message: `Pesanan berhasil diproses menjadi peminjaman (${res.data.loan_id}).` })
    queryClient.invalidateQueries({ queryKey: ['circulation-bookings'] })
    queryClient.invalidateQueries({ queryKey: ['circulation-list'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal memproses pesanan koleksi.' })
  },
})

const confirmDeleteBooking = ref<{ id: number; title: string; member_name: string } | null>(null)

const deleteBookingMutation = useMutation({
  mutationFn: (id: number) => circulationService.deleteBooking(id),
  onSuccess: (res) => {
    confirmDeleteBooking.value = null
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['circulation-bookings'] })
  },
  onError: (err) => {
    confirmDeleteBooking.value = null
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menghapus pesanan koleksi.' })
  },
})

function bookingStatusLabel(status: string): string {
  switch (status) {
    case 'PENDING':
      return 'Menunggu'
    case 'FULFILLED':
      return 'Dipinjamkan'
    case 'CANCELLED':
      return 'Dibatalkan'
    case 'EXPIRED':
      return 'Kedaluwarsa'
    default:
      return status || '-'
  }
}

function bookingStatusVariant(status: string): 'warning' | 'success' | 'danger' | 'neutral' {
  if (status === 'PENDING') return 'warning'
  if (status === 'FULFILLED') return 'success'
  if (status === 'CANCELLED' || status === 'EXPIRED') return 'danger'
  return 'neutral'
}

function escapeHtml(value: unknown): string {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

function openReceiptWindow(title: string, subtitle: string, rows: Array<{ label: string; value: string }>, footerNote: string): void {
  const win = window.open('', '_blank', 'width=920,height=720')
  if (!win) {
    emit('notify', { type: 'error', message: 'Pop-up diblokir browser. Izinkan pop-up untuk mencetak slip.' })
    return
  }
  const rowsHtml = rows
    .map(
      (r) => `<div class="row"><span class="lbl">${escapeHtml(r.label)}</span><span class="val">${escapeHtml(r.value)}</span></div>`,
    )
    .join('')
  const nowStr = new Date().toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
  win.document.open()
  win.document.write(`<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>${escapeHtml(title)}</title>
  <style>
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    @page { size: auto; margin: 12mm; }
    body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; margin: 0; padding: 24px; color: #0f172a; background: #f1f5f9; }
    .toolbar { max-width: 460px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 8px; }
    .btn { border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 12px; font-weight: 600; padding: 8px 14px; border-radius: 8px; cursor: pointer; }
    .btn-primary { background: #008037; border-color: #008037; color: #fff; }
    .slip { max-width: 460px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 24px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06); }
    .head { text-align: center; border-bottom: 2px solid #005223; padding-bottom: 12px; margin-bottom: 16px; }
    .org { font-size: 14px; font-weight: 800; color: #005223; text-transform: uppercase; letter-spacing: 0.6px; }
    .sub-org { font-size: 11px; color: #475569; margin-top: 2px; }
    .title { font-size: 12px; font-weight: 700; margin-top: 10px; padding: 4px 12px; background: #eff6ff; color: #005223; border-radius: 999px; display: inline-block; }
    .row { display: flex; justify-content: space-between; gap: 16px; font-size: 12px; padding: 7px 0; border-bottom: 1px dashed #e2e8f0; }
    .lbl { color: #64748b; flex-shrink: 0; }
    .val { font-weight: 600; text-align: right; color: #0f172a; word-break: break-word; }
    .foot { margin-top: 16px; padding-top: 12px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 10.5px; color: #64748b; line-height: 1.5; }
    .ts { font-family: ui-monospace, monospace; font-size: 9.5px; color: #94a3b8; margin-top: 6px; }
    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none !important; }
      .slip { max-width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: none; padding: 20px; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" class="btn" onclick="window.close()">Tutup</button>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>
  <div class="slip">
    <div class="head">
      <div class="org">Iopri Library</div>
      <div class="sub-org">Perpustakaan Pusat Penelitian Kelapa Sawit</div>
      <div class="title">${escapeHtml(subtitle)}</div>
    </div>
    ${rowsHtml}
    <div class="foot">
      <div>${escapeHtml(footerNote)}</div>
      <div class="ts">Dicetak: ${escapeHtml(nowStr)}</div>
    </div>
  </div>
</body>
</html>`)
  win.document.close()
  win.focus()
}

function printBookingSlip(b: Record<string, unknown>): void {
  openReceiptWindow(
    'Slip Pemesanan Koleksi',
    'Slip Pemesanan Koleksi',
    [
      { label: 'Tgl. Pesan', value: String(b.booked_at ?? '-') },
      { label: 'Batas Ambil', value: String(b.expires_at ?? '-') },
      { label: 'No. Anggota', value: String(b.member_no ?? '-') },
      { label: 'Nama Anggota', value: String(b.member_name ?? '-') },
      { label: 'Barcode', value: String(b.barcode ?? '-') },
      { label: 'Judul', value: String(b.title ?? '-') },
      { label: 'Lokasi Ruang', value: String(b.location_name ?? '-') },
      { label: 'Status', value: bookingStatusLabel(String(b.status ?? '')) },
    ],
    'Harap tunjukkan slip ini kepada petugas layanan sirkulasi saat pengambilan koleksi.',
  )
}

function printRenewalSlip(): void {
  if (!renewResult.value) return
  openReceiptWindow(
    'Slip Perpanjangan Pinjaman',
    'Slip Perpanjangan Pinjaman',
    [
      { label: 'Tgl. Transaksi', value: renewDate.value },
      { label: 'Barcode', value: renewResult.value.barcode },
      { label: 'Judul Koleksi', value: renewResult.value.title },
      { label: 'Durasi Tambah', value: `${renewDays.value} hari` },
      { label: 'Jatuh Tempo Baru', value: renewResult.value.new_due_date },
    ],
    'Harap mengembalikan koleksi tepat waktu sesuai tanggal jatuh tempo baru.',
  )
}

// --- STOCK OPNAME ---
const opnameQuery = useQuery({
  queryKey: ['stock-opname-sessions'],
  enabled: computed(() => props.section === 'opname' || props.section === 'all'),
  queryFn: () => circulationService.listStockOpnames(),
})

const bookingItems = computed(() => bookingsQuery.data.value?.data ?? [])
const opnameItems = computed(() => opnameQuery.data.value?.data ?? [])
const bookingPager = useClientPagination(bookingItems, 10)
const opnamePager = useClientPagination(opnameItems, 10)

const createOpnameDialog = ref<HTMLDialogElement | null>(null)
const opnameForm = ref({
  projectName: '',
  tahun: String(new Date().getFullYear()),
  koordinator: '',
  tglMulai: new Date().toISOString().slice(0, 10),
  keterangan: '',
})

const createOpnameMutation = useMutation({
  mutationFn: () =>
    circulationService.createStockOpname(
      `${opnameForm.value.projectName.trim()} (${opnameForm.value.tahun}${opnameForm.value.koordinator ? ` - ${opnameForm.value.koordinator}` : ''})`
    ),
  onSuccess: () => {
    createOpnameDialog.value?.close()
    opnameForm.value = { projectName: '', tahun: String(new Date().getFullYear()), koordinator: '', tglMulai: new Date().toISOString().slice(0, 10), keterangan: '' }
    emit('notify', { type: 'success', message: 'Proyek Stock Opname berhasil dibuat.' })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-sessions'] })
  },
})

const selectedOpnameId = ref<number | null>(null)
const opnameDetailQuery = useQuery({
  queryKey: computed(() => ['stock-opname-detail', selectedOpnameId.value]),
  enabled: computed(() => selectedOpnameId.value !== null),
  queryFn: () => circulationService.getStockOpnameDetail(selectedOpnameId.value!),
})

const scanBarcode = ref('')
const scanMutation = useMutation({
  mutationFn: (sessionId: number) => circulationService.scanStockOpname(sessionId, scanBarcode.value.trim()),
  onSuccess: (res) => {
    scanBarcode.value = ''
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-sessions'] })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-detail'] })
  },
  onError: (err) => {
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Scan stock opname gagal.' })
  },
})

const closeOpnameMutation = useMutation({
  mutationFn: (sessionId: number) => circulationService.closeStockOpname(sessionId),
  onSuccess: (res) => {
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-sessions'] })
  },
})

const deleteOpnameMutation = useMutation({
  mutationFn: (sessionId: number) => circulationService.deleteStockOpname(sessionId),
  onSuccess: (res) => {
    if (selectedOpnameId.value === res.data.id) selectedOpnameId.value = null
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-sessions'] })
  },
})
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-12">
    <!-- ENTRI PERPANJANGAN -->
    <section
      v-if="section === 'extend' || section === 'all'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      :class="section === 'extend' ? 'lg:col-span-12' : 'lg:col-span-5'"
    >
      <h2 class="flex items-center gap-2 text-base font-semibold">
        <RefreshCw class="h-4 w-4 text-[#008037]" />
        Entri Perpanjangan
      </h2>
      <form class="grid gap-3 sm:grid-cols-12" @submit.prevent="renewMutation.mutate()">
        <div class="sm:col-span-3">
          <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Tgl. Transaksi <span class="text-rose-500">*</span></label>
          <input
            v-model="renewDate"
            type="date"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950"
          />
        </div>
        <div class="sm:col-span-5">
          <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Nomor Barcode <span class="text-rose-500">*</span></label>
          <input
            v-model="renewBarcode"
            required
            placeholder="Enter No.Barcode (cth: B0004)"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono dark:border-slate-700 dark:bg-slate-950"
          />
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Durasi (Hari)</label>
          <input
            v-model.number="renewDays"
            type="number"
            min="1"
            max="30"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950"
          />
        </div>
        <div class="flex items-end sm:col-span-2">
          <button type="submit" class="w-full rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]">
            Simpan
          </button>
        </div>
      </form>

      <div
        v-if="renewResult"
        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200"
      >
        <span>
          Berhasil diperpanjang: <strong>{{ renewResult.title }}</strong> ({{ renewResult.barcode }}) — Jatuh tempo baru: <strong class="font-mono">{{ renewResult.new_due_date }}</strong>
        </span>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 font-semibold text-white hover:bg-emerald-700"
          @click="printRenewalSlip"
        >
          <Printer class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Cetak Slip Perpanjangan</span>
        </button>
      </div>
    </section>

    <!-- DAFTAR KOLEKSI YANG DIPESAN -->
    <section
      v-if="section === 'bookings' || section === 'all'"
      class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      :class="section === 'bookings' ? 'lg:col-span-12' : 'lg:col-span-7'"
    >
      <h2 class="text-base font-semibold">Daftar Koleksi Yang Dipesan</h2>
      <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-3 py-2.5">Tgl. Pesan</th>
              <th class="px-3 py-2.5">No. Anggota &amp; Nama</th>
              <th class="px-3 py-2.5">Nomor Barcode</th>
              <th class="px-3 py-2.5">Judul &amp; Penerbit</th>
              <th class="px-3 py-2.5">Lokasi Ruang</th>
              <th class="px-3 py-2.5 text-center">Status</th>
              <th class="px-3 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="bookingPager.paginatedItems.value.length === 0">
              <td colspan="7" class="px-3 py-8 text-center text-slate-500">Belum ada koleksi yang dipesan.</td>
            </tr>
            <tr v-for="b in bookingPager.paginatedItems.value" :key="b.id">
              <td class="whitespace-nowrap px-3 py-2.5 font-mono">{{ b.booked_at ?? '-' }}</td>
              <td class="px-3 py-2.5">
                <p class="font-medium">{{ b.member_name ?? '-' }}</p>
                <p class="font-mono text-[11px] text-slate-500">{{ b.member_no ?? '-' }}</p>
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono">{{ b.barcode ?? '-' }}</td>
              <td class="px-3 py-2.5">
                <p class="font-medium">{{ b.title ?? '-' }}</p>
                <p class="text-[11px] text-slate-500">{{ b.publisher ?? '-' }}</p>
              </td>
              <td class="px-3 py-2.5">{{ b.location_name ?? '-' }}</td>
              <td class="px-3 py-2.5 text-center">
                <StatusBadge :variant="bookingStatusVariant(b.status)" :label="bookingStatusLabel(b.status)" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    title="Cetak slip pesanan"
                    aria-label="Cetak slip pesanan"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    @click="printBookingSlip(b)"
                  >
                    <Printer class="h-3.5 w-3.5" />
                    Cetak Slip
                  </button>
                  <button
                    v-if="b.status === 'PENDING'"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-xs font-medium text-white hover:bg-[#006B2E]"
                    @click="fulfillBookingMutation.mutate(b.id)"
                  >
                    <CheckCircle class="h-3.5 w-3.5" />
                    Pinjamkan
                  </button>
                  <button
                    type="button"
                    title="Hapus pesanan"
                    aria-label="Hapus pesanan"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                    @click="confirmDeleteBooking = { id: b.id, title: String(b.title ?? '-'), member_name: String(b.member_name ?? '-') }"
                  >
                    <Trash2 class="h-3.5 w-3.5" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="bookingPager.page.value"
        :per-page="bookingPager.perPage.value"
        :total="bookingPager.total.value"
        :total-pages="bookingPager.totalPages.value"
        show-per-page
        @update:page="bookingPager.page.value = $event"
        @update:per-page="bookingPager.perPage.value = $event"
      />
    </section>

    <!-- STOCK OPNAME -->
    <section
      v-if="section === 'opname' || section === 'all'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-12"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-base font-semibold">
          <ClipboardCheck class="h-4 w-4 text-indigo-600" />
          Stock Opname
        </h2>
        <div class="flex items-center gap-2">
          <button
            v-if="selectedOpnameId !== null"
            type="button"
            class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600"
            @click="selectedOpnameId = null"
          >
            Selesai (Kembali ke Daftar)
          </button>
          <button
            v-else
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
            @click="createOpnameDialog?.showModal()"
          >
            <Plus class="h-3.5 w-3.5" aria-hidden="true" />
            <span>Tambah</span>
          </button>
        </div>
      </div>

      <!-- Mode Index Stock Opname -->
      <template v-if="selectedOpnameId === null">
        <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
              <tr>
                <th class="px-4 py-2.5">Project Name</th>
                <th class="px-4 py-2.5">Tgl. Mulai</th>
                <th class="px-4 py-2.5">Terpindai / Total</th>
                <th class="px-4 py-2.5">Status</th>
                <th class="px-4 py-2.5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="s in opnamePager.paginatedItems.value" :key="s.id">
                <td class="px-4 py-2.5">
                  <p class="font-semibold">{{ s.name }}</p>
                  <p class="font-mono text-[11px] text-slate-500">{{ s.session_code }}</p>
                </td>
                <td class="px-4 py-2.5 font-mono">{{ s.started_at ?? '-' }}</td>
                <td class="px-4 py-2.5 tabular-nums">
                  <span class="font-semibold text-emerald-600">{{ s.scanned_count }}</span> / {{ s.total_collections }}
                  <span class="ml-1 text-amber-600">({{ s.missing_count }} belum)</span>
                </td>
                <td class="px-4 py-2.5"><StatusBadge :variant="s.status === 'OPEN' ? 'primary' : 'neutral'" :label="s.status" /></td>
                <td class="px-4 py-2.5 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-xs font-medium text-white hover:bg-[#006B2E]"
                      @click="selectedOpnameId = s.id"
                    >
                      <Eye class="h-3.5 w-3.5" />
                      Detail
                    </button>
                    <button
                      v-if="s.status === 'OPEN'"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs dark:border-slate-700"
                      @click="closeOpnameMutation.mutate(s.id)"
                    >
                      <Lock class="h-3 w-3" />
                      Tutup
                    </button>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-xs text-rose-700 hover:bg-rose-100"
                      @click="deleteOpnameMutation.mutate(s.id)"
                    >
                      <Trash2 class="h-3.5 w-3.5" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :page="opnamePager.page.value"
          :per-page="opnamePager.perPage.value"
          :total="opnamePager.total.value"
          :total-pages="opnamePager.totalPages.value"
          show-per-page
          @update:page="opnamePager.page.value = $event"
          @update:per-page="opnamePager.perPage.value = $event"
        />
      </template>

      <!-- Mode Detail Stock Opname (Scan Barcode + Hasil + Belum Diperiksa) -->
      <template v-else-if="opnameDetailQuery.data.value">
        <form class="flex max-w-lg gap-2" @submit.prevent="scanMutation.mutate(selectedOpnameId)">
          <input
            v-model="scanBarcode"
            required
            placeholder="Enter No.Barcode (cth: B0001)"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono dark:border-slate-700 dark:bg-slate-950"
          />
          <button type="submit" class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]">
            Ok
          </button>
        </form>

        <div class="space-y-4">
          <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <div class="bg-slate-50 px-4 py-2 text-xs font-bold uppercase text-slate-600 dark:bg-slate-800/70">
              Daftar Koleksi Hasil Stock Opname ({{ opnameDetailQuery.data.value.data.scanned_items.length }})
            </div>
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50/70 uppercase text-slate-500">
                <tr>
                  <th class="px-3 py-2">Tgl Cek</th>
                  <th class="px-3 py-2">Nomor Barcode</th>
                  <th class="px-3 py-2">Judul</th>
                  <th class="px-3 py-2">Lokasi</th>
                  <th class="px-3 py-2">Status</th>
                  <th class="px-3 py-2">Kondisi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-for="item in opnameDetailQuery.data.value.data.scanned_items" :key="item.id">
                  <td class="px-3 py-2 font-mono">{{ item.checked_at ?? '-' }}</td>
                  <td class="px-3 py-2 font-mono font-semibold">{{ item.barcode ?? '-' }}</td>
                  <td class="px-3 py-2">{{ item.title ?? '-' }}</td>
                  <td class="px-3 py-2">{{ item.location ?? '-' }}</td>
                  <td class="px-3 py-2">{{ item.status ?? '-' }}</td>
                  <td class="px-3 py-2"><StatusBadge variant="success" :label="item.condition" /></td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <div class="bg-slate-50 px-4 py-2 text-xs font-bold uppercase text-slate-600 dark:bg-slate-800/70">
              Daftar Koleksi Belum Diperiksa ({{ opnameDetailQuery.data.value.data.unscanned_items.length }})
            </div>
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50/70 uppercase text-slate-500">
                <tr>
                  <th class="px-3 py-2">Nomor Barcode</th>
                  <th class="px-3 py-2">Nomor Induk</th>
                  <th class="px-3 py-2">Judul</th>
                  <th class="px-3 py-2">Lokasi</th>
                  <th class="px-3 py-2">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-for="u in opnameDetailQuery.data.value.data.unscanned_items.slice(0, 10)" :key="u.id">
                  <td class="px-3 py-2 font-mono">{{ u.barcode ?? '-' }}</td>
                  <td class="px-3 py-2 font-mono">{{ u.no_induk ?? '-' }}</td>
                  <td class="px-3 py-2">{{ u.title ?? '-' }}</td>
                  <td class="px-3 py-2">{{ u.location ?? '-' }}</td>
                  <td class="px-3 py-2">{{ u.status ?? '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </section>

    <!-- Modal Create Stock Opname -->
    <dialog
      ref="createOpnameDialog"
      class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
        <h3 class="text-sm font-semibold">Tambah Proyek Stock Opname</h3>
        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="createOpnameDialog?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <form class="space-y-3 p-5 text-xs" @submit.prevent="createOpnameMutation.mutate()">
        <div>
          <label class="mb-1 block font-semibold">Project Name <span class="text-rose-500">*</span></label>
          <input v-model="opnameForm.projectName" required placeholder="Stock Opname Tahunan..." class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mb-1 block font-semibold">Tahun <span class="text-rose-500">*</span></label>
            <input v-model="opnameForm.tahun" required type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block font-semibold">Tgl. Mulai</label>
            <input v-model="opnameForm.tglMulai" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div>
          <label class="mb-1 block font-semibold">Koordinator <span class="text-rose-500">*</span></label>
          <input v-model="opnameForm.koordinator" required placeholder="Nama koordinator..." class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div>
          <label class="mb-1 block font-semibold">Keterangan</label>
          <input v-model="opnameForm.keterangan" placeholder="Opsional..." class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
          <button type="button" class="rounded-lg border border-slate-300 px-3.5 py-1.5" @click="createOpnameDialog?.close()">Back</button>
          <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-1.5 font-semibold text-white hover:bg-emerald-700">Simpan</button>
        </div>
      </form>
    </dialog>

    <!-- Modal Konfirmasi Hapus Pesanan Koleksi -->
    <div
      v-if="confirmDeleteBooking"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmDeleteBooking = null"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Hapus Pesanan Koleksi?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Pesanan <strong>{{ confirmDeleteBooking.title }}</strong> oleh <strong>{{ confirmDeleteBooking.member_name }}</strong> akan dihapus dari daftar.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200"
            @click="confirmDeleteBooking = null"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="deleteBookingMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
            @click="deleteBookingMutation.mutate(confirmDeleteBooking.id)"
          >
            {{ deleteBookingMutation.isPending.value ? 'Menghapus...' : 'Ya, Hapus' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
