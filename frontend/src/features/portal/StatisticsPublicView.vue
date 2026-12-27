<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import { Bar, Doughnut, Line, Pie } from 'vue-chartjs'
import {
  ArcElement,
  BarElement,
  CategoryScale,
  Chart as ChartJS,
  Filler,
  Legend,
  LinearScale,
  LineElement,
  PointElement,
  Tooltip,
  type ChartOptions,
} from 'chart.js'
import {
  ArrowLeft,
  RefreshCw,
  RotateCcw,
  Search,
} from 'lucide-vue-next'
import {
  fetchPublicStatistics,
  type PieStat,
  type PublicStatisticsPayload,
} from '@/services/publicStatisticsService'
import { ApiClientError } from '@/services/apiClient'

ChartJS.register(
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  PointElement,
  ArcElement,
  Filler,
  Tooltip,
  Legend,
)

const currentYear = new Date().getFullYear()
const defaultFromDate = new Date(currentYear, new Date().getMonth() - 11, 1)

const filter = reactive({
  periode: 'bulanan' as 'bulanan' | 'tahunan',
  fromBulan: defaultFromDate.getMonth() + 1,
  fromTahun: defaultFromDate.getFullYear(),
  toBulan: new Date().getMonth() + 1,
  toTahun: currentYear,
  fromTahunan: Math.max(2015, currentYear - 4),
  toTahunan: currentYear,
})

const months = [
  { value: 1, label: 'Januari' },
  { value: 2, label: 'Februari' },
  { value: 3, label: 'Maret' },
  { value: 4, label: 'April' },
  { value: 5, label: 'Mei' },
  { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' },
  { value: 8, label: 'Agustus' },
  { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' },
  { value: 11, label: 'November' },
  { value: 12, label: 'Desember' },
]

const years = computed(() => {
  const list: number[] = []
  for (let y = 2015; y <= currentYear; y++) {
    list.push(y)
  }
  return list
})

const loading = ref(true)
const errorMsg = ref('')
const stats = ref<PublicStatisticsPayload | null>(null)

const palette = [
  '#008037',
  '#10B981',
  '#F59E0B',
  '#EF4444',
  '#8B5CF6',
  '#06B6D4',
  '#EC4899',
  '#64748B',
]

const commonCartesianOptions: ChartOptions<'bar'> = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
  },
  scales: {
    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } },
    x: { ticks: { font: { size: 11 } } },
  },
}

const commonLineOptions: ChartOptions<'line'> = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
  },
  scales: {
    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } },
    x: { ticks: { font: { size: 11 } } },
  },
}

const commonPieOptions: ChartOptions<'pie'> = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
  },
}

const commonDoughnutOptions: ChartOptions<'doughnut'> = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
  },
}

function makePieData(pie: PieStat) {
  return {
    labels: pie.labels,
    datasets: [
      {
        data: pie.data,
        backgroundColor: pie.labels.map((_, i) => palette[i % palette.length]),
      },
    ],
  }
}

const visitsGrowthData = computed(() => ({
  labels: stats.value?.labels ?? [],
  datasets: [
    {
      label: 'Non Anggota',
      data: stats.value?.charts.visits_growth.non_anggota ?? [],
      borderColor: '#10B981',
      backgroundColor: 'rgba(16,185,129,0.15)',
      tension: 0.3,
    },
    {
      label: 'Anggota',
      data: stats.value?.charts.visits_growth.anggota ?? [],
      borderColor: '#008037',
      backgroundColor: 'rgba(37,99,235,0.15)',
      tension: 0.3,
    },
    {
      label: 'Rombongan',
      data: stats.value?.charts.visits_growth.rombongan ?? [],
      borderColor: '#F59E0B',
      backgroundColor: 'rgba(245,158,11,0.15)',
      tension: 0.3,
    },
  ],
}))

const membersGrowthData = computed(() => ({
  labels: stats.value?.labels ?? [],
  datasets: (stats.value?.charts.members_growth ?? []).map((s, idx) => ({
    label: s.label,
    data: s.data,
    borderColor: palette[idx % palette.length],
    backgroundColor: `${palette[idx % palette.length]}33`,
    fill: true,
    tension: 0.3,
  })),
}))

