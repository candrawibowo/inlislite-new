<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import {
  ArrowLeft,
  ArrowRight,
  Bookmark,
  BookOpen,
  LayoutGrid,
  List,
  Moon,
  Search,
  Sun,
  Trash2,
  TrendingUp,
  X,
} from 'lucide-vue-next'
import { publicOpacService } from '@/services/publicOpacService'
import { useOpacTampung } from '@/composables/useOpacTampung'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'

const route = useRoute()
const { tampungList, isInTampung, toggleTampung, clearTampung } = useOpacTampung()

const isDark = ref(false)
onMounted(() => {
  const saved = localStorage.getItem('inislite_theme')
  isDark.value = saved === 'dark'
  document.documentElement.classList.toggle('dark', isDark.value)
})

function toggleTheme(): void {
  isDark.value = !isDark.value
  document.documentElement.classList.toggle('dark', isDark.value)
  localStorage.setItem('inislite_theme', isDark.value ? 'dark' : 'light')
}

const searchInput = ref(typeof route.query.search === 'string' ? route.query.search : '')
const debouncedSearch = ref(searchInput.value.trim())
const searchField = ref(typeof route.query.field === 'string' ? route.query.field : 'all')
const selectedCategory = ref('')
const availableOnly = ref(false)
const sortBy = ref<'popular' | 'latest' | 'title'>('popular')
const viewMode = ref<'1col' | '2col'>('1col')
const showTampungModal = ref(false)
const page = ref(1)

watch(
  () => [route.query.search, route.query.field],
  ([qSearch, qField]) => {
    if (typeof qSearch === 'string') {
      searchInput.value = qSearch
      debouncedSearch.value = qSearch.trim()
      page.value = 1
    }
    if (typeof qField === 'string') {
      searchField.value = qField
    }
  },
)

let debounceTimer: number | undefined
watch(searchInput, (val) => {
  if (debounceTimer) window.clearTimeout(debounceTimer)
  debounceTimer = window.setTimeout(() => {
    debouncedSearch.value = val.trim()
    page.value = 1
  }, 300)
})
onBeforeUnmount(() => {
  if (debounceTimer) window.clearTimeout(debounceTimer)
})

const opacQuery = useQuery({
  queryKey: computed(() => [
    'public-opac',
    {
      page: page.value,
      search: debouncedSearch.value,
      field: searchField.value,
      category: selectedCategory.value,
      availableOnly: availableOnly.value,
      sort: sortBy.value,
    },
  ]),
  queryFn: () =>
    publicOpacService.list({
      page: page.value,
      search: debouncedSearch.value || undefined,
      field: searchField.value,
      category: selectedCategory.value || undefined,
      available_only: availableOnly.value,
      sort: sortBy.value,
    }),
})

const items = computed(() => opacQuery.data.value?.data ?? [])
const meta = computed(() => opacQuery.data.value?.meta)
const categoryFacets = computed(() => opacQuery.data.value?.facets?.categories ?? [])

function selectCategory(cat: string): void {
  selectedCategory.value = cat
  page.value = 1
}

function searchByAuthor(author: string): void {
  searchInput.value = author
  debouncedSearch.value = author
  searchField.value = 'author'
  page.value = 1
}

function submitSearch(): void {
  if (debounceTimer) window.clearTimeout(debounceTimer)
  debouncedSearch.value = searchInput.value.trim()
  page.value = 1
}

