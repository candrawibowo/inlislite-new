<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { RefreshCw, CheckCircle, ClipboardCheck, Lock } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const emit = defineEmits<{
  notify: [payload: { type: 'success' | 'error'; message: string }]
}>()

const queryClient = useQueryClient()

// --- RENEWAL ---
const renewBarcode = ref('')
const renewDays = ref(7)
const renewMutation = useMutation({
  mutationFn: () => circulationService.renewLoan(renewBarcode.value.trim(), renewDays.value),
  onSuccess: (res) => {
    renewBarcode.value = ''
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    emit('notify', { type: 'error', message: err instanceof ApiClientError ? err.message : 'Perpanjangan gagal.' })
  },
})

// --- BOOKINGS ---
const bookingsQuery = useQuery({
  queryKey: ['circulation-bookings'],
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

// --- STOCK OPNAME ---
const opnameQuery = useQuery({
  queryKey: ['stock-opname-sessions'],
  queryFn: () => circulationService.listStockOpnames(),
})
const bookingItems = computed(() => bookingsQuery.data.value?.data ?? [])
const opnameItems = computed(() => opnameQuery.data.value?.data ?? [])
const bookingPager = useClientPagination(bookingItems, 8)
const opnamePager = useClientPagination(opnameItems, 6)

const scanBarcode = ref('')
const scanMutation = useMutation({
  mutationFn: (sessionId: number) => circulationService.scanStockOpname(sessionId, scanBarcode.value.trim()),
  onSuccess: (res) => {
    scanBarcode.value = ''
    emit('notify', { type: 'success', message: res.message })
    queryClient.invalidateQueries({ queryKey: ['stock-opname-sessions'] })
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
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-12">
    <!-- Perpanjangan Cepat -->
    <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
      <h2 class="flex items-center gap-2 text-base font-semibold">
        <RefreshCw class="h-4 w-4 text-blue-600" />
        Perpanjangan Pinjaman
      </h2>
      <form class="space-y-3" @submit.prevent="renewMutation.mutate()">
        <input
          v-model="renewBarcode"
          required
          placeholder="Scan barcode koleksi dipinjam (cth: B0004)"
          class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
        />
        <div class="flex items-center gap-2">
          <input
            v-model.number="renewDays"
            type="number"
            min="1"
            max="30"
            class="w-24 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
          />
          <span class="text-xs text-slate-500">hari perpanjangan</span>
          <button type="submit" class="ml-auto rounded-lg bg-blue-600 px-4 py-2 text-xs font-medium text-white hover:bg-blue-700">
            Perpanjang
          </button>
        </div>
      </form>
    </section>

    <!-- Daftar Booking OPAC -->
    <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
      <h2 class="text-base font-semibold">Booking / Koleksi Dipesan (OPAC)</h2>
      <ul class="space-y-2">
        <li
          v-for="b in bookingPager.paginatedItems.value"
          :key="b.id"
          class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs dark:border-slate-800"
        >
          <div>
            <p class="font-medium">{{ b.title }} (<code>{{ b.barcode }}</code>)</p>
            <p class="text-slate-500">{{ b.member_name }} ({{ b.member_no }}) • Expired: {{ b.expires_at }}</p>
          </div>
          <div class="flex items-center gap-2">
            <StatusBadge :variant="b.status === 'PENDING' ? 'warning' : 'success'" :label="b.status" />
            <button
              v-if="b.status === 'PENDING'"
              type="button"
              class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700"
              @click="fulfillBookingMutation.mutate(b.id)"
            >
              <CheckCircle class="h-3.5 w-3.5" />
              Konversi Pinjam
            </button>
          </div>
        </li>
      </ul>
      <PaginationBar
        :page="bookingPager.page.value"
        :per-page="bookingPager.perPage"
        :total="bookingPager.total.value"
        :total-pages="bookingPager.totalPages.value"
        @update:page="bookingPager.page.value = $event"
      />
    </section>

    <!-- Stock Opname -->
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-12">
      <h2 class="flex items-center gap-2 text-base font-semibold">
        <ClipboardCheck class="h-4 w-4 text-indigo-600" />
        Stock Opname Koleksi
      </h2>

      <div class="grid gap-4 md:grid-cols-2">
        <div
          v-for="s in opnamePager.paginatedItems.value"
          :key="s.id"
          class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800"
        >
          <div class="flex items-center justify-between">
            <div>
              <p class="font-semibold">{{ s.name }}</p>
              <p class="font-mono text-xs text-slate-500">{{ s.session_code }}</p>
            </div>
            <StatusBadge :variant="s.status === 'OPEN' ? 'primary' : 'neutral'" :label="s.status" />
          </div>

          <div class="grid grid-cols-3 gap-2 text-center text-xs">
            <div class="rounded-lg bg-slate-50 p-2 dark:bg-slate-800/50">
              <p class="text-slate-500">Terpindai</p>
              <p class="text-base font-semibold text-emerald-600">{{ s.scanned_count }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-2 dark:bg-slate-800/50">
              <p class="text-slate-500">Total</p>
              <p class="text-base font-semibold">{{ s.total_collections }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-2 dark:bg-slate-800/50">
              <p class="text-slate-500">Belum Ditemukan</p>
              <p class="text-base font-semibold text-amber-600">{{ s.missing_count }}</p>
            </div>
          </div>

          <form v-if="s.status === 'OPEN'" class="flex gap-2" @submit.prevent="scanMutation.mutate(s.id)">
            <input
              v-model="scanBarcode"
              required
              placeholder="Scan barcode opname (cth: B0001)"
              class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950"
            />
            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white">Scan</button>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs dark:border-slate-700"
              @click="closeOpnameMutation.mutate(s.id)"
            >
              <Lock class="h-3 w-3" />
              Tutup
            </button>
          </form>
        </div>
      </div>
      <PaginationBar
        :page="opnamePager.page.value"
        :per-page="opnamePager.perPage"
        :total="opnamePager.total.value"
        :total-pages="opnamePager.totalPages.value"
        @update:page="opnamePager.page.value = $event"
      />
    </section>
  </div>
</template>
