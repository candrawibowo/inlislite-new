<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import {
  ArrowLeft,
  ExternalLink,
  FolderSearch,
  Plus,
  RefreshCw,
  RotateCcw,
  Search,
  SlidersHorizontal,
  Trash2,
} from 'lucide-vue-next'
import {
  browsePublicArticles,
  searchPublicArticles,
  type PublicArticleItem,
  type PublicArticleSearchResponse,
} from '@/services/publicArticleService'
import type { DigitalFacetGroup } from '@/services/publicDigitalCollectionService'
import { ApiClientError } from '@/services/apiClient'
import defaultThumb from '@/assets/book-cover-thumb-2.webp'

type MainMode = 'cari' | 'browse'
const mainMode = ref<MainMode>('cari')
const showAdvanced = ref(false)

const searchForm = reactive({
  q: '',
  ruas: 'Judul',
  catalog_id: 0,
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
  fSubject: '',
  fPublishYear: '',
  fPublisher: '',
  fPublishLoc: '',
})

const loading = ref(true)
const errorMsg = ref('')
const result = ref<PublicArticleSearchResponse | null>(null)

const browseTag = ref('Author')
const browsePrefix = ref('')
const browseLoading = ref(false)
const browseItems = ref<DigitalFacetGroup[]>([])

const ruasOptions = ['Judul', 'Pengarang', 'Subyek', 'Sembarang']
const browseTags = [
  { key: 'Author', label: 'Pengarang' },
  { key: 'Subject', label: 'Subyek' },
  { key: 'Publisher', label: 'Penerbit' },
  { key: 'PublishLocation', label: 'Tempat Terbit' },
  { key: 'PublishYear', label: 'Tahun Terbit' },
]

const activeFacetCount = computed(
  () => Object.values(activeFacets).filter((v) => v !== '').length + (searchForm.catalog_id > 0 ? 1 : 0),
)

