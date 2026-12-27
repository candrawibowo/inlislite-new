<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import { ArrowLeft, Bookmark, ChevronLeft, ChevronRight, Moon, Plus, Search, SlidersHorizontal, Sun, Trash2 } from 'lucide-vue-next'
import portalLibraryBg from '@/assets/portal-library-bg.webp'
import { getOpacBookCover } from '@/utils/opacCover'
import { useOpacTampung } from '@/composables/useOpacTampung'
import IopriLogo from '@/components/IopriLogo.vue'
import { publicOpacService, type OpacBrowseTag, type OpacSearchRule } from '@/services/publicOpacService'
import OpacBrowsePanel from './components/OpacBrowsePanel.vue'
import OpacResultsPanel from './components/OpacResultsPanel.vue'

const { tampungList: tampungItems } = useOpacTampung()
const isDark = ref(false)

onMounted(() => {
  isDark.value = localStorage.getItem('inislite_theme') === 'dark'
  document.documentElement.classList.toggle('dark', isDark.value)
})

function toggleTheme(): void {
  isDark.value = !isDark.value
  document.documentElement.classList.toggle('dark', isDark.value)
  localStorage.setItem('inislite_theme', isDark.value ? 'dark' : 'light')
}

// Draft form state
const searchInput = ref('')
const fieldInput = ref('all')
const showSpecific = ref(false)
const yearInput = ref('')
const availableOnlyInput = ref(false)
const sortInput = ref('popular')
const extraRules = ref<OpacSearchRule[]>([])
const activeLandingSection = ref<'latest' | 'browse'>('latest')

// Carousel index for Koleksi Terbaru
const latestIndex = ref(0)

const latestQuery = useQuery({
  queryKey: ['opac-preview-2-latest'],
  queryFn: () => publicOpacService.list({ sort: 'latest', per_page: 6 }),
  staleTime: 120_000,
})

const latestItems = computed(() => (latestQuery.data.value?.data ?? []).slice(0, 5))
const currentLatest = computed(() => latestItems.value[latestIndex.value] ?? null)

function prevLatest(): void {
  if (latestItems.value.length === 0) return
  latestIndex.value = (latestIndex.value - 1 + latestItems.value.length) % latestItems.value.length
}

function nextLatest(): void {
  if (latestItems.value.length === 0) return
  latestIndex.value = (latestIndex.value + 1) % latestItems.value.length
}

// Active query state
const hasSearched = ref(false)
const page = ref(1)
const selectedCategory = ref('')
const activeParams = ref<{
  search: string
  field: string
  year: string
  availableOnly: boolean
  sort: string
  rules: OpacSearchRule[]
  browseTag?: OpacBrowseTag
  browseLabel?: string
}>({
  search: '',
  field: 'all',
  year: '',
  availableOnly: false,
  sort: 'popular',
  rules: [],
})

function addKeywordRule(): void {
  extraRules.value.push({ logic: 'AND', field: 'all', value: '' })
}

function removeKeywordRule(idx: number): void {
  extraRules.value.splice(idx, 1)
}

function submitSearch(): void {
  page.value = 1
  selectedCategory.value = ''
  activeParams.value = {
    search: searchInput.value.trim(),
    field: fieldInput.value,
    year: yearInput.value.trim(),
    availableOnly: availableOnlyInput.value,
    sort: sortInput.value,
    rules: extraRules.value.filter((r) => r.value.trim() !== '').map((r) => ({ ...r, value: r.value.trim() })),
  }
  hasSearched.value = true
}

function handleBrowseSelect(payload: { tag: OpacBrowseTag; label: string }): void {
  page.value = 1
  selectedCategory.value = ''
  activeParams.value = {
    search: '',
    field: 'all',
    year: payload.tag === 'PublishYear' ? payload.label : '',
    availableOnly: false,
    sort: 'title',
    rules: [],
    browseTag: payload.tag,
    browseLabel: payload.label,
  }
  hasSearched.value = true
}

function resetSearch(): void {
  searchInput.value = ''
  fieldInput.value = 'all'
  yearInput.value = ''
  availableOnlyInput.value = false
  sortInput.value = 'popular'
  extraRules.value = []
  selectedCategory.value = ''
  page.value = 1
  hasSearched.value = false
}

const activeFilterLabel = computed(() => {
  if (activeParams.value.browseLabel) {
    const tagNames: Record<OpacBrowseTag, string> = {
      Author: 'Pengarang',
      Subject: 'Subyek',
      Publisher: 'Penerbit',
      PublishLocation: 'Tempat Terbit',
      PublishYear: 'Tahun Terbit',
      Alphabetical: 'Abjad',
    }
    return `${tagNames[activeParams.value.browseTag!]}: ${activeParams.value.browseLabel}`
  }
  if (activeParams.value.search) return `"${activeParams.value.search}"`
  if (activeParams.value.rules.length > 0) return `${activeParams.value.rules.length} kriteria spesifik`
  return 'Semua Koleksi'
})

