<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { CheckCircle2, Eye, Loader2, Printer, ScanBarcode } from 'lucide-vue-next'
import { parity100Service } from '@/services/parity100Service'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const toast = useToast()

const mode = ref<'index' | 'detail'>('index')
const barcodeInput = ref('')
const verifyFeedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const transfersQuery = useQuery({
  queryKey: ['circulation-shipments'],
  queryFn: () => parity100Service.listTransfers(),
})

const allItems = computed(() => transfersQuery.data.value?.data ?? [])
const verifiedItems = computed(() => allItems.value.filter((t) => t.status === 'RECEIVED'))
const pendingItems = computed(() => allItems.value.filter((t) => t.status !== 'RECEIVED'))

const indexPager = useClientPagination(allItems, 10)
const verifiedPager = useClientPagination(verifiedItems, 10)
const pendingPager = useClientPagination(pendingItems, 10)

const verifyMutation = useMutation({
  mutationFn: () => circulationService.verifyShipmentByBarcode(barcodeInput.value.trim()),
  onSuccess: (res) => {
    barcodeInput.value = ''
    verifyFeedback.value = { type: 'success', message: res.message }
    toast.success('Terverifikasi Siap Layan', res.message)
    queryClient.invalidateQueries({ queryKey: ['circulation-shipments'] })
  },
  onError: (err) => {
    verifyFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Barcode tidak ditemukan.',
    }
  },
})

const receiveRowMutation = useMutation({
  mutationFn: (id: number) => parity100Service.receiveTransfer(id),
  onSuccess: (res) => {
    toast.success('Diterima', res.message)
    queryClient.invalidateQueries({ queryKey: ['circulation-shipments'] })
  },
})
function printPage(): void {
  window.print()
}
</script>

