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
    emit('notify', { type: 'success', message: `Booking dikonversi menjadi peminjaman ${res.data.loan_id}` })
    queryClient.invalidateQueries({ queryKey: ['circulation-bookings'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal memproses booking.' })
  },
})

const deleteBookingMutation = useMutation({
  mutationFn: (id: number) => circulationService.deleteBooking(id),
  onSuccess: (res) => {
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['circulation-bookings'] })
  },
})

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
const printPage = () => window.print()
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
        <RefreshCw class="h-4 w-4 text-[#2563EB]" />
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
          <button type="submit" class="w-full rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">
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
          @click="printPage"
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
              <th class="px-3 py-2.5">Status</th>
              <th class="px-3 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="bookingPager.paginatedItems.value.length === 0">
              <td colspan="7" class="px-3 py-6 text-center text-slate-500">Belum ada koleksi yang dipesan.</td>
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
              <td class="px-3 py-2.5">
                <StatusBadge :variant="b.status === 'PENDING' ? 'warning' : 'success'" :label="b.status" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    v-if="b.status === 'PENDING'"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700"
                    @click="fulfillBookingMutation.mutate(b.id)"
                  >
                    <CheckCircle class="h-3.5 w-3.5" />
                    Pinjamkan
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                    @click="deleteBookingMutation.mutate(b.id)"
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
                      class="inline-flex items-center gap-1 rounded-lg bg-[#2563EB] px-2.5 py-1 text-xs font-medium text-white hover:bg-[#1D4ED8]"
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
          <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">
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
  </div>
</template>