const collectionsGrowthData = computed(() => ({
  labels: stats.value?.labels ?? [],
  datasets: [
    {
      label: 'Judul',
      data: stats.value?.charts.collections_growth.judul ?? [],
      backgroundColor: '#008037',
    },
    {
      label: 'Eksemplar',
      data: stats.value?.charts.collections_growth.eksemplar ?? [],
      backgroundColor: '#10B981',
    },
    {
      label: 'Konten Digital',
      data: stats.value?.charts.collections_growth.digital ?? [],
      backgroundColor: '#F59E0B',
    },
  ],
}))

const loansGrowthData = computed(() => ({
  labels: stats.value?.labels ?? [],
  datasets: [
    {
      label: 'Judul',
      data: stats.value?.charts.loans_growth.judul ?? [],
      backgroundColor: '#008037',
    },
    {
      label: 'Eksemplar',
      data: stats.value?.charts.loans_growth.eksemplar ?? [],
      backgroundColor: '#0EA5E9',
    },
  ],
}))

const readsGrowthData = computed(() => ({
  labels: stats.value?.labels ?? [],
  datasets: [
    {
      label: 'Judul',
      data: stats.value?.charts.reads_growth.judul ?? [],
      backgroundColor: '#8B5CF6',
    },
    {
      label: 'Eksemplar',
      data: stats.value?.charts.reads_growth.eksemplar ?? [],
      backgroundColor: '#10B981',
    },
  ],
}))

async function loadStatistics() {
  loading.value = true
  errorMsg.value = ''

  try {
    const params: Record<string, string | number> =
      filter.periode === 'tahunan'
        ? {
            periode: 'tahunan',
            fromTahunan: filter.fromTahunan,
            toTahunan: filter.toTahunan,
          }
        : {
            periode: 'bulanan',
            fromBulan: filter.fromBulan,
            fromTahun: filter.fromTahun,
            toBulan: filter.toBulan,
            toTahun: filter.toTahun,
          }

    const res = await fetchPublicStatistics(params)
    stats.value = res.data
  } catch (err) {
    errorMsg.value =
      err instanceof ApiClientError ? err.message : 'Gagal memuat statistik perpustakaan.'
  } finally {
    loading.value = false
  }
}

function resetFilter() {
  filter.periode = 'bulanan'
  filter.fromBulan = defaultFromDate.getMonth() + 1
  filter.fromTahun = defaultFromDate.getFullYear()
  filter.toBulan = new Date().getMonth() + 1
  filter.toTahun = currentYear
  filter.fromTahunan = Math.max(2015, currentYear - 4)
  filter.toTahunan = currentYear
  loadStatistics()
}