<template>
  <div class="space-y-5">
    <!-- MODE INDEX: Verifikasi Koleksi Siap Layan -->
    <template v-if="mode === 'index'">
      <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div>
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Verifikasi Koleksi Siap Layan</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Daftar kiriman koleksi dari pengolahan untuk diverifikasi siap layan di sirkulasi.
          </p>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]"
          @click="mode = 'detail'"
        >
          <ScanBarcode class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Scan Verifikasi Koleksi</span>
        </button>
      </div>

      <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
              <tr>
                <th class="px-4 py-3 font-medium">#</th>
                <th class="px-4 py-3 font-medium">Judul Kiriman / Koleksi</th>
                <th class="px-4 py-3 font-medium">Penanggung Jawab</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="transfersQuery.isLoading.value">
                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Memuat daftar kiriman koleksi...</td>
              </tr>
              <tr v-else-if="indexPager.paginatedItems.value.length === 0">
                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada data pengiriman koleksi.</td>
              </tr>
              <tr v-for="(item, idx) in indexPager.paginatedItems.value" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-4 py-3">{{ (indexPager.page.value - 1) * indexPager.perPage.value + idx + 1 }}</td>
                <td class="px-4 py-3">
                  <p class="font-medium text-slate-900 dark:text-white">{{ item.title || item.transfer_code }}</p>
                  <p class="font-mono text-[11px] text-slate-500">{{ item.transfer_code }} • {{ item.barcode || '-' }}</p>
                </td>
                <td class="px-4 py-3">{{ item.sent_by || '-' }} ({{ item.from_location }} → {{ item.to_location }})</td>
                <td class="px-4 py-3">
                  <StatusBadge :variant="item.status === 'RECEIVED' ? 'success' : 'warning'" :label="item.status === 'RECEIVED' ? 'Siap Layan' : 'Belum Diperiksa'" />
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-2.5 py-1 text-xs font-medium text-[#008037] hover:bg-[#D1EAD9]"
                      @click="mode = 'detail'"
                    >
                      <Eye class="h-3.5 w-3.5" aria-hidden="true" />
                      <span>Detail</span>
                    </button>
                    <button
                      v-if="item.status !== 'RECEIVED'"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700"
                      @click="receiveRowMutation.mutate(item.id)"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                      <span>Verifikasi</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :page="indexPager.page.value"
          :per-page="indexPager.perPage.value"
          :total="indexPager.total.value"
          :total-pages="indexPager.totalPages.value"
          show-per-page
          @update:page="indexPager.page.value = $event"
          @update:per-page="indexPager.perPage.value = $event"
        />
      </section>
    </template>

    <!-- MODE DETAIL: Scan Barcode Verifikasi Siap Layan -->
    <template v-else>
      <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div>
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Detail Koleksi Siap Layan</h2>
          <p class="text-xs text-slate-500">Scan Nomor Barcode untuk memverifikasi koleksi menjadi Tersedia.</p>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
            @click="printPage"
          >
            <Printer class="h-3.5 w-3.5" aria-hidden="true" />
            <span>Cetak</span>
          </button>
          <button
            type="button"
            class="rounded-lg bg-amber-500 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-600"
            @click="mode = 'index'"
          >
            Selesai
          </button>
        </div>
      </div>

      <div
        v-if="verifyFeedback"
        role="status"
        class="rounded-xl border px-4 py-3 text-xs font-medium"
        :class="
          verifyFeedback.type === 'success'
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
            : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
        "
      >
        {{ verifyFeedback.message }}
      </div>

      <form class="flex max-w-lg gap-2 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900" @submit.prevent="verifyMutation.mutate()">
        <input
          v-model="barcodeInput"
          type="text"
          required
          placeholder="Enter No.Barcode..."
          class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
        />
        <button
          type="submit"
          :disabled="verifyMutation.isPending.value"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
        >
          <Loader2 v-if="verifyMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
          <span>Ok</span>
        </button>
      </form>

      <!-- Grid 1: Daftar Verifikasi Koleksi Siap Layan -->
      <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold uppercase text-slate-700 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-200">
          Daftar Verifikasi Koleksi Siap Layan ({{ verifiedItems.length }})
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50/70 uppercase text-slate-500 dark:bg-slate-800/40">
              <tr>
                <th class="px-4 py-2.5">#</th>
                <th class="px-4 py-2.5">Tgl Cek</th>
                <th class="px-4 py-2.5">Nomor Barcode</th>
                <th class="px-4 py-2.5">Judul</th>
                <th class="px-4 py-2.5">User</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="verifiedPager.paginatedItems.value.length === 0">
                <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada koleksi terverifikasi.</td>
              </tr>
              <tr v-for="(v, idx) in verifiedPager.paginatedItems.value" :key="v.id">
                <td class="px-4 py-2.5">{{ (verifiedPager.page.value - 1) * verifiedPager.perPage.value + idx + 1 }}</td>
                <td class="px-4 py-2.5 font-mono">{{ v.received_at || '-' }}</td>
                <td class="px-4 py-2.5 font-mono font-semibold">{{ v.barcode || '-' }}</td>
                <td class="px-4 py-2.5">{{ v.title || '-' }}</td>
                <td class="px-4 py-2.5">{{ v.received_by || 'Petugas' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :page="verifiedPager.page.value"
          :per-page="verifiedPager.perPage.value"
          :total="verifiedPager.total.value"
          :total-pages="verifiedPager.totalPages.value"
          show-per-page
          @update:page="verifiedPager.page.value = $event"
          @update:per-page="verifiedPager.perPage.value = $event"
        />
      </section>

      <!-- Grid 2: Daftar Koleksi Belum Diperiksa -->
      <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold uppercase text-slate-700 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-200">
          Daftar Koleksi Belum Diperiksa ({{ pendingItems.length }})
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50/70 uppercase text-slate-500 dark:bg-slate-800/40">
              <tr>
                <th class="px-4 py-2.5">#</th>
                <th class="px-4 py-2.5">Nomor Barcode</th>
                <th class="px-4 py-2.5">Judul</th>
                <th class="px-4 py-2.5">Asal → Tujuan</th>
                <th class="px-4 py-2.5">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="pendingPager.paginatedItems.value.length === 0">
                <td colspan="5" class="px-4 py-6 text-center text-slate-500">Semua koleksi sudah diperiksa.</td>
              </tr>
              <tr v-for="(p, idx) in pendingPager.paginatedItems.value" :key="p.id">
                <td class="px-4 py-2.5">{{ (pendingPager.page.value - 1) * pendingPager.perPage.value + idx + 1 }}</td>
                <td class="px-4 py-2.5 font-mono font-semibold">{{ p.barcode || '-' }}</td>
                <td class="px-4 py-2.5">{{ p.title || '-' }}</td>
                <td class="px-4 py-2.5">{{ p.from_location }} → {{ p.to_location }}</td>
                <td class="px-4 py-2.5"><StatusBadge variant="warning" label="Belum Diperiksa" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :page="pendingPager.page.value"
          :per-page="pendingPager.perPage.value"
          :total="pendingPager.total.value"
          :total-pages="pendingPager.totalPages.value"
          show-per-page
          @update:page="pendingPager.page.value = $event"
          @update:per-page="pendingPager.perPage.value = $event"
        />
      </section>
    </template>
  </div>
</template>