function addCriterion() {
  advancedCriteria.value.push({ op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' })
}

function removeCriterion(index: number) {
  if (advancedCriteria.value.length > 1) {
    advancedCriteria.value.splice(index, 1)
  }
}

async function runSearch(page = 1) {
  mainMode.value = 'cari'
  loading.value = true
  errorMsg.value = ''

  try {
    const params: Record<string, string | number | undefined> = {
      page,
      per_page: 10,
      q: searchForm.q.trim() || undefined,
      ruas: searchForm.ruas,
      catalog_id: searchForm.catalog_id > 0 ? searchForm.catalog_id : undefined,
      ...Object.fromEntries(Object.entries(activeFacets).filter(([, v]) => v !== '')),
    }

    if (showAdvanced.value) {
      const valid = advancedCriteria.value.filter((c) => c.q.trim() !== '')
      if (valid.length > 0) {
        params.criteria = JSON.stringify(valid)
      }
    }

    const res = await searchPublicArticles(params)
    result.value = res.data
  } catch (err) {
    errorMsg.value =
      err instanceof ApiClientError ? err.message : 'Gagal memuat indeks artikel.'
  } finally {
    loading.value = false
  }
}

function applyFacet(key: keyof typeof activeFacets, value: string) {
  activeFacets[key] = activeFacets[key] === value ? '' : value
  runSearch(1)
}

function filterBySourceCatalog(catalogId: number) {
  searchForm.catalog_id = catalogId
  runSearch(1)
}

function clearAllFilters() {
  searchForm.catalog_id = 0
  Object.keys(activeFacets).forEach((k) => {
    activeFacets[k as keyof typeof activeFacets] = ''
  })
  runSearch(1)
}

function resetSearch() {
  searchForm.q = ''
  searchForm.ruas = 'Judul'
  searchForm.catalog_id = 0
  advancedCriteria.value = [{ op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' }]
  Object.keys(activeFacets).forEach((k) => {
    activeFacets[k as keyof typeof activeFacets] = ''
  })
  runSearch(1)
}

async function loadBrowse(tag = browseTag.value) {
  if (tag !== browseTag.value) {
    browsePrefix.value = ''
  }
  browseTag.value = tag
  browseLoading.value = true
  try {
    const res = await browsePublicArticles(tag, browsePrefix.value.trim())
    browseItems.value = res.data.items
  } finally {
    browseLoading.value = false
  }
}

function openBrowseItem(label: string) {
  searchForm.q = ''
  searchForm.catalog_id = 0
  advancedCriteria.value = [{ op: 'dan', q: '', ruas: 'Judul', match: 'di dalam' }]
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

function resolveCover(item: PublicArticleItem): string {
  return item.cover_url || defaultThumb
}

onMounted(() => {
  runSearch(1)
})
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
            <p class="text-sm font-semibold leading-tight">Indeks Artikel</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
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
              Cari Artikel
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

        <form v-if="mainMode === 'cari'" class="mt-4 space-y-4" @submit.prevent="runSearch(1)">
          <div class="grid gap-3 sm:grid-cols-[1fr_180px_auto_auto]">
            <input
              id="article-search-q"
              v-model="searchForm.q"
              name="katakunci"
              type="text"
              placeholder="Kata kunci judul artikel, pengarang, subjek..."
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
            <select
              id="article-search-ruas"
              v-model="searchForm.ruas"
              name="ruas"
              class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-medium outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option v-for="r in ruasOptions" :key="r" :value="r">{{ r }}</option>
            </select>
            <button
              type="submit"
              :disabled="loading"
              class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
            >
              <Search class="h-4 w-4" aria-hidden="true" />
              {{ loading ? 'Mencari...' : 'Cari' }}
            </button>
            <button
              type="button"
              class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="resetSearch"
            >
              <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
              Reset
            </button>
          </div>

          <div v-if="showAdvanced" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Kriteria Pencarian Lanjutan</p>
              <button
                type="button"
                class="inline-flex items-center gap-1 rounded-lg bg-[#E6F4EC] px-2.5 py-1 text-[11px] font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:bg-emerald-500/15 dark:text-emerald-300"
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
                :id="`art-adv-op-${idx}`"
                v-model="row.op"
                :name="`danAtau[${idx}]`"
                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
              >
                <option value="dan">dan</option>
                <option value="atau">atau</option>
                <option value="selain">selain</option>
              </select>
              <span v-else class="flex items-center text-xs font-medium text-slate-400">Kriteria 1</span>

              <input
                :id="`art-adv-q-${idx}`"
                v-model="row.q"
                :name="`katakunci[${idx}]`"
                type="text"
                placeholder="Kata kunci..."
                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
              />
              <select
                :id="`art-adv-match-${idx}`"
                v-model="row.match"
                :name="`jenis[${idx}]`"
                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
              >
                <option value="di dalam">di dalam</option>
                <option value="di awal">di awal</option>
                <option value="di akhir">di akhir</option>
              </select>
              <select
                :id="`art-adv-ruas-${idx}`"
                v-model="row.ruas"
                :name="`tag[${idx}]`"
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
              id="article-browse-prefix"
              v-model="browsePrefix"
              name="prefix"
              type="text"
              placeholder="Filter awalan..."
              class="ml-auto rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @keyup.enter="loadBrowse()"
            />
          </div>

          <div v-if="browseLoading" class="py-8 text-center text-xs text-slate-500">Memuat daftar browse...</div>
          <div v-else-if="browseItems.length === 0" class="py-8 text-center text-xs text-slate-500">
            Tidak ada data untuk kategori ini.
          </div>
          <div v-else class="grid gap-2 sm:grid-cols-3">
            <button
              v-for="item in browseItems"
              :key="item.label"
              type="button"
              class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-left text-xs transition hover:border-blue-300 hover:bg-[#E6F4EC]/40 dark:border-slate-800 dark:hover:bg-slate-800"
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

      <!-- HASIL & FACET -->
      <section v-if="mainMode === 'cari'" class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
        <aside class="space-y-4">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 pb-2.5 dark:border-slate-800">
              <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Lebih Spesifik</h2>
              <button
                v-if="activeFacetCount > 0"
                type="button"
                class="text-[11px] font-semibold text-rose-600 hover:underline"
                @click="clearAllFilters"
              >
                Clear ({{ activeFacetCount }})
              </button>
            </div>

            <div v-if="result" class="mt-3 space-y-4 text-xs">
              <div
                v-for="group in [
                  { title: 'Pengarang', key: 'fAuthor' as const, rows: result.facets.authors },
                  { title: 'Subyek', key: 'fSubject' as const, rows: result.facets.subjects },
                  { title: 'Penerbit', key: 'fPublisher' as const, rows: result.facets.publishers },
                  { title: 'Lokasi Terbitan', key: 'fPublishLoc' as const, rows: result.facets.publish_locations },
                  { title: 'Tahun Terbit', key: 'fPublishYear' as const, rows: result.facets.publish_years },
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

        <div class="space-y-4">
          <div
            v-if="errorMsg"
            role="alert"
            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
          >
            {{ errorMsg }}
          </div>

          <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
            <RefreshCw class="mx-auto h-6 w-6 animate-spin text-[#008037]" aria-hidden="true" />
            <p class="mt-2">Memuat daftar artikel...</p>
          </div>

          <div v-else-if="result && result.items.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">
            Data artikel tidak ditemukan.
          </div>

          <template v-else-if="result">
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Menampilkan {{ result.items.length }} dari {{ result.meta.total }} artikel
            </p>

            <article
              v-for="item in result.items"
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
                  <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span v-if="item.subject" class="rounded-full bg-[#E6F4EC] px-2.5 py-0.5 font-semibold text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300">
                      {{ item.subject }}
                    </span>
                    <span v-if="item.publish_year" class="text-slate-400">Tahun {{ item.publish_year }}</span>
                    <span v-if="item.pages" class="text-slate-400">• Hal. {{ item.pages }}</span>
                  </div>

                  <h3 class="mt-1 text-sm font-semibold">
                    <RouterLink :to="`/artikel/${item.id}`" class="hover:text-[#008037] hover:underline">
                      {{ item.title }}
                    </RouterLink>
                  </h3>

                  <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                    Pengarang: {{ item.author || '-' }}
                  </p>

                  <p v-if="item.catalog_title" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Sumber Artikel:
                    <button
                      type="button"
                      class="font-medium text-[#008037] hover:underline"
                      @click="filterBySourceCatalog(item.catalog_id)"
                    >
                      {{ item.catalog_title }}
                    </button>
                  </p>

                  <p v-if="item.abstract" class="mt-2 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">
                    {{ item.abstract }}
                  </p>

                  <div class="mt-3 flex flex-wrap gap-2">
                    <RouterLink
                      :to="`/artikel/${item.id}`"
                      class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
                    >
                      Lihat Detail Artikel
                    </RouterLink>
                    <RouterLink
                      :to="`/opac/${item.catalog_id}`"
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
                    >
                      Katalog Induk
                      <ExternalLink class="h-3 w-3" aria-hidden="true" />
                    </RouterLink>
                  </div>
                </div>
              </div>
            </article>

            <div v-if="result.meta.total_pages > 1" class="flex items-center justify-between pt-2 text-xs">
              <span>Halaman {{ result.meta.page }} dari {{ result.meta.total_pages }}</span>
              <div class="flex gap-2">
                <button
                  type="button"
                  :disabled="result.meta.page <= 1"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50 dark:border-slate-700"
                  @click="runSearch(result.meta.page - 1)"
                >
                  Sebelumnya
                </button>
                <button
                  type="button"
                  :disabled="result.meta.page >= result.meta.total_pages"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 disabled:opacity-50 dark:border-slate-700"
                  @click="runSearch(result.meta.page + 1)"
                >
                  Berikutnya
                </button>
              </div>
            </div>
          </template>
        </div>
      </section>
    </main>
  </div>
</template>