const resultsQuery = useQuery({
  queryKey: computed(() => ['opac-preview-2', hasSearched.value, page.value, selectedCategory.value, activeParams.value]),
  enabled: computed(() => hasSearched.value),
  queryFn: () =>
    publicOpacService.list({
      page: page.value,
      search: activeParams.value.search || undefined,
      field: activeParams.value.field,
      category: selectedCategory.value || undefined,
      year: activeParams.value.year || undefined,
      author: activeParams.value.browseTag === 'Author' ? activeParams.value.browseLabel : undefined,
      subject: activeParams.value.browseTag === 'Subject' ? activeParams.value.browseLabel : undefined,
      publisher: activeParams.value.browseTag === 'Publisher' ? activeParams.value.browseLabel : undefined,
      publish_location: activeParams.value.browseTag === 'PublishLocation' ? activeParams.value.browseLabel : undefined,
      alpha: activeParams.value.browseTag === 'Alphabetical' ? activeParams.value.browseLabel : undefined,
      rules: activeParams.value.rules.length > 0 ? activeParams.value.rules : undefined,
      available_only: activeParams.value.availableOnly,
      sort: activeParams.value.sort,
    }),
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Top Header ala Portal Institusional (Referensi Desain 2) -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-2.5 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="sm" class="transition-transform group-hover:scale-105" />
          <div class="min-w-0 leading-tight">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
              Iopri Library
            </p>
            <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">
              Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-4">
          <!-- Menu Navigasi Horizontal di Pojok Kanan -->
          <nav class="hidden items-center gap-5 text-xs font-medium md:flex">
            <button
              type="button"
              class="border-b-2 py-4 transition"
              :class="!hasSearched && activeLandingSection === 'latest' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300'"
              @click="resetSearch(); activeLandingSection = 'latest'"
            >
              Beranda
            </button>
            <button
              type="button"
              class="border-b-2 py-4 transition"
              :class="!hasSearched && activeLandingSection === 'browse' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300'"
              @click="resetSearch(); activeLandingSection = 'browse'"
            >
              Browse Katalog
            </button>
            <RouterLink to="/" class="text-slate-600 hover:text-slate-900 dark:text-slate-300">
              Portal Layanan
            </RouterLink>
          </nav>

          <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
              <Bookmark class="h-3.5 w-3.5 text-[#008037]" aria-hidden="true" />
              <span>Tampung ({{ tampungItems.length }})</span>
            </span>
            <RouterLink
              to="/"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 md:hidden dark:border-slate-700 dark:text-slate-200"
            >
              <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
              <span>Portal</span>
            </RouterLink>
            <button
              type="button"
              class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
              :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
              @click="toggleTheme"
            >
              <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
              <Moon v-else class="h-4 w-4" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero Banner + Search + Koleksi Terbaru Carousel (jika belum mencari) -->
    <section class="relative overflow-hidden bg-gradient-to-br from-[#005223] via-[#008037] to-[#0B9A49] text-white">
      <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-20"
        :style="{ backgroundImage: `url(${portalLibraryBg})` }"
      />

      <div class="relative z-10 mx-auto max-w-6xl px-4 py-8 sm:px-6" :class="hasSearched ? 'py-5' : 'py-10'">
        <div v-if="!hasSearched" class="text-center">
          <h1 class="text-3xl font-extrabold tracking-[0.28em] sm:text-4xl">
            OPAC
          </h1>
          <p class="mt-1 text-xs font-medium uppercase tracking-widest text-[#E6F4EC]">
            Online Public Access Catalog
          </p>
          <p class="mt-0.5 text-xs text-[#B3DFC5]">
            Perpustakaan Pusat Penelitian Kelapa Sawit
          </p>
        </div>

        <!-- Bar Pencarian ala Referensi 2 (Cari + Spesifik) -->
        <form
          class="mx-auto max-w-3xl rounded-2xl bg-white/20 p-2 ring-1 ring-white/25"
          :class="hasSearched ? '' : 'mt-6'"
          @submit.prevent="submitSearch"
        >
          <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative flex-1">
              <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input
                v-model="searchInput"
                type="search"
                placeholder="Cari buku, jurnal, penulis, atau kata kunci..."
                class="h-11 w-full rounded-xl bg-white pl-10 pr-4 text-sm text-slate-900 outline-none placeholder:text-slate-400"
              />
            </div>

            <div class="flex gap-2">
              <button
                type="submit"
                class="inline-flex h-11 flex-1 items-center justify-center gap-1.5 rounded-xl bg-amber-400 px-5 text-sm font-semibold text-slate-950 transition hover:bg-amber-300 sm:flex-initial"
              >
                <Search class="h-4 w-4" aria-hidden="true" />
                <span>Cari</span>
              </button>

              <button
                type="button"
                class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-white/20 px-4 text-sm font-medium text-white ring-1 ring-white/30 transition hover:bg-white/30"
                @click="showSpecific = !showSpecific"
              >
                <SlidersHorizontal class="h-4 w-4" aria-hidden="true" />
                <span>Spesifik</span>
              </button>
            </div>
          </div>

          <!-- Panel Spesifik (Ruas, Filter, Tambah Kata Kunci) -->
          <div
            v-if="showSpecific"
            class="mt-2 rounded-xl bg-white p-3.5 text-slate-900 shadow-lg dark:bg-slate-900 dark:text-slate-100"
          >
            <div class="grid gap-2.5 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-[11px] font-medium text-slate-500">Ruas Pencarian</label>
                <select
                  v-model="fieldInput"
                  class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="all">Semua Ruas</option>
                  <option value="title">Judul</option>
                  <option value="author">Pengarang</option>
                  <option value="publisher">Penerbit</option>
                  <option value="subject">Subyek</option>
                  <option value="isbn">ISBN / ISSN</option>
                  <option value="call_number">No. Panggil</option>
                </select>
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-medium text-slate-500">Tahun Terbit</label>
                <input
                  v-model="yearInput"
                  type="text"
                  placeholder="Mis. 2024"
                  class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-medium text-slate-500">Urutan</label>
                <select
                  v-model="sortInput"
                  class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="popular">Sering Dipinjam</option>
                  <option value="latest">Koleksi Terbaru</option>
                  <option value="title">Judul (A–Z)</option>
                </select>
              </div>
            </div>

            <div v-if="extraRules.length > 0" class="mt-2.5 space-y-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
              <div v-for="(rule, idx) in extraRules" :key="idx" class="flex flex-wrap items-center gap-2">
                <select
                  v-model="rule.logic"
                  class="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="AND">DAN</option>
                  <option value="OR">ATAU</option>
                </select>
                <select
                  v-model="rule.field"
                  class="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="all">Semua Ruas</option>
                  <option value="title">Judul</option>
                  <option value="author">Pengarang</option>
                  <option value="subject">Subyek</option>
                </select>
                <input
                  v-model="rule.value"
                  type="text"
                  placeholder="Kata kunci tambahan..."
                  class="h-8 flex-1 rounded-lg border border-slate-200 bg-white px-2.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                />
                <button type="button" class="text-rose-600" @click="removeKeywordRule(idx)">
                  <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>

            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-xs dark:border-slate-800">
              <div class="flex items-center gap-3">
                <button type="button" class="inline-flex items-center gap-1 font-medium text-[#008037] hover:text-[#006B2E]" @click="addKeywordRule">
                  <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Tambah kata kunci</span>
                </button>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-slate-600 dark:text-slate-300">
                  <input v-model="availableOnlyInput" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
                  <span>Tersedia saja</span>
                </label>
              </div>
              <button type="button" class="text-slate-500 hover:underline" @click="resetSearch">
                Reset
              </button>
            </div>
          </div>
        </form>

        <!-- Showcase Carousel Koleksi Terbaru (Maksimal 5, Tinggi Tetap) -->
        <div v-if="!hasSearched && activeLandingSection === 'latest'" class="mt-8">
          <div class="flex items-center justify-center gap-2">
            <h2 class="text-center text-base font-semibold tracking-tight text-white">
              Koleksi Terbaru
            </h2>
            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[11px] font-medium text-[#E6F4EC]">
              Top {{ latestItems.length }}
            </span>
          </div>

          <div v-if="currentLatest" class="mx-auto mt-4 flex max-w-2xl items-center gap-3">
            <button
              type="button"
              aria-label="Koleksi sebelumnya"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 transition hover:bg-white/25"
              @click="prevLatest"
            >
              <ChevronLeft class="h-4 w-4" aria-hidden="true" />
            </button>

            <div class="flex-1 overflow-hidden rounded-2xl bg-white text-slate-900 shadow-xl sm:flex sm:h-[264px] dark:bg-slate-900 dark:text-slate-100">
              <!-- Thumbnail Sampul Buku (Compressed WebP) -->
              <div class="relative h-44 shrink-0 overflow-hidden bg-slate-100 sm:h-full sm:w-44 dark:bg-slate-800">
                <img
                  :src="getOpacBookCover(currentLatest.id, currentLatest.cover_url)"
                  :alt="currentLatest.title"
                  loading="lazy"
                  class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-transparent" />
                <span class="absolute left-2.5 top-2.5 rounded-full bg-[#008037] px-2.5 py-0.5 text-[10px] font-semibold uppercase text-white shadow-xs">
                  {{ currentLatest.media_types[0] || 'Buku' }}
                </span>
                <span class="absolute bottom-2.5 left-2.5 right-2.5 rounded-md bg-white/95 px-2 py-1 text-center text-[11px] font-semibold text-slate-800 dark:bg-slate-900/95 dark:text-slate-200">
                  {{ currentLatest.available_copies }}/{{ currentLatest.total_copies }} Tersedia
                </span>
              </div>

              <div class="flex min-w-0 flex-1 flex-col justify-between p-5">
                <div class="min-w-0">
                  <div class="h-[22px]">
                    <span
                      v-if="currentLatest.categories[0]"
                      class="inline-block max-w-full truncate rounded-md bg-[#E6F4EC] px-2 py-0.5 text-[10px] font-semibold uppercase text-[#008037] dark:bg-[#008037]/20 dark:text-emerald-300"
                    >
                      {{ currentLatest.categories[0] }}
                    </span>
                  </div>
                  <h3 class="mt-1.5 h-11 line-clamp-2 text-base font-bold leading-snug">
                    <RouterLink :to="`/opac/${currentLatest.id}`" class="hover:text-[#008037] hover:underline">
                      {{ currentLatest.title }}
                    </RouterLink>
                  </h3>

                  <dl class="mt-2.5 grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                    <div class="min-w-0">
                      <dt class="text-[10px] font-semibold uppercase text-slate-400">Penulis</dt>
                      <dd class="truncate font-medium">{{ currentLatest.author || '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                      <dt class="text-[10px] font-semibold uppercase text-slate-400">No. Panggil</dt>
                      <dd class="truncate font-mono">{{ currentLatest.call_number || '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                      <dt class="text-[10px] font-semibold uppercase text-slate-400">Penerbit</dt>
                      <dd class="truncate">{{ currentLatest.publisher || '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                      <dt class="text-[10px] font-semibold uppercase text-slate-400">Tahun Terbit</dt>
                      <dd>{{ currentLatest.publish_year || '-' }}</dd>
                    </div>
                  </dl>
                </div>

                <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 dark:border-slate-800">
                  <div class="flex items-center gap-1.5">
                    <button
                      v-for="(_, idx) in latestItems"
                      :key="idx"
                      type="button"
                      :aria-label="`Koleksi ${idx + 1}`"
                      class="h-2 rounded-full transition-[width]"
                      :class="idx === latestIndex ? 'w-5 bg-[#008037]' : 'w-2 bg-slate-300 hover:bg-slate-400 dark:bg-slate-700'"
                      @click="latestIndex = idx"
                    />
                  </div>
                  <RouterLink
                    :to="`/opac/${currentLatest.id}`"
                    class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E]"
                  >
                    Lihat Detail
                  </RouterLink>
                </div>
              </div>
            </div>

            <button
              type="button"
              aria-label="Koleksi berikutnya"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 transition hover:bg-white/25"
              @click="nextLatest"
            >
              <ChevronRight class="h-4 w-4" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>
    </section>

    <main v-if="hasSearched || activeLandingSection === 'browse'" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
      <!-- Mode Browse (hanya tampil saat klik menu Browse Katalog) -->
      <div v-if="!hasSearched && activeLandingSection === 'browse'">
        <OpacBrowsePanel @select="handleBrowseSelect" />
      </div>

      <!-- Mode Hasil -->
      <div v-else-if="hasSearched">
        <OpacResultsPanel
          :data="resultsQuery.data.value"
          :loading="resultsQuery.isPending.value"
          :error="resultsQuery.isError.value"
          :page="page"
          :selected-category="selectedCategory"
          :active-filter-label="activeFilterLabel"
          @update:page="page = $event"
          @update:category="selectedCategory = $event; page = 1"
          @reset="resetSearch"
        />
      </div>
    </main>

    <footer class="mt-auto border-t border-slate-200/70 bg-white/70 py-4 text-center text-[11px] text-slate-500 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-400">
      INLISLite • Perpustakaan Pusat Penelitian Kelapa Sawit • © Perpustakaan Nasional Republik Indonesia
    </footer>
  </div>
</template>
