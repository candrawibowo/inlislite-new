<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowLeft, Bookmark, BookmarkCheck, BookOpen, Columns2, Eye, LayoutList, MapPin } from 'lucide-vue-next'
import PaginationBar from '@/components/PaginationBar.vue'
import { useOpacTampung } from '@/composables/useOpacTampung'
import type { PublicOpacItem, PublicOpacResponse } from '@/services/publicOpacService'

const props = defineProps<{
  data?: PublicOpacResponse
  loading: boolean
  error: boolean
  page: number
  selectedCategory: string
  activeFilterLabel: string
}>()

const emit = defineEmits<{
  'update:page': [page: number]
  'update:category': [category: string]
  reset: []
}>()

const viewMode = ref<'grid' | 'list'>('grid')
const { isInTampung, toggleTampung } = useOpacTampung()

const items = computed<PublicOpacItem[]>(() => props.data?.data ?? [])
const categoryFacets = computed(() => props.data?.facets?.categories ?? [])
const meta = computed(() => props.data?.meta)
</script>

<template>
  <div class="space-y-4">
    <!-- Banner Info Pencarian Aktif + Kembali -->
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
        <span class="font-medium text-slate-900 dark:text-white">Hasil Telusur:</span>
        <span class="rounded-full bg-[#E6F4EC] px-2.5 py-0.5 font-medium text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300">
          {{ activeFilterLabel }}
        </span>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
        @click="emit('reset')"
      >
        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Kembali ke Pencarian Awal</span>
      </button>
    </div>

    <!-- Filter Kategori -->
    <div v-if="categoryFacets.length > 0" class="flex flex-wrap items-center gap-1.5">
      <button
        type="button"
        class="rounded-full px-3 py-1 text-xs font-medium transition"
        :class="
          selectedCategory === ''
            ? 'bg-[#008037] text-white'
            : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
        "
        @click="emit('update:category', '')"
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
            ? 'bg-[#008037] text-white'
            : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'
        "
        @click="emit('update:category', cat.name)"
      >
        {{ cat.name }} ({{ cat.total }})
      </button>
    </div>

    <!-- Baris Ringkasan Hasil + Toggle 1/2 Kolom -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-xs text-slate-500 dark:text-slate-400">
        Menampilkan <strong class="text-slate-800 dark:text-slate-200">{{ items.length }}</strong> dari
        <strong class="text-slate-800 dark:text-slate-200">{{ meta?.total ?? 0 }}</strong> judul katalog
      </p>

      <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900">
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition"
          :class="viewMode === 'list' ? 'bg-[#008037] text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
          @click="viewMode = 'list'"
        >
          <LayoutList class="h-3.5 w-3.5" aria-hidden="true" />
          <span>1 Kolom</span>
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition"
          :class="viewMode === 'grid' ? 'bg-[#008037] text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
          @click="viewMode = 'grid'"
        >
          <Columns2 class="h-3.5 w-3.5" aria-hidden="true" />
          <span>2 Kolom</span>
        </button>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="grid gap-3" :class="viewMode === 'grid' ? 'md:grid-cols-2' : 'grid-cols-1'">
      <div
        v-for="n in 6"
        :key="n"
        class="h-36 animate-pulse rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
      />
    </div>

    <!-- Error -->
    <div
      v-else-if="error"
      class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300"
    >
      Gagal memuat hasil katalog OPAC. Silakan coba beberapa saat lagi.
    </div>

    <!-- Empty -->
    <div
      v-else-if="items.length === 0"
      class="rounded-xl border border-dashed border-slate-300 bg-white py-12 text-center dark:border-slate-700 dark:bg-slate-900"
    >
      <BookOpen class="mx-auto h-8 w-8 text-slate-300 dark:text-slate-600" aria-hidden="true" />
      <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">
        Tidak ada katalog yang cocok dengan pencarian Anda.
      </p>
      <button
        type="button"
        class="mt-3 rounded-lg bg-[#008037] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E]"
        @click="emit('reset')"
      >
        Kembali ke Pencarian Awal
      </button>
    </div>

    <!-- Grid / List Hasil -->
    <div
      v-else
      class="grid gap-3"
      :class="viewMode === 'grid' ? 'md:grid-cols-2' : 'grid-cols-1'"
    >
      <article
        v-for="item in items"
        :key="item.id"
        class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 transition hover:border-[#008037]/40 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900"
      >
        <div>
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="flex flex-wrap gap-1.5">
              <span
                v-for="cat in item.categories"
                :key="cat"
                class="rounded-md bg-[#E6F4EC] px-2 py-0.5 text-[11px] font-medium text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300"
              >
                {{ cat }}
              </span>
              <span
                v-if="item.call_number"
                class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300"
              >
                {{ item.call_number }}
              </span>
            </div>

            <span
              class="rounded-full px-2.5 py-0.5 text-[11px] font-medium tabular-nums"
              :class="
                item.available_copies > 0
                  ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                  : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
              "
            >
              Tersedia {{ item.available_copies }}/{{ item.total_copies }} eks
            </span>
          </div>

          <h3 class="mt-2.5 text-sm font-semibold leading-snug text-slate-900 dark:text-white">
            <RouterLink :to="`/opac/${item.id}`" class="hover:text-[#008037] hover:underline">
              {{ item.title }}
            </RouterLink>
          </h3>

          <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
            <span v-if="item.author">{{ item.author }}</span>
            <span v-if="item.publisher || item.publish_year">
              {{ [item.publisher, item.publish_year].filter(Boolean).join(', ') }}
            </span>
            <span v-if="item.isbn">ISBN: {{ item.isbn }}</span>
          </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
          <div class="flex items-center gap-3 text-[11px] text-slate-500 dark:text-slate-400">
            <span class="inline-flex items-center gap-1">
              <MapPin class="h-3 w-3" aria-hidden="true" />
              <span>{{ item.media_types[0] || 'Monograf' }}</span>
            </span>
            <span class="tabular-nums">Dipinjam {{ item.loans_count }}×</span>
          </div>

          <div class="flex items-center gap-2">
            <button
              type="button"
              class="inline-flex h-8 items-center justify-center gap-1 whitespace-nowrap rounded-lg border px-2.5 text-xs font-medium transition"
              :class="
                isInTampung(item.id)
                  ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300'
                  : 'border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'
              "
              @click="toggleTampung({ id: item.id, bibid: item.bibid, title: item.title, author: item.author, call_number: item.call_number })"
            >
              <BookmarkCheck v-if="isInTampung(item.id)" class="h-3.5 w-3.5" aria-hidden="true" />
              <Bookmark v-else class="h-3.5 w-3.5" aria-hidden="true" />
              <span>{{ isInTampung(item.id) ? 'Ditampung' : 'Tampung' }}</span>
            </button>

            <RouterLink
              :to="`/opac/${item.id}`"
              class="inline-flex h-8 items-center justify-center gap-1 whitespace-nowrap rounded-lg bg-[#008037] px-3 text-xs font-medium text-white transition hover:bg-[#006B2E]"
            >
              <Eye class="h-3.5 w-3.5" aria-hidden="true" />
              <span>Lihat Detail</span>
            </RouterLink>
          </div>
        </div>
      </article>
    </div>

    <PaginationBar
      v-if="meta && meta.total_pages > 1"
      :page="page"
      :per-page="meta.per_page"
      :total="meta.total"
      :total-pages="meta.total_pages"
      @update:page="emit('update:page', $event)"
    />
  </div>
</template>
