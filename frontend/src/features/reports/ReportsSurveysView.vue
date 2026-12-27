<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import { BarChart3, ChevronDown, Download, FileSpreadsheet, Plus, Printer, RotateCcw, Trash2 } from 'lucide-vue-next'
import { supportService } from '@/services/supportService'
import { REPORT_GROUPS, type CriteriaFieldDef } from './reportDefinitions'
import ReportResultTable from './ReportResultTable.vue'

const route = useRoute()
const router = useRouter()

const MONTH_OPTIONS = [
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

const currentYear = new Date().getFullYear()
const YEAR_OPTIONS = Array.from({ length: 15 }, (_, i) => currentYear - i)
const todayStr = new Date().toISOString().slice(0, 10)
const monthStartStr = `${currentYear}-${String(new Date().getMonth() + 1).padStart(2, '0')}-01`

const activeGroupKey = ref<string>('katalog')
const activeReportKey = ref<string>('katalog_perkriteria')
const activeMode = ref<'frequency' | 'detail'>('detail')
const hasRun = ref(false)
const page = ref(1)
const showExportMenu = ref(false)

// Filter state
const periode = ref<'harian' | 'bulanan' | 'tahunan'>('harian')
const fromDate = ref(monthStartStr)
const toDate = ref(todayStr)
const fromMonth = ref(new Date().getMonth() + 1)
const fromYear = ref(currentYear)
const toMonth = ref(new Date().getMonth() + 1)
const toYear = ref(currentYear)
const fromYearOnly = ref(currentYear)
const toYearOnly = ref(currentYear)
const rank = ref(10)
const showKop = ref(true)
const userAction = ref('')
const selectedKataloger = ref('')
const directFieldValues = ref<Record<string, string>>({})
const flagValues = ref<Record<string, boolean>>({})

interface CriteriaRow {
  key: string
  value: string
  value_to: string
  operator: string
}
const criteriaRows = ref<CriteriaRow[]>([{ key: '', value: '', value_to: '', operator: 'dimulai_dengan' }])

const activeGroup = computed(() => REPORT_GROUPS.find((g) => g.key === activeGroupKey.value) ?? REPORT_GROUPS[0]!)
const activeReport = computed(
  () => activeGroup.value.reports.find((r) => r.key === activeReportKey.value) ?? activeGroup.value.reports[0]!
)

// Sync route ?tab=<group>&report=<report> from sidebar
watch(
  [() => route.query.tab, () => route.query.report],
  ([tab, rep]) => {
    const t = typeof tab === 'string' ? tab : ''
    const r = typeof rep === 'string' ? rep : ''
    const found = REPORT_GROUPS.find((g) => g.key === t)
    if (found) {
      let changed = false
      if (found.key !== activeGroupKey.value) {
        activeGroupKey.value = found.key
        activeReportKey.value = found.reports[0]!.key
        changed = true
      }
      if (r && found.reports.some((item) => item.key === r) && activeReportKey.value !== r) {
        activeReportKey.value = r
        changed = true
      }
      if (changed) {
        resetFilterState()
      }
    }
  },
  { immediate: true }
)

function selectReport(reportKey: string) {
  activeReportKey.value = reportKey
  resetFilterState()
  router.replace({ path: '/backoffice/reports', query: { tab: activeGroupKey.value, report: reportKey } })
}

function resetFilterState() {
  hasRun.value = false
  page.value = 1
  showExportMenu.value = false
  criteriaRows.value = [{ key: '', value: '', value_to: '', operator: 'dimulai_dengan' }]
  flagValues.value = {}
  directFieldValues.value = {}
  userAction.value = ''
  selectedKataloger.value = ''
  rank.value = 10
  const pm = activeReport.value.periodMode ?? 'all'
  if (pm === 'harian_only' || pm === 'single_date') {
    periode.value = 'harian'
  } else if (pm === 'single_year') {
    periode.value = 'tahunan'
  }
  activeMode.value = activeReport.value.modes.includes('frequency') ? 'frequency' : 'detail'
}

function resetAll() {
  periode.value = 'harian'
  fromDate.value = monthStartStr
  toDate.value = todayStr
  fromMonth.value = new Date().getMonth() + 1
  fromYear.value = currentYear
  toMonth.value = new Date().getMonth() + 1
  toYear.value = currentYear
  fromYearOnly.value = currentYear
  toYearOnly.value = currentYear
  showKop.value = true
  resetFilterState()
}

const filterOptionsQuery = useQuery({
  queryKey: ['report-filter-options'],
  queryFn: () => supportService.getReportFilterOptions(),
  staleTime: 60_000,
})

const filterOptions = computed(() => filterOptionsQuery.data.value?.data ?? {})

function getCriteriaDef(key: string): CriteriaFieldDef | undefined {
  return activeReport.value.criteria.find((c) => c.key === key)
}

function addCriteriaRow() {
  if (criteriaRows.value.length < 4) {
    criteriaRows.value.push({ key: '', value: '', value_to: '', operator: 'dimulai_dengan' })
  }
}

function removeCriteriaRow(idx: number) {
  if (criteriaRows.value.length > 1) {
    criteriaRows.value.splice(idx, 1)
  } else {
    criteriaRows.value[0] = { key: '', value: '', value_to: '', operator: 'dimulai_dengan' }
  }
}

function buildFlagsPayload(): Record<string, string | boolean> {
  const out: Record<string, string | boolean> = { ...flagValues.value }
  if (activeReport.value.hasUserActionFilter && userAction.value !== '') {
    out.action = userAction.value
  }
  return out
}

const showDetailButton = computed(() => {
  if (!activeReport.value.modes.includes('detail')) return false
  const hiddenFor = activeReport.value.hideDetailForCriteria ?? []
  const selectedKey = criteriaRows.value[0]?.key ?? ''
  return !hiddenFor.includes(selectedKey)
})

const effectivePeriodMode = computed(() => activeReport.value.periodMode ?? 'all')

function sanitizeRank(event: Event) {
  const input = event.target as HTMLInputElement
  const digits = input.value.replace(/\D/g, '').slice(0, 3)
  if (input.value !== digits) {
    input.value = digits
  }
  const num = Number(digits)
  rank.value = num >= 1 ? Math.min(500, num) : 10
}

const queryParams = computed(() => {
  const criteriaList = criteriaRows.value.filter((c) => c.key !== '' && (c.value !== '' || c.value_to !== '' || activeReport.value.singleCriteria))
  if (activeReport.value.hasDirectKatalogerFilter && selectedKataloger.value !== '') {
    criteriaList.push({ key: 'kataloger', value: selectedKataloger.value, value_to: '', operator: 'tepat' })
  }
  for (const df of activeReport.value.directFields ?? []) {
    const val = (directFieldValues.value[df.key] ?? '').trim()
    if (val !== '') {
      criteriaList.push({ key: df.key, value: val, value_to: '', operator: 'tepat' })
    }
  }
  const pm = effectivePeriodMode.value
  return {
    group: activeGroupKey.value,
    report: activeReportKey.value,
    mode: activeMode.value,
    periode: pm === 'single_year' ? 'tahunan' : pm === 'harian_only' || pm === 'single_date' ? 'harian' : periode.value,
    from_date: pm === 'none' || pm === 'single_year' ? undefined : periode.value === 'harian' || pm === 'harian_only' || pm === 'single_date' ? fromDate.value : undefined,
    to_date: pm === 'none' || pm === 'single_year' ? undefined : pm === 'single_date' ? fromDate.value : periode.value === 'harian' || pm === 'harian_only' ? toDate.value : undefined,
    from_month: pm === 'all' && periode.value === 'bulanan' ? fromMonth.value : undefined,
    from_year: pm === 'all' && periode.value === 'bulanan' ? fromYear.value : undefined,
    to_month: pm === 'all' && periode.value === 'bulanan' ? toMonth.value : undefined,
    to_year: pm === 'all' && periode.value === 'bulanan' ? toYear.value : undefined,
    from_year_only: pm === 'single_year' || (pm === 'all' && periode.value === 'tahunan') ? fromYearOnly.value : undefined,
    to_year_only: pm === 'single_year' ? fromYearOnly.value : pm === 'all' && periode.value === 'tahunan' ? toYearOnly.value : undefined,
    rank: activeReport.value.hasRank ? rank.value : undefined,
    criteria: criteriaList,
    flags: buildFlagsPayload(),
    page: page.value,
    per_page: 10,
  }
})

const reportQuery = useQuery({
  queryKey: computed(() => ['report-run', queryParams.value]),
  queryFn: () => supportService.runReport(queryParams.value),
  enabled: computed(() => hasRun.value),
})

function runWithMode(mode: 'frequency' | 'detail') {
  activeMode.value = mode
  page.value = 1
  hasRun.value = true
  showExportMenu.value = false
  reportQuery.refetch()
}

function onPageChange(nextPage: number) {
  page.value = nextPage
}

const periodLabel = computed(() => {
  if (periode.value === 'bulanan') {
    const m1 = MONTH_OPTIONS.find((m) => m.value === fromMonth.value)?.label ?? fromMonth.value
    const m2 = MONTH_OPTIONS.find((m) => m.value === toMonth.value)?.label ?? toMonth.value
    return `${m1} ${fromYear.value} s/d ${m2} ${toYear.value}`
  }
  if (periode.value === 'tahunan') {
    return `Tahun ${fromYearOnly.value} s/d ${toYearOnly.value}`
  }
  return `${fromDate.value || '-'} s/d ${toDate.value || '-'}`
})

async function exportData(format: 'csv' | 'excel') {
  showExportMenu.value = false
  const res = await supportService.runReport({ ...queryParams.value, all: true, page: 1 })
  const payload = res.data
  if (!payload || payload.rows.length === 0) return

  const cols = payload.columns
  if (format === 'csv') {
    const lines = [
      cols.map((c) => `"${c.label.replace(/"/g, '""')}"`).join(','),
      ...payload.rows.map((r) =>
        cols.map((c) => `"${String(r[c.key] ?? '').replace(/"/g, '""')}"`).join(',')
      ),
    ]
    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
    triggerDownload(blob, `laporan-${activeGroupKey.value}-${activeReportKey.value}-${activeMode.value}.csv`)
    return
  }

  const headerHtml = cols.map((c) => `<th>${c.label}</th>`).join('')
  const bodyHtml = payload.rows
    .map((r) => `<tr>${cols.map((c) => `<td>${String(r[c.key] ?? '')}</td>`).join('')}</tr>`)
    .join('')
  const html = `<html><head><meta charset="UTF-8" /></head><body><h3>${payload.title}</h3><p>Periode: ${periodLabel.value}</p><table border="1"><thead><tr>${headerHtml}</tr></thead><tbody>${bodyHtml}</tbody></table></body></html>`
  const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8;' })
  triggerDownload(blob, `laporan-${activeGroupKey.value}-${activeReportKey.value}-${activeMode.value}.xls`)
}

function triggerDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  a.click()
  URL.revokeObjectURL(url)
}

