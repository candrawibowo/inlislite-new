<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { RouterLink } from 'vue-router'
import { ArrowLeftRight, RefreshCw } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import StatusBadge from '@/components/StatusBadge.vue'
import CirculationTrendChart from './CirculationTrendChart.vue'

const { data, isLoading, isError, error, refetch } = useQuery({
  queryKey: ['dashboard-summary'],
  queryFn: () => circulationService.dashboardSummary(),
})

const txFilter = ref<'ALL' | 'Loan' | 'Return'>('ALL')

const filteredTransactions = computed(() => {
  const list = data.value?.data.recent_transactions ?? []
  if (txFilter.value === 'ALL') return list
  return list.filter((tx) => tx.status === txFilter.value)
})

const dateRangeLabel = computed(() => {
  const trend = data.value?.data.charts.circulation_trend ?? []
  if (trend.length === 0) return '6 bulan terakhir'
  return `${trend[0]!.label} – ${trend[trend.length - 1]!.label}`
})

const catalogStatusRows = computed(() => {
  const p = data.value?.data.charts.catalog_pipeline
  if (!p) return []
  const total = p.siap_layan + p.katalogisasi + p.akuisisi_draft + p.karantina
  const share = (count: number) => (total > 0 ? Math.round((count / total) * 100) : 0)

  return [
    {
      key: 'SIAP_LAYAN',
      label: 'Tayang di OPAC',
      count: p.siap_layan,
      share: share(p.siap_layan),
      barClass: 'text-[#2563EB] dark:text-blue-400',
    },
    {
      key: 'KATALOGISASI',
      label: 'Proses Katalogisasi',
      count: p.katalogisasi,
      share: share(p.katalogisasi),
      barClass: 'text-sky-500 dark:text-sky-400',
    },
    {
      key: 'AKUISISI_DRAFT',
      label: 'Draft Akuisisi',
      count: p.akuisisi_draft,
      share: share(p.akuisisi_draft),
      barClass: 'text-slate-500 dark:text-slate-400',
    },
    {
      key: 'KARANTINA',
      label: 'Karantina',
      count: p.karantina,
      share: share(p.karantina),
      barClass: 'text-rose-600 dark:text-rose-400',
    },
  ]
})

const catalogStatusTotal = computed(() =>
  catalogStatusRows.value.reduce((sum, row) => sum + row.count, 0),
)

function formatRupiah(value: number): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)
}
</script>

