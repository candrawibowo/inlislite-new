<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import { isAccessibleFileUrl } from '@/utils/fileUrl'
import {
  ArrowLeft,
  ChevronDown,
  ChevronUp,
  Download,
  ExternalLink,
  FileText,
  FolderSearch,
  Plus,
  RotateCcw,
  Search,
  SlidersHorizontal,
  Trash2,
} from 'lucide-vue-next'
import {
  browseDigitalCollection,
  fetchDigitalCollectionHome,
  searchDigitalCollection,
  type DigitalCatalogSummary,
  type DigitalCollectionHome,
  type DigitalCollectionSearchResponse,
  type DigitalFacetGroup,
} from '@/services/publicDigitalCollectionService'
import { ApiClientError } from '@/services/apiClient'
import defaultThumb from '@/assets/book-cover-thumb.webp'

type MainMode = 'cari' | 'browse'
const mainMode = ref<MainMode>('cari')
const showAdvanced = ref(false)

const loadingHome = ref(true)
const homeData = ref<DigitalCollectionHome>({
  formats: [],
  latest: [],
  popular: [],
  featured: [],
})

const searchForm = reactive({
  q: '',
  ruas: 'Judul',
  format: 'Semua Format File',
  language: 'Semua Bahasa',
})

interface AdvancedCriterion {
  op: 'dan' | 'atau' | 'selain'
  q: string
  ruas: string
  match: 'di dalam' | 'di awal' | 'di akhir'
}

