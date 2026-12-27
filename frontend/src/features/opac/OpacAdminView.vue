<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import { ChevronDown, Download, FileSpreadsheet, RotateCcw } from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { parity100Service } from '@/services/parity100Service'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

type OpacTab = 'published' | 'simple' | 'advanced' | 'browse'

const route = useRoute()
const activeTab = computed<OpacTab>(() => {
  const t = String(route.query.tab ?? 'published')
  if (t === 'simple' || t === 'advanced' || t === 'browse') return t
  if (t === 'history') return 'simple'
  return 'published'
})

const publishedPage = ref(1)
const copiedOai = ref(false)
const showExportMenu = ref(false)

// History filter & pagination state
const historyPage = ref(1)
const historyPerPage = ref(10)
const filters = ref({
  waktu: '',
  user_id: '',
  ip: '',
  keyword: '',
  bahasa: '',
  bentuk_karya: '',
  target_pembaca: '',
  jenis_bahan: '',
})

const modeMap: Record<'simple' | 'advanced' | 'browse', string> = {
  simple: 'SIMPLE',
  advanced: 'ADVANCED',
  browse: 'BROWSE',
}

const historyTitle = computed(() => {
  if (activeTab.value === 'advanced') return 'Histori Pencarian Lanjut'
  if (activeTab.value === 'browse') return 'Histori Pencarian Telusur'
  return 'Histori Pencarian Sederhana'
})

watch(activeTab, () => {
  historyPage.value = 1
  showExportMenu.value = false
  resetHistoryFilters()
})

function resetHistoryFilters() {
  filters.value = {
    waktu: '',
    user_id: '',
    ip: '',
    keyword: '',
    bahasa: '',
    bentuk_karya: '',
    target_pembaca: '',
    jenis_bahan: '',
  }
  historyPage.value = 1
}

function onFilterChange() {
  historyPage.value = 1
}

const oaiEndpointUrl = computed(() => {
  const apiBase = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v2').replace(/\/api\/v2\/?$/, '')
  return `${apiBase}/oai`
})

async function copyOaiUrl(): Promise<void> {
  try {
    await navigator.clipboard.writeText(oaiEndpointUrl.value)
    copiedOai.value = true
    window.setTimeout(() => {
      copiedOai.value = false
    }, 2000)
  } catch {
    // Ignore clipboard error
  }
}

const publishedQuery = useQuery({
  queryKey: computed(() => ['opac-published-catalogs', publishedPage.value]),
  queryFn: () => catalogService.list({ workflow_status: 'SIAP_LAYAN', page: publishedPage.value }),
  enabled: computed(() => activeTab.value === 'published'),
})

const historyParams = computed(() => {
  const tab = activeTab.value === 'published' ? 'simple' : activeTab.value
  return {
    channel: 'OPAC',
    mode: modeMap[tab],
    page: historyPage.value,
    per_page: historyPerPage.value,
    waktu: filters.value.waktu || undefined,
    user_id: filters.value.user_id.trim() || undefined,
    ip: filters.value.ip.trim() || undefined,
    keyword: filters.value.keyword.trim() || undefined,
    bahasa: tab === 'advanced' ? filters.value.bahasa.trim() || undefined : undefined,
    bentuk_karya: tab === 'advanced' ? filters.value.bentuk_karya.trim() || undefined : undefined,
    target_pembaca: tab === 'advanced' ? filters.value.target_pembaca.trim() || undefined : undefined,
    jenis_bahan: filters.value.jenis_bahan.trim() || undefined,
  }
})

const historyQuery = useQuery({
  queryKey: computed(() => ['opac-search-history', historyParams.value]),
  queryFn: () => parity100Service.listSearchHistories(historyParams.value),
  enabled: computed(() => activeTab.value !== 'published'),
})

const historyItems = computed(() => historyQuery.data.value?.data ?? [])
const historyMeta = computed(() => {
  const meta = historyQuery.data.value?.meta
  return {
    page: meta?.page ?? historyPage.value,
    perPage: meta?.per_page ?? historyPerPage.value,
    total: meta?.total ?? historyItems.value.length,
    totalPages: meta?.total_pages ?? 1,
  }
})