onMounted(loadStatistics)
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Header -->
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div>
            <p class="text-sm font-semibold leading-tight">Statistik Perkembangan Perpustakaan</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Portal
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
      <!-- Box Filter Periode -->
      <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="loadStatistics">
          <div>
            <label for="stat-periode" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Periode
            </label>
            <select
              id="stat-periode"
              v-model="filter.periode"
              name="periode"
              class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="bulanan">Bulanan</option>
              <option value="tahunan">Tahunan</option>
            </select>
          </div>

          <template v-if="filter.periode === 'bulanan'">
            <div>
              <label for="stat-from-bulan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Dari Bulan
              </label>
              <select
                id="stat-from-bulan"
                v-model.number="filter.fromBulan"
                name="fromBulan"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
            </div>
            <div>
              <label for="stat-from-tahun" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Tahun
              </label>
              <select
                id="stat-from-tahun"
                v-model.number="filter.fromTahun"
                name="fromTahun"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
            <div>
              <label for="stat-to-bulan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Sampai Bulan
              </label>
              <select
                id="stat-to-bulan"
                v-model.number="filter.toBulan"
                name="toBulan"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
            </div>
            <div>
              <label for="stat-to-tahun" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Tahun
              </label>
              <select
                id="stat-to-tahun"
                v-model.number="filter.toTahun"
                name="toTahun"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
          </template>

          <template v-else>
            <div>
              <label for="stat-from-tahunan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Dari Tahun
              </label>
              <select
                id="stat-from-tahunan"
                v-model.number="filter.fromTahunan"
                name="fromTahunan"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
            <div>
              <label for="stat-to-tahunan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Sampai Tahun
              </label>
              <select
                id="stat-to-tahunan"
                v-model.number="filter.toTahunan"
                name="toTahunan"
                class="mt-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
          </template>

          <div class="flex gap-2">
            <button
              id="tampilkan_data"
              type="submit"
              :disabled="loading"
              class="inline-flex items-center gap-1.5 rounded-xl bg-[#008037] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
            >
              <Search class="h-3.5 w-3.5" aria-hidden="true" />
              {{ loading ? 'Memuat...' : 'Tampilkan' }}
            </button>
            <button
              id="reset"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="resetFilter"
            >
              <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
              Reset
            </button>
          </div>
        </form>

        <div
          v-if="errorMsg"
          role="alert"
          class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
        >
          {{ errorMsg }}
        </div>
      </section>

      <!-- Loading -->
      <div
        v-if="loading && !stats"
        class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900"
      >
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#008037]" aria-hidden="true" />
        <p class="mt-3">Memuat 10 grafik statistik perpustakaan...</p>
      </div>

      <!-- 10 GRAFIK (5 Baris x 2 Kolom) -->
      <div v-else-if="stats" class="space-y-6">
        <!-- Baris 1: Kunjungan -->
        <div class="grid gap-6 lg:grid-cols-12">
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">1. Pertumbuhan Jumlah Kunjungan (Berdasarkan Jenis Pengunjung)</h2>
            <div class="mt-4 h-64">
              <Line :data="visitsGrowthData" :options="commonLineOptions" />
            </div>
          </section>
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">2. Total Kunjungan Anggota (Kelompok Usia)</h2>
            <div class="mt-4 h-64">
              <Pie :data="makePieData(stats.charts.visits_age)" :options="commonPieOptions" />
            </div>
          </section>
        </div>

        <!-- Baris 2: Anggota -->
        <div class="grid gap-6 lg:grid-cols-12">
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">3. Pertumbuhan Jumlah Anggota (Berdasarkan Jenis Anggota)</h2>
            <div class="mt-4 h-64">
              <Line :data="membersGrowthData" :options="commonLineOptions" />
            </div>
          </section>
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">4. Total Jumlah Anggota (Pendidikan)</h2>
            <div class="mt-4 h-64">
              <Doughnut :data="makePieData(stats.charts.members_education)" :options="commonDoughnutOptions" />
            </div>
          </section>
        </div>

        <!-- Baris 3: Koleksi -->
        <div class="grid gap-6 lg:grid-cols-12">
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">5. Pertumbuhan Jumlah Koleksi (Judul, Eksemplar, Konten Digital)</h2>
            <div class="mt-4 h-64">
              <Bar :data="collectionsGrowthData" :options="commonCartesianOptions" />
            </div>
          </section>
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">6. Total Jumlah Koleksi (Klas Subject)</h2>
            <div class="mt-4 h-64">
              <Pie :data="makePieData(stats.charts.collections_subject)" :options="commonPieOptions" />
            </div>
          </section>
        </div>

        <!-- Baris 4: Koleksi Dipinjam -->
        <div class="grid gap-6 lg:grid-cols-12">
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">7. Pertumbuhan Jumlah Koleksi Dipinjam</h2>
            <div class="mt-4 h-64">
              <Bar :data="loansGrowthData" :options="commonCartesianOptions" />
            </div>
          </section>
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">8. Total Koleksi Dipinjam (Klas Subject)</h2>
            <div class="mt-4 h-64">
              <Pie :data="makePieData(stats.charts.loans_subject)" :options="commonPieOptions" />
            </div>
          </section>
        </div>

        <!-- Baris 5: Koleksi Dibaca -->
        <div class="grid gap-6 lg:grid-cols-12">
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">9. Pertumbuhan Jumlah Koleksi Dibaca Di Tempat</h2>
            <div class="mt-4 h-64">
              <Bar :data="readsGrowthData" :options="commonCartesianOptions" />
            </div>
          </section>
          <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold">10. Total Koleksi Dibaca (Klas Subject)</h2>
            <div class="mt-4 h-64">
              <Pie :data="makePieData(stats.charts.reads_subject)" :options="commonPieOptions" />
            </div>
          </section>
        </div>
      </div>
    </main>
  </div>
</template>