function resetFilters(): void {
  searchInput.value = ''
  debouncedSearch.value = ''
  searchField.value = 'all'
  selectedCategory.value = ''
  availableOnly.value = false
  sortBy.value = 'popular'
  page.value = 1
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Header OPAC (Sticky Top) -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/95">
      <div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-2.5">
          <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#2563EB] text-white">
            <BookOpen class="h-4 w-4" aria-hidden="true" />
          </div>
          <div>
            <p class="text-sm font-semibold leading-tight">OPAC Perpustakaan</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Online Public Access Catalog</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#2563EB] hover:text-[#2563EB] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="showTampungModal = true"
          >
            <Bookmark class="h-3.5 w-3.5 text-[#2563EB]" />
            <span>Tampung</span>
            <span class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-[#2563EB] dark:bg-blue-500/20 dark:text-blue-300">
              {{ tampungList.length }}
            </span>
          </button>

          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
            :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
            @click="toggleTheme"
          >
            <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
            <Moon v-else class="h-4 w-4" aria-hidden="true" />
          </button>

          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            <span class="hidden sm:inline">Kembali ke Portal</span>
          </RouterLink>
        </div>
      </div>
    </header>

    <!-- Sticky Search & Filter Bar -->
    <div class="sticky top-14 z-20 border-b border-slate-200/90 bg-white/95 shadow-xs backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/95">
      <div class="mx-auto max-w-6xl space-y-3 px-4 py-3.5 sm:px-6">
        <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="submitSearch">
          <div class="relative flex-1">
            <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
              v-model="searchInput"
              type="search"
              placeholder="Cari judul buku, pengarang, subjek, ISBN, atau nomor panggil..."
              aria-label="Cari katalog OPAC"
              class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-10 pr-4 text-sm outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <select
            v-model="searchField"
            aria-label="Ruas pencarian"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
            @change="page = 1"
          >
            <option value="all">Semua Ruas</option>
            <option value="title">Judul</option>
            <option value="author">Pengarang</option>
            <option value="publisher">Penerbit</option>
            <option value="subject">Subjek</option>
            <option value="isbn">ISBN / ISSN</option>
            <option value="call_number">No. Panggil / DDC</option>
          </select>

          <button
            type="submit"
            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#2563EB] px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8]"
          >
            <Search class="h-3.5 w-3.5" />
            Cari Koleksi
          </button>
        </form>

        <!-- Baris Filter Ringkas (Tersedia & Urutkan) -->
        <div class="flex flex-wrap items-center justify-end gap-3">
          <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300">
            <input
              v-model="availableOnly"
              type="checkbox"
              class="h-3.5 w-3.5 rounded border-slate-300 text-[#2563EB]"
              @change="page = 1"
            />
            <span>Tersedia di rak saja</span>
          </label>

          <select
            v-model="sortBy"
            aria-label="Urutkan hasil"
            class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
            @change="page = 1"
          >
            <option value="popular">Paling Sering Dipinjam</option>
            <option value="latest">Koleksi Terbaru</option>
            <option value="title">Judul (A–Z)</option>
          </select>
        </div>
      </div>
    </div>

    <main class="mx-auto max-w-6xl space-y-4 px-4 py-6 sm:px-6">
      <!-- Filter Jenis/Kategori tepat di atas baris Menampilkan X dari Y -->
      <div class="flex flex-wrap items-center gap-1.5">
        <button
          type="button"
          class="rounded-full px-3 py-1 text-xs font-medium transition"
          :class="
            selectedCategory === ''
              ? 'bg-[#2563EB] text-white'
              : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
          "
          @click="selectCategory('')"
        >
          Semua Jenis
        </button>
        <button
          v-for="cat in categoryFacets"
          :key="cat.name"
          type="button"
          class="rounded-full px-3 py-1 text-xs font-medium transition"
          :class="
            selectedCategory === cat.name
              ? 'bg-[#2563EB] text-white'
              : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
          "
          @click="selectCategory(cat.name)"
        >
          {{ cat.name }} <span class="opacity-75">({{ cat.total }})</span>
        </button>
      </div>

      <!-- Result Header + View Option (1/2 Kolom) sejajar kanan -->
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
        <div class="flex flex-wrap items-center gap-3">
          <p v-if="meta">
            Menampilkan <span class="font-semibold text-slate-900 dark:text-slate-100">{{ items.length }}</span> dari
            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ meta.total }}</span> judul katalog
            <span v-if="debouncedSearch"> untuk "<span class="font-medium text-[#2563EB]">{{ debouncedSearch }}</span>"</span>
          </p>
          <button
            v-if="debouncedSearch || selectedCategory || availableOnly || sortBy !== 'popular'"
            type="button"
            class="font-semibold text-[#2563EB] hover:underline"
            @click="resetFilters"
          >
            Reset filter
          </button>
        </div>

        <!-- View Option: 1 Kolom vs 2 Kolom -->
        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900" role="group" aria-label="Pilihan tampilan">
          <button
            type="button"
            title="Tampilan 1 Kolom"
            class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition"
            :class="viewMode === '1col' ? 'bg-blue-50 text-[#2563EB] dark:bg-blue-500/20 dark:text-blue-400' : 'text-slate-500 hover:text-slate-800'"
            @click="viewMode = '1col'"
          >
            <List class="h-3.5 w-3.5" />
            <span>1 Kolom</span>
          </button>
          <button
            type="button"
            title="Tampilan 2 Kolom"
            class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition"
            :class="viewMode === '2col' ? 'bg-blue-50 text-[#2563EB] dark:bg-blue-500/20 dark:text-blue-400' : 'text-slate-500 hover:text-slate-800'"
            @click="viewMode = '2col'"
          >
            <LayoutGrid class="h-3.5 w-3.5" />
            <span>2 Kolom</span>
          </button>
        </div>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="opacQuery.isLoading.value" class="grid gap-3.5" :class="viewMode === '2col' ? 'md:grid-cols-2' : 'grid-cols-1'">
        <div
          v-for="i in 4"
          :key="i"
          class="h-32 animate-pulse rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
        />
      </div>

      <!-- Empty State -->
      <div
        v-else-if="items.length === 0"
        class="rounded-2xl border border-slate-200 bg-white p-10 text-center dark:border-slate-800 dark:bg-slate-900"
      >
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Koleksi tidak ditemukan</p>
        <p class="mt-1 text-xs text-slate-500">Coba ubah kata kunci, ruas pencarian, atau reset filter kategori.</p>
      </div>

      <!-- List Hasil Pencarian (1 Kolom atau 2 Kolom) -->
      <div
        v-else
        class="grid gap-3.5"
        :class="viewMode === '2col' ? 'md:grid-cols-2' : 'grid-cols-1'"
      >
        <article
          v-for="item in items"
          :key="item.id"
          class="group flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-[#2563EB]/60 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-blue-500/60"
          :class="viewMode === '1col' ? 'sm:flex-row sm:items-stretch sm:p-5' : 'p-5'"
        >
          <div class="flex min-w-0 flex-1 items-start gap-4">
            <!-- Mini DDC Spine -->
            <div class="hidden h-24 w-16 shrink-0 flex-col items-center justify-center rounded-xl border border-blue-100 bg-gradient-to-b from-blue-50 to-slate-50 px-1.5 text-center dark:border-blue-900/50 dark:from-blue-950/40 dark:to-slate-900 sm:flex">
              <span class="text-[9px] font-semibold uppercase tracking-wider text-slate-400">DDC</span>
              <span class="mt-0.5 w-full truncate font-mono text-xs font-bold text-[#2563EB] dark:text-blue-400">
                {{ item.dewey_no || 'Umum' }}
              </span>
              <span v-if="item.publish_year" class="mt-1 text-[10px] font-medium tabular-nums text-slate-500">
                {{ item.publish_year }}
              </span>
            </div>

            <!-- Metadata Bibliografis -->
            <div class="min-w-0 flex-1 space-y-2">
              <div class="flex flex-wrap items-center gap-1.5">
                <span
                  v-for="cat in item.categories"
                  :key="cat"
                  class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                  {{ cat }}
                </span>
                <span
                  v-for="mt in item.media_types"
                  :key="mt"
                  class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#2563EB] dark:bg-blue-500/15 dark:text-blue-300"
                >
                  {{ mt }}
                </span>
                <span v-if="item.call_number" class="font-mono text-[11px] text-slate-500">
                  {{ item.call_number }}
                </span>
              </div>

              <RouterLink
                :to="`/opac/${item.id}`"
                class="block text-base font-semibold leading-snug tracking-tight text-slate-900 transition group-hover:text-[#2563EB] dark:text-white dark:group-hover:text-blue-400"
              >
                {{ item.title }}<span v-if="item.sub_title" class="font-normal text-slate-500"> : {{ item.sub_title }}</span>
              </RouterLink>

              <div class="grid gap-1 text-xs text-slate-600 dark:text-slate-300" :class="viewMode === '1col' ? 'sm:grid-cols-2 sm:gap-x-6' : 'grid-cols-1'">
                <p class="truncate">
                  <span class="text-slate-400">Pengarang:</span>
                  <button
                    v-if="item.author"
                    type="button"
                    class="ml-1 font-medium text-[#2563EB] hover:underline dark:text-blue-400"
                    @click="searchByAuthor(item.author)"
                  >
                    {{ item.author }}
                  </button>
                  <span v-else class="ml-1">-</span>
                </p>
                <p class="truncate">
                  <span class="text-slate-400">Penerbit:</span>
                  <span class="ml-1">{{ [item.publish_location, item.publisher].filter(Boolean).join(': ') || '-' }}</span>
                </p>
                <p v-if="item.subject" class="truncate">
                  <span class="text-slate-400">Subjek:</span>
                  <span class="ml-1">{{ item.subject }}</span>
                </p>
                <p v-if="item.isbn" class="truncate font-mono text-[11px]">
                  <span class="font-sans text-slate-400">ISBN:</span> {{ item.isbn }}
                </p>
              </div>
            </div>
          </div>

          <!-- Status, Frekuensi Pinjam & CTA Utama yang Jelas -->
          <div
            class="flex shrink-0 justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800"
            :class="viewMode === '1col' ? 'sm:w-52 sm:flex-col sm:items-end sm:border-l sm:border-t-0 sm:pl-4 sm:pt-0' : 'items-center'"
          >
            <div class="flex flex-wrap items-center gap-1.5" :class="viewMode === '1col' ? 'sm:justify-end' : ''">
              <span
                class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold tabular-nums text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              >
                <TrendingUp class="h-3 w-3 text-[#2563EB]" />
                Dipinjam {{ item.loans_count }}×
              </span>

              <StatusBadge
                :variant="item.available_copies > 0 ? 'success' : 'warning'"
                :label="
                  item.available_copies > 0
                    ? `Tersedia ${item.available_copies}/${item.total_copies} eks`
                    : `Dipinjam (${item.total_copies} eks)`
                "
              />
            </div>

            <div class="flex items-center gap-2">
              <button
                type="button"
                title="Simpan ke daftar Tampung"
                class="inline-flex h-8 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-xs font-semibold transition"
                :class="
                  isInTampung(item.id)
                    ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                    : 'border-slate-200 bg-white text-slate-600 hover:border-[#2563EB] hover:text-[#2563EB] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
                "
                @click="
                  toggleTampung({
                    id: item.id,
                    bibid: item.bibid,
                    title: item.title,
                    author: item.author,
                    call_number: item.call_number,
                  })
                "
              >
                <Bookmark class="h-3.5 w-3.5" />
                <span v-if="viewMode === '1col'">{{ isInTampung(item.id) ? 'Ditampung' : 'Tampung' }}</span>
              </button>

              <RouterLink
                :to="`/opac/${item.id}`"
                class="inline-flex h-8 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#2563EB] px-3.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8]"
              >
                <span>Lihat Detail</span>
                <ArrowRight class="h-3.5 w-3.5" />
              </RouterLink>
            </div>
          </div>
        </article>
      </div>

      <PaginationBar
        v-if="meta"
        :page="meta.page"
        :per-page="meta.per_page"
        :total="meta.total"
        :total-pages="meta.total_pages"
        @update:page="page = $event"
      />
    </main>

    <!-- Modal Daftar Tampung OPAC -->
    <div
      v-if="showTampungModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
      @click.self="showTampungModal = false"
    >
      <div class="w-full max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
          <h3 class="text-sm font-bold">Daftar Tampung OPAC ({{ tampungList.length }})</h3>
          <div class="flex items-center gap-2">
            <button
              v-if="tampungList.length > 0"
              type="button"
              class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50"
              @click="clearTampung"
            >
              <Trash2 class="h-3.5 w-3.5" />
              Kosongkan
            </button>
            <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" @click="showTampungModal = false">
              <X class="h-4 w-4" />
            </button>
          </div>
        </div>

        <div v-if="tampungList.length === 0" class="py-8 text-center text-xs text-slate-400">
          Belum ada koleksi di daftar tampung. Klik tombol <strong>Tampung</strong> pada buku yang ingin disimpan.
        </div>

        <div v-else class="max-h-80 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
          <div v-for="t in tampungList" :key="t.id" class="flex items-center justify-between gap-3 py-2.5">
            <RouterLink :to="`/opac/${t.id}`" class="min-w-0 flex-1 hover:text-[#2563EB]" @click="showTampungModal = false">
              <p class="truncate text-xs font-semibold">{{ t.title }}</p>
              <p class="truncate text-[11px] text-slate-500">{{ t.author ?? '-' }} • {{ t.call_number ?? t.bibid }}</p>
            </RouterLink>
            <button
              type="button"
              class="rounded p-1 text-slate-400 hover:text-rose-600"
              @click="toggleTampung(t)"
            >
              <Trash2 class="h-3.5 w-3.5" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