async function exportHistory(format: 'csv' | 'excel') {
  showExportMenu.value = false
  const res = await parity100Service.listSearchHistories({ ...historyParams.value, all: true, page: 1 })
  const rows = res.data ?? []
  if (rows.length === 0) return

  const isAdvanced = activeTab.value === 'advanced'
  const headers = isAdvanced
    ? ['No', 'Waktu', 'User ID', 'IP', 'Keyword', 'Bahasa', 'Bentuk Karya', 'Target Pembaca', 'Jenis Bahan']
    : ['No', 'Waktu', 'User ID', 'IP', 'Keyword', 'Jenis Bahan']

  const mapped = rows.map((h, i) =>
    isAdvanced
      ? [
          String(i + 1),
          h.searched_at ?? '-',
          h.user_id ?? 'Guest',
          h.ip_address ?? '-',
          h.query_text,
          h.bahasa ?? '-',
          h.bentuk_karya ?? '-',
          h.target_pembaca ?? '-',
          h.jenis_bahan ?? 'Semua Jenis Bahan',
        ]
      : [
          String(i + 1),
          h.searched_at ?? '-',
          h.user_id ?? 'Guest',
          h.ip_address ?? '-',
          h.query_text,
          h.jenis_bahan ?? 'Semua Jenis Bahan',
        ]
  )

  if (format === 'csv') {
    const lines = [
      headers.map((h) => `"${h}"`).join(','),
      ...mapped.map((r) => r.map((v) => `"${v.replace(/"/g, '""')}"`).join(',')),
    ]
    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
    triggerDownload(blob, `histori-opac-${activeTab.value}.csv`)
    return
  }

  const ths = headers.map((h) => `<th>${h}</th>`).join('')
  const trs = mapped.map((r) => `<tr>${r.map((v) => `<td>${v}</td>`).join('')}</tr>`).join('')
  const html = `<html><head><meta charset="UTF-8" /></head><body><h3>${historyTitle.value}</h3><table border="1"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></body></html>`
  const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8;' })
  triggerDownload(blob, `histori-opac-${activeTab.value}.xls`)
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
        <h1 class="text-xl font-semibold tracking-tight">
          {{ activeTab === 'published' ? 'OPAC — Koleksi Tayang' : historyTitle }}
        </h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          {{
            activeTab === 'published'
              ? 'Pantau katalog yang tayang ke publik serta endpoint OAI-PMH 2.0.'
              : 'Daftar riwayat pencarian pemustaka pada OPAC dengan filter per kolom, export, dan reset.'
          }}
        </p>
      </div>
      <RouterLink
        to="/backoffice/catalogs"
        class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
      >
        Kelola di Katalog
      </RouterLink>
    </div>

    <!-- Endpoint OAI-PMH 2.0 (tampil pada tab Koleksi Tayang OPAC) -->
    <div
      v-if="activeTab === 'published'"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#B3DFC5]/80 bg-[#E6F4EC]/70 px-4 py-3 text-[13px] dark:border-blue-900/60 dark:bg-blue-950/30"
    >
      <div class="min-w-0">
        <p class="font-medium text-slate-900 dark:text-white">
          OAI-PMH 2.0 Data Provider (Indonesia OneSearch / Perpusnas)
        </p>
        <p class="mt-0.5 truncate font-mono text-xs text-slate-600 dark:text-slate-300">
          {{ oaiEndpointUrl }}?verb=Identify
        </p>
      </div>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-[#B3DFC5] bg-white px-3 py-1.5 text-xs font-medium text-[#008037] transition hover:bg-[#E6F4EC] dark:border-blue-800 dark:bg-slate-900 dark:text-emerald-400"
          @click="copyOaiUrl"
        >
          {{ copiedOai ? 'Tersalin' : 'Salin URL OAI' }}
        </button>
        <a
          :href="`${oaiEndpointUrl}?verb=Identify`"
          target="_blank"
          rel="noopener noreferrer"
          class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#006B2E]"
        >
          Uji Identify
        </a>
      </div>
    </div>

    <!-- Tab 1: Koleksi Tayang OPAC -->
    <section
      v-if="activeTab === 'published'"
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <div tabindex="0" role="region" aria-label="Koleksi Tayang OPAC" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">BIBID &amp; Judul</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Subjek / Call Number</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Eksemplar</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in publishedQuery.data.value?.data ?? []" :key="c.id">
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ c.title }}</p>
                <p class="text-xs text-slate-500"><code>{{ c.bibid }}</code> • {{ c.author ?? '-' }}</p>
              </td>
              <td class="px-4 py-2.5">
                <p>{{ c.subject ?? '-' }}</p>
                <p class="font-mono text-xs text-slate-500">{{ c.call_number ?? '-' }}</p>
              </td>
              <td class="px-4 py-2.5 tabular-nums">{{ c.collections_count }} eks</td>
              <td class="px-4 py-2.5">
                <StatusBadge variant="success" label="Tayang OPAC" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="publishedQuery.data.value"
        :page="publishedPage"
        :per-page="publishedQuery.data.value.meta.per_page"
        :total="publishedQuery.data.value.meta.total"
        :total-pages="publishedQuery.data.value.meta.total_pages"
        @update:page="publishedPage = $event"
      />
    </section>

    <!-- Tab 2/3/4: Histori Pencarian (Sederhana / Lanjut / Telusur) sesuai inlislite3 -->
    <section
      v-else
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <!-- Toolbar (Tampilkan, Export, Reset List) -->
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
        <div class="flex items-center gap-2 text-xs">
          <label class="font-medium text-slate-600 dark:text-slate-300">Tampilkan :</label>
          <select
            v-model.number="historyPerPage"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            @change="historyPage = 1"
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
              <button
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                @click="exportHistory('excel')"
              >
                <FileSpreadsheet class="h-3.5 w-3.5 text-emerald-600" />
                Excel (.xls)
              </button>
              <button
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                @click="exportHistory('csv')"
              >
                <Download class="h-3.5 w-3.5 text-[#008037]" />
                CSV (.csv)
              </button>
            </div>
          </div>

          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#0284C7] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#0369A1]"
            @click="resetHistoryFilters"
          >
            <RotateCcw class="h-3.5 w-3.5" />
            Reset List
          </button>
        </div>
      </div>

      <div tabindex="0" role="region" :aria-label="historyTitle" class="table-region overflow-x-auto">
        <table class="min-w-full text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
            <tr>
              <th scope="col" class="w-12 px-3 py-2.5 font-semibold">#</th>
              <th scope="col" class="px-3 py-2.5 font-semibold">Waktu</th>
              <th scope="col" class="px-3 py-2.5 font-semibold">User ID</th>
              <th scope="col" class="px-3 py-2.5 font-semibold">IP</th>
              <th scope="col" class="px-3 py-2.5 font-semibold">Keyword</th>
              <template v-if="activeTab === 'advanced'">
                <th scope="col" class="px-3 py-2.5 font-semibold">Bahasa</th>
                <th scope="col" class="px-3 py-2.5 font-semibold">Bentuk Karya</th>
                <th scope="col" class="px-3 py-2.5 font-semibold">Target Pembaca</th>
              </template>
              <th scope="col" class="px-3 py-2.5 font-semibold">Jenis Bahan</th>
            </tr>
            <!-- Inline Column Filters (seperti GridView Kartik inlislite3) -->
            <tr class="border-t border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
              <th class="px-3 py-1.5"></th>
              <th class="px-3 py-1.5">
                <input
                  v-model="filters.waktu"
                  type="date"
                  class="w-full min-w-[130px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  @change="onFilterChange"
                />
              </th>
              <th class="px-3 py-1.5">
                <input
                  v-model="filters.user_id"
                  type="text"
                  placeholder="Filter user..."
                  class="w-full min-w-[90px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  @input="onFilterChange"
                />
              </th>
              <th class="px-3 py-1.5">
                <input
                  v-model="filters.ip"
                  type="text"
                  placeholder="Filter IP..."
                  class="w-full min-w-[100px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  @input="onFilterChange"
                />
              </th>
              <th class="px-3 py-1.5">
                <input
                  v-model="filters.keyword"
                  type="text"
                  placeholder="Filter keyword..."
                  class="w-full min-w-[140px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  @input="onFilterChange"
                />
              </th>
              <template v-if="activeTab === 'advanced'">
                <th class="px-3 py-1.5">
                  <input
                    v-model="filters.bahasa"
                    type="text"
                    placeholder="Bahasa..."
                    class="w-full min-w-[90px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                    @input="onFilterChange"
                  />
                </th>
                <th class="px-3 py-1.5">
                  <input
                    v-model="filters.bentuk_karya"
                    type="text"
                    placeholder="Bentuk karya..."
                    class="w-full min-w-[100px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                    @input="onFilterChange"
                  />
                </th>
                <th class="px-3 py-1.5">
                  <input
                    v-model="filters.target_pembaca"
                    type="text"
                    placeholder="Target..."
                    class="w-full min-w-[90px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                    @input="onFilterChange"
                  />
                </th>
              </template>
              <th class="px-3 py-1.5">
                <input
                  v-model="filters.jenis_bahan"
                  type="text"
                  placeholder="Jenis bahan..."
                  class="w-full min-w-[110px] rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-normal normal-case outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  @input="onFilterChange"
                />
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="historyQuery.isFetching.value">
              <td :colspan="activeTab === 'advanced' ? 9 : 6" class="px-4 py-8 text-center text-xs text-slate-500">
                Memuat histori pencarian...
              </td>
            </tr>
            <tr v-else-if="historyItems.length === 0">
              <td :colspan="activeTab === 'advanced' ? 9 : 6" class="px-4 py-8 text-center text-xs text-slate-500">
                Belum ada data histori pencarian yang cocok.
              </td>
            </tr>
            <tr v-for="(h, idx) in historyItems" v-else :key="h.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5 text-xs text-slate-400">
                {{ (historyMeta.page - 1) * historyMeta.perPage + idx + 1 }}
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ h.searched_at ?? '-' }}</td>
              <td class="px-3 py-2.5 text-xs">{{ h.user_id ?? 'Guest' }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">{{ h.ip_address ?? '-' }}</td>
              <td class="px-3 py-2.5 font-medium">
                <RouterLink
                  :to="h.search_url || `/opac?q=${encodeURIComponent(h.query_text)}`"
                  class="text-[#008037] hover:underline"
                >
                  {{ h.query_text }}
                </RouterLink>
              </td>
              <template v-if="activeTab === 'advanced'">
                <td class="px-3 py-2.5 text-xs">{{ h.bahasa ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ h.bentuk_karya ?? '-' }}</td>
                <td class="px-3 py-2.5 text-xs">{{ h.target_pembaca ?? '-' }}</td>
              </template>
              <td class="px-3 py-2.5 text-xs">{{ h.jenis_bahan ?? 'Semua Jenis Bahan' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="historyMeta.page"
        :per-page="historyMeta.perPage"
        :total="historyMeta.total"
        :total-pages="historyMeta.totalPages"
        @update:page="historyPage = $event"
      />
    </section>
  </div>
</template>
