f<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Plus, Printer, RotateCcw, Search, Trash2, X } from 'lucide-vue-next'
import { circulationService, type CirculationLoanItemRow } from '@/services/circulationService'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const props = defineProps<{
  mode: 'loan-list' | 'return-list' | 'extend-list'
}>()

const queryClient = useQueryClient()
const toast = useToast()

const page = ref(1)
const perPage = ref(10)
const criteria = ref('all')
const searchInput = ref('')
const activeSearch = ref('')

watch(
  () => props.mode,
  () => {
    page.value = 1
    criteria.value = 'all'
    searchInput.value = ''
    activeSearch.value = ''
  }
)

const query = useQuery({
  queryKey: computed(() => ['circulation-list', props.mode, page.value, perPage.value, criteria.value, activeSearch.value]),
  queryFn: () =>
    circulationService.listLoans({
      page: page.value,
      per_page: perPage.value,
      status: props.mode === 'loan-list' ? 'Loan' : props.mode === 'return-list' ? 'Return' : undefined,
      extended_only: props.mode === 'extend-list',
      criteria: criteria.value,
      search: activeSearch.value || undefined,
    }),
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => circulationService.deleteLoanItem(id),
  onSuccess: (res) => {
    toast.success('Dihapus', res.message)
    queryClient.invalidateQueries({ queryKey: ['circulation-list'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
})

function submitSearch(): void {
  page.value = 1
  activeSearch.value = searchInput.value.trim()
}

function resetSearch(): void {
  page.value = 1
  criteria.value = 'all'
  searchInput.value = ''
  activeSearch.value = ''
}

function confirmDelete(id: number): void {
  if (window.confirm('Hapus item transaksi ini?')) {
    deleteMutation.mutate(id)
  }
}

const addTarget = computed(() => {
  if (props.mode === 'extend-list') return '/backoffice/circulation?tab=extend'
  if (props.mode === 'return-list') return '/backoffice/circulation?tab=return'
  return '/backoffice/circulation?tab=loan'
})

const detailModalRef = ref<HTMLDialogElement | null>(null)
const selectedRow = ref<CirculationLoanItemRow | null>(null)

function openDetail(row: CirculationLoanItemRow): void {
  selectedRow.value = row
  detailModalRef.value?.showModal()
}
function printPage(): void {
  window.print()
}
</script>

<template>
  <div class="space-y-4">
    <!-- Toolbar Pencarian Kriteria + Tambah (INLISLite 3) -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <form class="flex flex-1 flex-wrap items-center gap-2" @submit.prevent="submitSearch">
        <select
          v-model="criteria"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
        >
          <option value="all">-Pilih Kriteria-</option>
          <option value="member_no">No. Anggota</option>
          <option value="member_name">Nama Anggota</option>
          <option value="loan_id">No. Transaksi</option>
          <option value="barcode">Nomor Barcode</option>
          <option value="title">Judul</option>
        </select>

        <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
          <input
            v-model="searchInput"
            type="search"
            placeholder="Kata kunci pencarian..."
            class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <button
          type="submit"
          class="rounded-lg bg-[#008037] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
        >
          Cari
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
          @click="resetSearch"
        >
          <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Ulangi</span>
        </button>
      </form>

      <RouterLink
        v-if="mode === 'loan-list'"
        :to="addTarget"
        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
      >
        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Tambah</span>
      </RouterLink>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">Nomor Transaksi &amp; Anggota</th>
              <th class="px-4 py-3 font-medium">Nomor Barcode</th>
              <th class="px-4 py-3 font-medium">Judul</th>
              <th class="px-4 py-3 font-medium">Penerbit</th>
              <th class="px-4 py-3 font-medium">Tgl. Pinjam</th>
              <th class="px-4 py-3 font-medium">Jatuh Tempo</th>
              <th v-if="mode === 'return-list'" class="px-4 py-3 font-medium">Tgl. Kembali</th>
              <th v-if="mode === 'extend-list'" class="px-4 py-3 font-medium">Perpanjangan Ke</th>
              <th class="px-4 py-3 font-medium">Hari Terlambat</th>
              <th class="px-4 py-3 font-medium">Lokasi Perpustakaan</th>
              <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="query.isLoading.value">
              <td colspan="11" class="px-4 py-8 text-center text-slate-500">Memuat data transaksi sirkulasi...</td>
            </tr>
            <tr v-else-if="(query.data.value?.data ?? []).length === 0">
              <td colspan="11" class="px-4 py-8 text-center text-slate-500">Belum ada data transaksi yang sesuai.</td>
            </tr>
            <tr v-for="row in query.data.value?.data ?? []" :key="row.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-4 py-3">
                <button type="button" class="font-mono font-semibold text-[#008037] hover:underline" @click="openDetail(row)">
                  {{ row.loan_id }}
                </button>
                <p class="text-[11px] text-slate-600 dark:text-slate-300">
                  {{ row.member_no ?? '-' }} — {{ row.member_name ?? '-' }}
                </p>
              </td>
              <td class="whitespace-nowrap px-4 py-3 font-mono">{{ row.barcode ?? '-' }}</td>
              <td class="px-4 py-3 font-medium">{{ row.title ?? '-' }}</td>
              <td class="px-4 py-3 text-slate-500">{{ row.publisher ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-3 font-mono">{{ row.loan_date ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-3 font-mono">{{ row.due_date ?? '-' }}</td>
              <td v-if="mode === 'return-list'" class="whitespace-nowrap px-4 py-3 font-mono">{{ row.actual_return ?? '-' }}</td>
              <td v-if="mode === 'extend-list'" class="whitespace-nowrap px-4 py-3 tabular-nums">Ke-{{ row.extend_count }}</td>
              <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                <span :class="row.late_days > 0 ? 'font-semibold text-rose-600' : 'text-slate-500'">
                  {{ row.late_days }} hari
                </span>
              </td>
              <td class="px-4 py-3 text-slate-500">{{ row.location_library ?? 'Perpustakaan PPKS' }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-right">
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
                  @click="confirmDelete(row.id)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        v-if="query.data.value"
        :page="page"
        :per-page="perPage"
        :total="query.data.value.meta.total"
        :total-pages="query.data.value.meta.total_pages"
        show-per-page
        @update:page="page = $event"
        @update:per-page="perPage = $event; page = 1"
      />
    </section>

    <!-- Modal Detail Transaksi & Cetak Slip/Struk -->
    <dialog
      ref="detailModalRef"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
        <h3 class="text-sm font-semibold">Detail Transaksi Sirkulasi</h3>
        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="detailModalRef?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <div v-if="selectedRow" class="space-y-3 p-5 text-xs">
        <dl class="grid grid-cols-2 gap-3">
          <div><dt class="text-slate-400">No. Transaksi</dt><dd class="font-mono font-semibold">{{ selectedRow.loan_id }}</dd></div>
          <div><dt class="text-slate-400">Status</dt><dd><StatusBadge :variant="selectedRow.status === 'Return' ? 'success' : 'primary'" :label="selectedRow.status === 'Return' ? 'Kembali' : 'Dipinjam'" /></dd></div>
          <div><dt class="text-slate-400">Anggota</dt><dd>{{ selectedRow.member_name }} ({{ selectedRow.member_no }})</dd></div>
          <div><dt class="text-slate-400">Barcode</dt><dd class="font-mono">{{ selectedRow.barcode }}</dd></div>
          <div class="col-span-2"><dt class="text-slate-400">Judul Koleksi</dt><dd class="font-medium">{{ selectedRow.title }}</dd></div>
          <div><dt class="text-slate-400">Tgl. Pinjam</dt><dd class="font-mono">{{ selectedRow.loan_date }}</dd></div>
          <div><dt class="text-slate-400">Jatuh Tempo</dt><dd class="font-mono">{{ selectedRow.due_date }}</dd></div>
        </dl>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
            @click="printPage"
          >
            <Printer class="h-3.5 w-3.5" aria-hidden="true" />
            <span>Cetak Slip / Struk</span>
          </button>
        </div>
      </div>
    </dialog>
  </div>
</template>