<template>
  <div class="space-y-4">
    <!-- Compact 56px Header Bar -->
    <div
      class="flex h-14 items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800"
    >
      <div class="flex items-baseline gap-3">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
          Beranda
        </h1>
        <span class="text-[13px] tabular-nums text-slate-500 dark:text-slate-400">
          {{ dateRangeLabel }}
        </span>
      </div>

      <RouterLink
        to="/circulation"
        class="inline-flex items-center gap-2 rounded-lg bg-[#2563EB] px-3.5 py-2 text-[13px] font-medium text-white transition hover:bg-[#1D4ED8]"
      >
        <ArrowLeftRight class="h-4 w-4" aria-hidden="true" />
        Buka Sirkulasi
      </RouterLink>
    </div>

    <!-- Loading State (4 Separate Cards) -->
    <div
      v-if="isLoading"
      aria-busy="true"
      class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
    >
      <div
        v-for="i in 4"
        :key="i"
        class="space-y-2 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="h-3.5 w-24 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
        <div class="h-7 w-16 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
        <div class="h-3 w-32 animate-pulse rounded bg-slate-100 dark:bg-slate-800/70" />
      </div>
    </div>

    <!-- Error State -->
    <div
      v-else-if="isError"
      role="alert"
      class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-rose-700 dark:border-slate-800 dark:bg-slate-900 dark:text-rose-300"
    >
      <span>{{ error instanceof Error ? error.message : 'Gagal memuat ringkasan beranda.' }}</span>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-[13px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
        @click="refetch()"
      >
        <RefreshCw class="h-3.5 w-3.5" aria-hidden="true" />
        Coba Lagi
      </button>
    </div>

    <!-- Main Content -->
    <template v-else-if="data">
      <!-- 4 Separate KPI Cards -->
      <section
        aria-label="Ringkasan Metrik Operasional"
        class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
      >
        <!-- Card 1: Jumlah Judul (#2563EB) -->
        <RouterLink
          to="/catalogs"
          class="block rounded-xl border border-[#2563EB] bg-[#2563EB] p-5 text-white shadow-xs transition hover:border-[#1D4ED8] hover:bg-[#1D4ED8]"
        >
          <p class="text-[13px] font-medium text-blue-100">Jumlah Judul</p>
          <p class="mt-1.5 text-3xl font-semibold tabular-nums">
            {{ data.data.metrics.total_catalogs }}
          </p>
          <p class="mt-2 text-[13px] tabular-nums text-blue-100">
            {{ data.data.charts.catalog_pipeline.siap_layan }} judul tayang di OPAC
          </p>
        </RouterLink>

        <!-- Card 2: Jumlah Eksemplar -->
        <RouterLink
          to="/acquisitions"
          class="block rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
        >
          <p class="text-[13px] font-medium text-slate-500 dark:text-slate-400">Jumlah Eksemplar</p>
          <p class="mt-1.5 text-3xl font-semibold tabular-nums text-slate-900 dark:text-slate-100">
            {{ data.data.metrics.total_collections }}
          </p>
          <p class="mt-2 text-[13px] tabular-nums text-slate-500 dark:text-slate-400">
            {{ data.data.metrics.available_collections }} tersedia di rak • {{ data.data.metrics.active_loans }} dipinjam
          </p>
        </RouterLink>

        <!-- Card 3: Anggota Aktif -->
        <RouterLink
          to="/members"
          class="block rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
        >
          <p class="text-[13px] font-medium text-slate-500 dark:text-slate-400">Anggota Aktif</p>
          <p class="mt-1.5 text-3xl font-semibold tabular-nums text-slate-900 dark:text-slate-100">
            {{ data.data.metrics.active_members }}
          </p>
          <p class="mt-2 text-[13px] tabular-nums text-slate-500 dark:text-slate-400">
            dari {{ data.data.metrics.total_members }} anggota terdaftar
          </p>
        </RouterLink>

        <!-- Card 4: Sedang Dipinjam -->
        <RouterLink
          to="/circulation"
          class="block rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
        >
          <p class="text-[13px] font-medium text-slate-500 dark:text-slate-400">Sedang Dipinjam</p>
          <p class="mt-1.5 text-3xl font-semibold tabular-nums text-slate-900 dark:text-slate-100">
            {{ data.data.metrics.active_loans }}
          </p>
          <p
            class="mt-2 text-[13px] tabular-nums"
            :class="
              data.data.metrics.overdue_loans > 0
                ? 'font-medium text-rose-600 dark:text-rose-400'
                : 'text-slate-500 dark:text-slate-400'
            "
          >
            {{ data.data.metrics.overdue_loans }} eksemplar terlambat • {{ formatRupiah(data.data.metrics.total_fines) }}
          </p>
        </RouterLink>
      </section>

      <!-- Row 1: Monthly Trend Bars + Status Katalog Koleksi -->
      <section class="grid gap-4 lg:grid-cols-12">
        <div
          class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 lg:col-span-8"
        >
          <div class="mb-2 flex items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold">Tren Kunjungan &amp; Sirkulasi (Per Bulan)</h2>
            <span class="text-[13px] text-slate-500 dark:text-slate-400">6 bulan terakhir</span>
          </div>
          <CirculationTrendChart :trend="data.data.charts.circulation_trend" />
        </div>

        <div
          class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 lg:col-span-4"
        >
          <div class="mb-3 flex items-baseline justify-between">
            <h2 class="text-sm font-semibold">Status Katalog Koleksi</h2>
            <span class="text-[13px] tabular-nums text-slate-500 dark:text-slate-400">
              Total {{ catalogStatusTotal }}
            </span>
          </div>

          <ul class="divide-y divide-slate-200 dark:divide-slate-800">
            <li v-for="row in catalogStatusRows" :key="row.key">
              <RouterLink
                :to="{ name: 'catalogs', query: { status: row.key } }"
                class="block py-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
              >
                <div class="flex items-center justify-between gap-2 text-[13px]">
                  <span class="font-medium text-slate-700 dark:text-slate-200">{{ row.label }}</span>
                  <span class="tabular-nums text-slate-600 dark:text-slate-300">
                    <strong class="font-semibold text-slate-900 dark:text-slate-100">{{ row.count }}</strong>
                    <span class="ml-1.5 text-slate-400">{{ row.share }}%</span>
                  </span>
                </div>
                <progress
                  class="bar-track mt-1.5 block h-1.5 w-full"
                  :class="row.barClass"
                  :value="row.count"
                  :max="Math.max(1, catalogStatusTotal)"
                  :aria-label="`${row.label}: ${row.count} (${row.share}%)`"
                />
              </RouterLink>
            </li>
          </ul>
        </div>
      </section>

      <!-- Recent Transactions Table -->
      <section class="rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
          <h2 id="recent-tx-title" class="text-sm font-semibold">Aktivitas Sirkulasi Terbaru</h2>

          <div class="inline-flex rounded-lg border border-slate-200 p-0.5 text-[13px] dark:border-slate-700">
            <button
              v-for="tab in ([{ k: 'ALL', l: 'Semua' }, { k: 'Loan', l: 'Dipinjam' }, { k: 'Return', l: 'Dikembalikan' }] as const)"
              :key="tab.k"
              type="button"
              class="rounded-md px-2.5 py-1 font-medium transition"
              :class="
                txFilter === tab.k
                  ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900'
                  : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'
              "
              @click="txFilter = tab.k"
            >
              {{ tab.l }}
            </button>
          </div>
        </div>

        <div
          v-if="filteredTransactions.length === 0"
          class="p-6 text-center text-sm text-slate-500 dark:text-slate-400"
        >
          Belum ada transaksi sirkulasi untuk filter ini.
        </div>

        <div
          v-else
          tabindex="0"
          role="region"
          aria-labelledby="recent-tx-title"
          class="table-region"
        >
          <table class="text-left text-[13px]">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
              <tr>
                <th scope="col" class="px-4 py-2.5 font-medium">No. Transaksi</th>
                <th scope="col" class="px-4 py-2.5 font-medium">Anggota</th>
                <th scope="col" class="px-4 py-2.5 font-medium">Koleksi</th>
                <th scope="col" class="px-4 py-2.5 font-medium">Jatuh Tempo</th>
                <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr
                v-for="tx in filteredTransactions"
                :key="tx.id"
                class="hover:bg-slate-50 dark:hover:bg-slate-800/40"
              >
                <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ tx.loan_id }}</td>
                <td class="px-4 py-2.5">
                  <p class="font-medium">{{ tx.member_name }}</p>
                  <p class="text-slate-500 dark:text-slate-400">{{ tx.member_no }}</p>
                </td>
                <td class="px-4 py-2.5">
                  <p class="font-medium">{{ tx.title }}</p>
                  <p class="font-mono text-slate-500 dark:text-slate-400">{{ tx.barcode }}</p>
                </td>
                <td class="whitespace-nowrap px-4 py-2.5 tabular-nums">{{ tx.due_date }}</td>
                <td class="whitespace-nowrap px-4 py-2.5">
                  <StatusBadge
                    :variant="tx.status === 'Return' ? 'success' : 'primary'"
                    :label="tx.status === 'Return' ? 'Dikembalikan' : 'Dipinjam'"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