function printReport() {
  showExportMenu.value = false
  window.print()
}
</script>

<template>
  <div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
      <div>
        <h1 class="flex items-center gap-2 text-xl font-semibold tracking-tight">
          <BarChart3 class="h-5 w-5 text-[#008037]" />
          Laporan — {{ activeGroup.label }}
        </h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          Pilih jenis laporan, periode, dan kriteria filter, lalu tampilkan rekap frekuensi atau detail data (10 data/halaman).
        </p>
      </div>
    </div>

    <!-- Panel Filter (Sub-Laporan, Periode, Kriteria Dinamis, Kop, Aksi) -->
    <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 print:hidden">
      <div class="space-y-4">
        <!-- Sub-Jenis Laporan -->
        <div class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Jenis Laporan
          </label>
          <div class="flex flex-wrap gap-1.5 md:col-span-10">
            <button
              v-for="rep in activeGroup.reports"
              :key="rep.key"
              type="button"
              class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
              :class="
                activeReportKey === rep.key
                  ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                  : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'
              "
              @click="selectReport(rep.key)"
            >
              {{ rep.label }}
            </button>
          </div>
        </div>

        <!-- Periode: Harian / Bulanan / Tahunan (sesuai konfigurasi sub-laporan) -->
        <div v-if="effectivePeriodMode !== 'none'" class="grid grid-cols-1 items-start gap-2 md:grid-cols-12">
          <label class="pt-2 text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            {{ effectivePeriodMode === 'single_date' ? 'Tanggal Perolehan' : effectivePeriodMode === 'single_year' ? 'Tahun' : 'Periode' }}
          </label>
          <div class="grid grid-cols-1 gap-2.5 md:col-span-10 md:grid-cols-12">
            <div v-if="effectivePeriodMode === 'all'" class="md:col-span-3">
              <select
                v-model="periode"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              >
                <option value="harian">Harian</option>
                <option value="bulanan">Bulanan</option>
                <option value="tahunan">Tahunan</option>
              </select>
            </div>

            <!-- Single Date (Ucapan Terima Kasih) -->
            <div v-if="effectivePeriodMode === 'single_date'" class="flex items-center gap-2 md:col-span-9">
              <input
                v-model="fromDate"
                type="date"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>

            <!-- Single Year (Deposit Serial) -->
            <div v-else-if="effectivePeriodMode === 'single_year'" class="flex items-center gap-2 md:col-span-9">
              <select v-model.number="fromYearOnly" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="y in YEAR_OPTIONS" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>

            <!-- Harian -->
            <div v-else-if="effectivePeriodMode === 'harian_only' || periode === 'harian'" class="flex flex-wrap items-center gap-2 md:col-span-9">
              <input
                v-model="fromDate"
                type="date"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
              <span class="text-xs text-slate-500">s/d</span>
              <input
                v-model="toDate"
                type="date"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>

            <!-- Bulanan -->
            <div v-else-if="periode === 'bulanan'" class="flex flex-wrap items-center gap-2 md:col-span-9">
              <select v-model.number="fromMonth" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="m in MONTH_OPTIONS" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
              <select v-model.number="fromYear" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="y in YEAR_OPTIONS" :key="y" :value="y">{{ y }}</option>
              </select>
              <span class="text-xs text-slate-500">s/d</span>
              <select v-model.number="toMonth" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="m in MONTH_OPTIONS" :key="m.value" :value="m.value">{{ m.label }}</option>
              </select>
              <select v-model.number="toYear" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="y in YEAR_OPTIONS" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>

            <!-- Tahunan -->
            <div v-else class="flex flex-wrap items-center gap-2 md:col-span-9">
              <select v-model.number="fromYearOnly" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="y in YEAR_OPTIONS" :key="y" :value="y">{{ y }}</option>
              </select>
              <span class="text-xs text-slate-500">s/d</span>
              <select v-model.number="toYearOnly" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="y in YEAR_OPTIONS" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Jumlah Ranking (khusus laporan Top-N) -->
        <div v-if="activeReport.hasRank" class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Jumlah Ranking
          </label>
          <div class="md:col-span-3">
            <input
              :value="rank"
              type="text"
              inputmode="numeric"
              maxlength="3"
              placeholder="10"
              class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              @input="sanitizeRank"
            />
          </div>
        </div>

        <!-- Direct Fields (field tampil langsung di luar + Kriteria) -->
        <div
          v-for="df in activeReport.directFields ?? []"
          :key="df.key"
          class="grid grid-cols-1 items-center gap-2 md:grid-cols-12"
        >
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            {{ df.label }}
          </label>
          <div class="md:col-span-4">
            <select
              v-if="df.type === 'select'"
              v-model="directFieldValues[df.key]"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">--- Semua ---</option>
              <option v-for="opt in filterOptions[df.optionSource ?? ''] ?? []" :key="opt.value" :value="opt.value">
                {{ opt.label }}
              </option>
            </select>
            <input
              v-else
              v-model="directFieldValues[df.key]"
              type="text"
              :placeholder="df.placeholder ?? `Masukkan ${df.label.toLowerCase()}...`"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
        </div>

        <!-- Kataloger (langsung tampil untuk Kinerja User) -->
        <div v-if="activeReport.hasDirectKatalogerFilter" class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Kataloger
          </label>
          <div class="md:col-span-4">
            <select
              v-model="selectedKataloger"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">--- Semua ---</option>
              <option v-for="u in filterOptions.users ?? []" :key="u.value" :value="u.value">
                {{ u.label }}
              </option>
            </select>
          </div>
        </div>

        <!-- Filter Aktivitas User (khusus laporan Kinerja User) -->
        <div v-if="activeReport.hasUserActionFilter" class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Kriteria
          </label>
          <div class="md:col-span-4">
            <select
              v-model="userAction"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">--- Semua ---</option>
              <option value="0">{{ activeReport.userActionLabels?.create ?? 'Cantuman Dibuat' }}</option>
              <option value="1">{{ activeReport.userActionLabels?.update ?? 'Cantuman Dimutakhirkan' }}</option>
              <option value="2">{{ activeReport.userActionLabels?.delete ?? 'Cantuman Dihapus' }}</option>
            </select>
          </div>
        </div>

        <!-- Kriteria Dinamis (+/-) -->
        <div v-if="activeReport.criteria.length > 0" class="grid grid-cols-1 items-start gap-2 md:grid-cols-12">
          <label class="pt-2 text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Kriteria
          </label>
          <div class="space-y-2 md:col-span-10">
            <div v-for="(row, idx) in criteriaRows" :key="idx" class="flex flex-wrap items-center gap-2">
              <template v-if="!activeReport.singleCriteria">
                <button
                  v-if="idx === 0"
                  type="button"
                  title="Tambah Kriteria"
                  class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-40"
                  :disabled="criteriaRows.length >= 4"
                  @click="addCriteriaRow"
                >
                  <Plus class="h-4 w-4" />
                </button>
                <button
                  v-else
                  type="button"
                  title="Hapus Kriteria"
                  class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-600 text-white hover:bg-rose-700"
                  @click="removeCriteriaRow(idx)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </template>

              <select
                v-model="row.key"
                class="min-w-[200px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                @change="row.value = ''; row.value_to = ''"
              >
                <option value="">-- Semua Kriteria --</option>
                <option v-for="c in activeReport.criteria" :key="c.key" :value="c.key">
                  {{ c.label }}
                </option>
              </select>

              <!-- Dynamic Input Value -->
              <template v-if="row.key && getCriteriaDef(row.key)">
                <select
                  v-if="getCriteriaDef(row.key)!.type === 'select'"
                  v-model="row.value"
                  class="min-w-[220px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                >
                  <option value="">-- Pilih {{ getCriteriaDef(row.key)!.label }} --</option>
                  <option
                    v-for="opt in filterOptions[getCriteriaDef(row.key)!.optionSource ?? ''] ?? []"
                    :key="opt.value"
                    :value="opt.value"
                  >
                    {{ opt.label }}
                  </option>
                </select>

                <template v-else-if="getCriteriaDef(row.key)!.type === 'range_number'">
                  <input
                    v-model="row.value"
                    type="text"
                    placeholder="Dari..."
                    class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  />
                  <span class="text-xs text-slate-500">s/d</span>
                  <input
                    v-model="row.value_to"
                    type="text"
                    placeholder="Sampai..."
                    class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  />
                </template>

                <template v-else-if="getCriteriaDef(row.key)!.type === 'call_number'">
                  <select
                    v-model="row.operator"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950"
                  >
                    <option value="dimulai_dengan">Dimulai dengan</option>
                    <option value="tepat">Tepat</option>
                    <option value="diakhiri_dengan">Diakhiri dengan</option>
                    <option value="salah_satu_isi">Mengandung</option>
                  </select>
                  <input
                    v-model="row.value"
                    type="text"
                    placeholder="Masukkan nomor panggil..."
                    class="min-w-[180px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  />
                </template>

                <input
                  v-else
                  v-model="row.value"
                  type="text"
                  :placeholder="`Masukkan ${getCriteriaDef(row.key)!.label.toLowerCase()}...`"
                  class="min-w-[220px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                />
              </template>
            </div>
          </div>
        </div>

        <!-- Flag Checkboxes khusus -->
        <div v-if="activeReport.flags && activeReport.flags.length > 0" class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Filter Status
          </label>
          <div class="flex flex-wrap gap-4 md:col-span-10">
            <label v-for="fl in activeReport.flags" :key="fl.key" class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
              <input v-model="flagValues[fl.key]" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
              {{ fl.label }}
            </label>
          </div>
        </div>

        <!-- Kop (Ya / Tidak) -->
        <div class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:col-span-2">
            Kop
          </label>
          <div class="md:col-span-10">
            <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
              <input v-model="showKop" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
              Ya / Tampilkan Kop Resmi Perpustakaan
            </label>
          </div>
        </div>

        <!-- Tombol Aksi (Tampilkan Frekuensi, Tampilkan Detail Data, Export, Reset Kriteria) -->
        <div class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 md:grid-cols-12">
          <div class="flex flex-wrap items-center gap-2 md:col-span-10 md:col-start-3">
            <button
              v-if="activeReport.modes.includes('frequency')"
              type="button"
              class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#006B2E]"
              @click="runWithMode('frequency')"
            >
              Tampilkan Frekuensi
            </button>
            <button
              v-if="showDetailButton"
              type="button"
              class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#006B2E]"
              @click="runWithMode('detail')"
            >
              Tampilkan Detail Data
            </button>

            <!-- Dropdown Export (tampil setelah laporan ditampilkan) -->
            <div v-if="hasRun && reportQuery.data.value" class="relative">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                @click="showExportMenu = !showExportMenu"
              >
                <Download class="h-3.5 w-3.5" />
                Export
                <ChevronDown class="h-3.5 w-3.5" />
              </button>
              <div
                v-if="showExportMenu"
                class="absolute left-0 z-20 mt-1 w-48 rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-900"
              >
                <button
                  type="button"
                  class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                  @click="exportData('excel')"
                >
                  <FileSpreadsheet class="h-3.5 w-3.5 text-emerald-600" />
                  Export Excel (.xls)
                </button>
                <button
                  type="button"
                  class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                  @click="exportData('csv')"
                >
                  <Download class="h-3.5 w-3.5 text-[#008037]" />
                  Export CSV (.csv)
                </button>
                <button
                  type="button"
                  class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                  @click="printReport"
                >
                  <Printer class="h-3.5 w-3.5 text-slate-600" />
                  Cetak / Simpan PDF
                </button>
              </div>
            </div>

            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-amber-600"
              @click="resetAll"
            >
              <RotateCcw class="h-3.5 w-3.5" />
              Reset Kriteria
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Hasil Laporan -->
    <ReportResultTable
      v-if="hasRun"
      :title="reportQuery.data.value?.data.title ?? activeReport.label"
      :period-label="periodLabel"
      :show-kop="showKop"
      :mode="activeMode"
      :columns="reportQuery.data.value?.data.columns ?? []"
      :rows="reportQuery.data.value?.data.rows ?? []"
      :totals="reportQuery.data.value?.data.totals"
      :meta="reportQuery.data.value?.data.meta ?? { current_page: 1, per_page: 10, total: 0, last_page: 1 }"
      :is-loading="reportQuery.isFetching.value"
      @page-change="onPageChange"
    />
  </div>
</template>