const advancedCriteria = ref<AdvancedCriterion[]>([
  { op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' },
])

const activeFacets = reactive({
  fAuthor: '',
  fPublisher: '',
  fPublishLoc: '',
  fPublishYear: '',
  fSubject: '',
  fBahasa: '',
})

const hasSearched = ref(false)
const searching = ref(false)
const searchError = ref('')
const searchResult = ref<DigitalCollectionSearchResponse | null>(null)
const currentPage = ref(1)
const expandedFiles = ref<Record<number, boolean>>({})

const browseTag = ref('Author')
const browsePrefix = ref('')
const browseLoading = ref(false)
const browseItems = ref<DigitalFacetGroup[]>([])

const ruasOptions = [
  'Judul',
  'Pengarang',
  'Penerbitan',
  'Subyek',
  'Nomor Panggil',
  'ISBN',
  'ISSN',
  'Sembarang',
]

const browseTags = [
  { key: 'Author', label: 'Pengarang' },
  { key: 'Subject', label: 'Subyek' },
  { key: 'Publisher', label: 'Penerbit' },
  { key: 'PublishLocation', label: 'Tempat Terbit' },
  { key: 'PublishYear', label: 'Tahun Terbit' },
]

const activeFacetCount = computed(
  () => Object.values(activeFacets).filter((v) => v !== '').length,
)

function addCriterion() {
  advancedCriteria.value.push({ op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' })
}

function removeCriterion(index: number) {
  if (advancedCriteria.value.length > 1) {
    advancedCriteria.value.splice(index, 1)
  }
}

async function loadHome() {
  loadingHome.value = true
  try {
    const res = await fetchDigitalCollectionHome()
    homeData.value = res.data
  } finally {
    loadingHome.value = false
  }
}

async function runSearch(page = 1) {
  mainMode.value = 'cari'
  hasSearched.value = true
  searching.value = true
  searchError.value = ''
  currentPage.value = page

  try {
    const params: Record<string, string | number | undefined> = {
      page,
      per_page: 10,
      q: searchForm.q.trim() || undefined,
      ruas: searchForm.ruas,
      format: searchForm.format !== 'Semua Format File' ? searchForm.format : undefined,
      language: searchForm.language !== 'Semua Bahasa' ? searchForm.language : undefined,
      ...Object.fromEntries(Object.entries(activeFacets).filter(([, v]) => v !== '')),
    }

    if (showAdvanced.value) {
      const validCriteria = advancedCriteria.value.filter((c) => c.q.trim() !== '')
      if (validCriteria.length > 0) {
        params.criteria = JSON.stringify(validCriteria)
      }
    }

    const res = await searchDigitalCollection(params)
    searchResult.value = res.data
  } catch (err) {
    searchError.value =
      err instanceof ApiClientError ? err.message : 'Gagal memuat hasil pencarian koleksi digital.'
  } finally {
    searching.value = false
  }
}

function applyFacet(key: keyof typeof activeFacets, value: string) {
  activeFacets[key] = activeFacets[key] === value ? '' : value
  runSearch(1)
}

function clearFacets() {
  Object.keys(activeFacets).forEach((k) => {
    activeFacets[k as keyof typeof activeFacets] = ''
  })
  runSearch(1)
}

function resetSearch() {
  searchForm.q = ''
  searchForm.ruas = 'Judul'
  searchForm.format = 'Semua Format File'
  searchForm.language = 'Semua Bahasa'
  advancedCriteria.value = [{ op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' }]
  clearFacets()
  hasSearched.value = false
  searchResult.value = null
}

function toggleFiles(catalogId: number) {
  expandedFiles.value[catalogId] = !expandedFiles.value[catalogId]
}

async function loadBrowse(tag = browseTag.value) {
  browseTag.value = tag
  browseLoading.value = true
  try {
    const res = await browseDigitalCollection(tag, browsePrefix.value.trim())
    browseItems.value = res.data.items
  } finally {
    browseLoading.value = false
  }
}

function openBrowseItem(label: string) {
  Object.keys(activeFacets).forEach((k) => {
    activeFacets[k as keyof typeof activeFacets] = ''
  })
  const map: Record<string, keyof typeof activeFacets> = {
    Author: 'fAuthor',
    Subject: 'fSubject',
    Publisher: 'fPublisher',
    PublishLocation: 'fPublishLoc',
    PublishYear: 'fPublishYear',
  }
  const facetKey = map[browseTag.value]
  if (facetKey) {
    activeFacets[facetKey] = label
  }
  runSearch(1)
}

function formatBytes(bytes: number | null): string {
  if (!bytes) return '-'
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / 1048576).toFixed(1)} MB`
}

function resolveCover(item: DigitalCatalogSummary): string {
  return item.cover_url || defaultThumb
}

onMounted(loadHome)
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
            <p class="text-sm font-semibold leading-tight">Layanan Koleksi Digital</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <RouterLink
            to="/opac"
            class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 sm:inline-flex dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            OPAC
          </RouterLink>
          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Portal
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
      <!-- Search & Browse Card -->
      <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-slate-900">
        <!-- Tab Cari / Browse -->
        <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-3 dark:border-slate-800">
          <div class="flex gap-2">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition"
              :class="mainMode === 'cari'
                ? 'bg-[#008037] text-white'
                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
              @click="mainMode = 'cari'"
            >
              <Search class="h-3.5 w-3.5" aria-hidden="true" />
              Cari Koleksi Digital
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition"
              :class="mainMode === 'browse'
                ? 'bg-[#008037] text-white'
                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
              @click="mainMode = 'browse'; loadBrowse()"
            >
              <FolderSearch class="h-3.5 w-3.5" aria-hidden="true" />
              Browse
            </button>
          </div>

          <button
            v-if="mainMode === 'cari'"
            type="button"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#008037] hover:underline"
            @click="showAdvanced = !showAdvanced"
          >
            <SlidersHorizontal class="h-3.5 w-3.5" aria-hidden="true" />
            {{ showAdvanced ? 'Tutup Pencarian Lanjutan' : 'Pencarian Lanjutan' }}
          </button>
        </div>

        <!-- Form Pencarian Sederhana & Lanjutan -->
        <form v-if="mainMode === 'cari'" class="mt-4 space-y-4" @submit.prevent="runSearch(1)">
          <div class="grid gap-3 sm:grid-cols-[1fr_170px_190px_auto]">
            <input
              v-model="searchForm.q"
              type="text"
              placeholder="Kata kunci judul, pengarang, subjek, ISBN..."
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
            <select
              v-model="searchForm.ruas"
              class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-medium outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option v-for="r in ruasOptions" :key="r" :value="r">{{ r }}</option>
            </select>
            <select
              v-model="searchForm.format"
              class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-medium outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="Semua Format File">Semua Format File</option>
              <option v-for="f in homeData.formats" :key="f" :value="f">{{ f }}</option>
            </select>
            <button
              type="submit"
              :disabled="searching"
              class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
            >
              <Search class="h-4 w-4" aria-hidden="true" />
              {{ searching ? 'Mencari...' : 'Cari' }}
            </button>
          </div>

          <!-- Kriteria Pencarian Lanjutan -->
          <div v-if="showAdvanced" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Kriteria Pencarian Lanjutan</p>
              <button
                type="button"
                class="inline-flex items-center gap-1 rounded-lg bg-[#E6F4EC] px-2.5 py-1 text-[11px] font-semibold text-[#008037] hover:bg-[#B3DFC5]/60 dark:bg-[#008037]/20 dark:text-emerald-300"
                @click="addCriterion"
              >
                <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                Tambah Kriteria
              </button>
            </div>

            <div
              v-for="(row, idx) in advancedCriteria"
              :key="idx"
              class="grid gap-2 sm:grid-cols-[100px_1fr_130px_150px_auto]"
            >
              <select
                v-if="idx > 0"
                v-model="row.op"
                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
              >
                <option value="dan">dan</option>
                <option value="atau">atau</option>
                <option value="selain">selain</option>
              </select>
              <span v-else class="flex items-center text-xs font-medium text-slate-400">Kriteria 1</span>

              <input
                v-model="row.q"
                type="text"
                placeholder="Kata kunci..."
                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
              />
              <select
                v-model="row.match"
                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
              >
                <option value="di dalam">di dalam</option>
                <option value="di awal">di awal</option>
                <option value="di akhir">di akhir</option>
              </select>
              <select
                v-model="row.ruas"
                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
              >
                <option v-for="r in ruasOptions" :key="r" :value="r">{{ r }}</option>
              </select>
              <button
                v-if="advancedCriteria.length > 1"
                type="button"
                class="rounded-xl border border-rose-200 p-2 text-rose-600 hover:bg-rose-50 dark:border-rose-500/30"
                @click="removeCriterion(idx)"
              >
                <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
              </button>
            </div>
          </div>

          <div v-if="hasSearched" class="flex items-center justify-end">
            <button
              type="button"
              class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400"
              @click="resetSearch"
            >
              <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
              Reset Pencarian
            </button>
          </div>
        </form>

        <!-- Panel Browse -->
        <div v-else class="mt-4 space-y-4">
          <div class="flex flex-wrap items-center gap-2">
            <button
              v-for="t in browseTags"
              :key="t.key"
              type="button"
              class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition"
              :class="browseTag === t.key
                ? 'bg-[#008037] text-white'
                : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
              @click="loadBrowse(t.key)"
            >
              {{ t.label }}
            </button>
            <input
              v-model="browsePrefix"
              type="text"
              placeholder="Filter awalan..."
              class="ml-auto rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @keyup.enter="loadBrowse()"
            />
          </div>

          <div
            v-if="browseLoading"
            role="status"
            aria-busy="true"
            aria-label="Memuat daftar browse"
            class="grid gap-2 sm:grid-cols-3"
          >
            <div
              v-for="n in 9"
              :key="`browse-skel-${n}`"
              class="flex animate-pulse items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 dark:border-slate-800"
            >
              <div class="h-3 w-2/3 rounded bg-slate-200 dark:bg-slate-800"></div>
              <div class="h-4 w-8 rounded-full bg-slate-200 dark:bg-slate-800"></div>
            </div>
            <span class="sr-only">Memuat daftar browse...</span>
          </div>
          <div v-else-if="browseItems.length === 0" class="py-8 text-center text-xs text-slate-500">
            Tidak ada data untuk kategori ini.
          </div>
          <div v-else class="grid gap-2 sm:grid-cols-3">
            <button
              v-for="item in browseItems"
              :key="item.label"
              type="button"
              class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-left text-xs transition hover:border-[#B3DFC5] hover:bg-[#E6F4EC]/50 dark:border-slate-800 dark:hover:bg-slate-800"
              @click="openBrowseItem(item.label)"
            >
              <span class="truncate font-medium">{{ item.label }}</span>
              <span class="ml-2 shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                {{ item.total }}
              </span>
            </button>
          </div>
        </div>
      </section>

      <!-- HASIL PENCARIAN + FACET -->
      <section v-if="hasSearched && mainMode === 'cari'" class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
        <!-- Sidebar Facet "Lebih Spesifik" -->
        <aside class="space-y-4">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 pb-2.5 dark:border-slate-800">
              <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Lebih Spesifik</h2>
              <button
                v-if="activeFacetCount > 0"
                type="button"
                class="text-[11px] font-semibold text-rose-600 hover:underline"
                @click="clearFacets"
              >
                Clear ({{ activeFacetCount }})
              </button>
            </div>

            <div
              v-if="searching"
              aria-hidden="true"
              class="mt-3 animate-pulse space-y-4"
            >
              <div v-for="g in 3" :key="`facet-skel-${g}`" class="space-y-2">
                <div class="h-3 w-24 rounded bg-slate-200 dark:bg-slate-800"></div>
                <div v-for="r in 4" :key="`facet-row-${g}-${r}`" class="flex items-center justify-between px-2 py-1">
                  <div class="h-2.5 w-3/4 rounded bg-slate-200 dark:bg-slate-800"></div>
                  <div class="h-2.5 w-6 rounded bg-slate-200 dark:bg-slate-800"></div>
                </div>
              </div>
            </div>

            <div v-else-if="searchResult" class="mt-3 space-y-4 text-xs">
              <div
                v-for="group in [
                  { title: 'Pengarang', key: 'fAuthor' as const, rows: searchResult.facets.authors },
                  { title: 'Penerbit', key: 'fPublisher' as const, rows: searchResult.facets.publishers },
                  { title: 'Lokasi Terbitan', key: 'fPublishLoc' as const, rows: searchResult.facets.publish_locations },
                  { title: 'Tahun Terbit', key: 'fPublishYear' as const, rows: searchResult.facets.publish_years },
                  { title: 'Subyek', key: 'fSubject' as const, rows: searchResult.facets.subjects },
                  { title: 'Bahasa', key: 'fBahasa' as const, rows: searchResult.facets.languages },
                ]"
                :key="group.key"
              >
                <p v-if="group.rows.length > 0" class="font-semibold text-slate-700 dark:text-slate-300">
                  {{ group.title }}
                </p>
                <ul v-if="group.rows.length > 0" class="mt-1.5 space-y-1">
                  <li v-for="r in group.rows.slice(0, 6)" :key="r.label">
                    <button
                      type="button"
                      class="flex w-full items-center justify-between rounded-lg px-2 py-1 text-left transition"
                      :class="activeFacets[group.key] === r.label
                        ? 'bg-[#008037] font-semibold text-white'
                        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800'"
                      @click="applyFacet(group.key, r.label)"
                    >
                      <span class="truncate">{{ r.label }}</span>
                      <span class="ml-2 shrink-0 text-[10px] opacity-80">{{ r.total }}</span>
                    </button>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </aside>

        <!-- Daftar Hasil -->
        <div class="space-y-4">
          <div
            v-if="searchError"
            role="alert"
            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
          >
            {{ searchError }}
          </div>

          <div
            v-if="searching"
            role="status"
            aria-busy="true"
            aria-label="Menelusuri koleksi digital"
            class="space-y-4"
          >
            <div class="h-3 w-52 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
            <div
              v-for="n in 4"
              :key="`result-skel-${n}`"
              class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
              <div class="flex gap-4">
                <div class="h-28 w-20 shrink-0 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                <div class="min-w-0 flex-1 space-y-2.5">
                  <div class="h-4 w-24 rounded-full bg-slate-200 dark:bg-slate-800"></div>
                  <div class="h-4 w-3/4 rounded bg-slate-200 dark:bg-slate-800"></div>
                  <div class="h-3 w-1/2 rounded bg-slate-200 dark:bg-slate-800"></div>
                  <div class="flex gap-2 pt-2">
                    <div class="h-7 w-32 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                    <div class="h-7 w-28 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                  </div>
                </div>
              </div>
            </div>
            <span class="sr-only">Menelusuri koleksi digital...</span>
          </div>

          <div v-else-if="searchResult && searchResult.items.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">
            Data koleksi digital tidak ditemukan.
          </div>

          <template v-else-if="searchResult">
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Menampilkan {{ searchResult.items.length }} dari {{ searchResult.meta.total }} judul koleksi digital
            </p>

            <article
              v-for="item in searchResult.items"
              :key="item.id"
              class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
              <div class="flex gap-4">
                <img
                  :src="resolveCover(item)"
                  :alt="item.title"
                  class="h-28 w-20 shrink-0 rounded-lg border border-slate-200 object-cover dark:border-slate-700"
                />
                <div class="min-w-0 flex-1">
                  <span class="inline-flex rounded-full bg-[#E6F4EC] px-2.5 py-0.5 text-[10px] font-semibold text-[#008037] dark:bg-[#008037]/20 dark:text-emerald-300">
                    {{ item.worksheet_name }}
                  </span>
                  <h3 class="mt-1 text-sm font-semibold">
                    <RouterLink :to="`/opac/${item.id}`" class="hover:text-[#008037] hover:underline">
                      {{ item.title }}
                    </RouterLink>
                  </h3>
                  <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                    Pengarang: {{ item.author || '-' }} • Penerbitan: {{ item.publish_location || '' }} {{ item.publisher || '-' }} {{ item.publish_year || '' }}
                  </p>
                  <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200"
                      @click="toggleFiles(item.id)"
                    >
                      <FileText class="h-3.5 w-3.5 text-[#008037]" aria-hidden="true" />
                      Konten Digital ({{ item.files?.length ?? 0 }})
                      <ChevronUp v-if="expandedFiles[item.id]" class="h-3.5 w-3.5" aria-hidden="true" />
                      <ChevronDown v-else class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                    <RouterLink
                      :to="`/opac/${item.id}`"
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
                    >
                      Detail Katalog
                      <ExternalLink class="h-3 w-3" aria-hidden="true" />
                    </RouterLink>
                  </div>
                </div>
              </div>

              <!-- Daftar Konten Digital Inline -->
              <div
                v-if="expandedFiles[item.id] && item.files && item.files.length > 0"
                class="mt-4 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800"
              >
                <table class="w-full text-left text-xs">
                  <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                    <tr>
                      <th class="px-3 py-2 font-semibold">No</th>
                      <th class="px-3 py-2 font-semibold">Nama File</th>
                      <th class="px-3 py-2 font-semibold">Format File</th>
                      <th class="px-3 py-2 font-semibold">Ukuran</th>
                      <th class="px-3 py-2 font-semibold">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr v-for="(f, fIdx) in item.files" :key="f.id">
                      <td class="px-3 py-2">{{ fIdx + 1 }}</td>
                      <td class="px-3 py-2 font-medium">{{ f.file_name }}</td>
                      <td class="px-3 py-2 font-mono">{{ f.file_type || '-' }}</td>
                      <td class="px-3 py-2">{{ formatBytes(f.file_size) }}</td>
                      <td class="px-3 py-2">
                        <a
                          v-if="isAccessibleFileUrl(f.file_url)"
                          :href="f.file_url"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#006B2E]"
                        >
                          <Download class="h-3 w-3" aria-hidden="true" />
                          Baca / Unduh
                        </a>
                        <span
                          v-else
                          class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400"
                        >
                          Belum tersedia
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </article>

            <!-- Pagination -->
            <div v-if="searchResult.meta.total_pages > 1" class="flex items-center justify-between pt-2 text-xs">
              <span>Halaman {{ searchResult.meta.page }} dari {{ searchResult.meta.total_pages }}</span>
              <div class="flex gap-2">
                <button
                  type="button"
                  :disabled="searchResult.meta.page <= 1"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50 dark:border-slate-700"
                  @click="runSearch(searchResult.meta.page - 1)"
                >
                  Sebelumnya
                </button>
                <button
                  type="button"
                  :disabled="searchResult.meta.page >= searchResult.meta.total_pages"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50 dark:border-slate-700"
                  @click="runSearch(searchResult.meta.page + 1)"
                >
                  Berikutnya
                </button>
              </div>
            </div>
          </template>
        </div>
      </section>

      <!-- HALAMAN AWAL: KOLEKSI TERBARU, POPULER, UNGGULAN -->
      <div v-else-if="mainMode === 'cari'" class="mt-8 space-y-8">
        <div
          v-if="loadingHome"
          role="status"
          aria-busy="true"
          aria-label="Memuat koleksi digital"
          class="space-y-8"
        >
          <section v-for="s in 3" :key="`home-skel-sec-${s}`">
            <div class="h-4 w-48 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 md:grid-cols-5">
              <div
                v-for="c in 5"
                :key="`home-skel-card-${s}-${c}`"
                class="animate-pulse rounded-2xl border border-slate-200 bg-white p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900"
              >
                <div class="h-40 w-full rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                <div class="mt-2.5 space-y-1.5">
                  <div class="h-3 w-full rounded bg-slate-200 dark:bg-slate-800"></div>
                  <div class="h-3 w-4/5 rounded bg-slate-200 dark:bg-slate-800"></div>
                </div>
                <div class="mt-2 h-2.5 w-1/2 rounded bg-slate-200 dark:bg-slate-800"></div>
              </div>
            </div>
          </section>
          <span class="sr-only">Memuat koleksi digital...</span>
        </div>

        <template v-else>
          <section
            v-for="section in [
              { title: 'Koleksi Terbaru', items: homeData.latest },
              { title: 'Koleksi Sering Diunduh / Populer', items: homeData.popular },
              { title: 'Koleksi Unggulan', items: homeData.featured },
            ]"
            :key="section.title"
          >
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
              {{ section.title }}
            </h2>
            <div v-if="section.items.length === 0" class="mt-3 rounded-xl border border-slate-200 bg-white p-6 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
              Belum ada koleksi digital yang dipublikasikan.
            </div>
            <div v-else class="mt-3 grid gap-4 sm:grid-cols-2 md:grid-cols-5">
              <RouterLink
                v-for="book in section.items.slice(0, 5)"
                :key="book.id"
                :to="`/opac/${book.id}`"
                class="group rounded-2xl border border-slate-200 bg-white p-3 shadow-xs transition hover:border-[#B3DFC5] dark:border-slate-800 dark:bg-slate-900"
              >
                <img
                  :src="resolveCover(book)"
                  :alt="book.title"
                  class="h-40 w-full rounded-xl object-cover"
                />
                <p class="mt-2.5 line-clamp-2 text-xs font-semibold group-hover:text-[#008037]">
                  {{ book.title }}
                </p>
                <p class="mt-1 truncate text-[11px] text-slate-500">{{ book.author || '-' }}</p>
              </RouterLink>
            </div>
          </section>
        </template>
      </div>
    </main>
  </div>
</template>
