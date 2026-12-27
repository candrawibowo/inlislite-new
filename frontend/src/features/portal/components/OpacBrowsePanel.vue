<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { BookOpen, Building2, Calendar, FolderTree, MapPin, SortAsc, User } from 'lucide-vue-next'
import { publicOpacService, type OpacBrowseTag } from '@/services/publicOpacService'

const emit = defineEmits<{
  select: [payload: { tag: OpacBrowseTag; label: string }]
}>()

const activeTag = ref<OpacBrowseTag>('Subject')
const filterText = ref('')

const tabs: Array<{ tag: OpacBrowseTag; label: string; icon: unknown }> = [
  { tag: 'Subject', label: 'Subyek', icon: FolderTree },
  { tag: 'Author', label: 'Pengarang', icon: User },
  { tag: 'Publisher', label: 'Penerbit', icon: Building2 },
  { tag: 'PublishLocation', label: 'Tempat Terbit', icon: MapPin },
  { tag: 'PublishYear', label: 'Tahun Terbit', icon: Calendar },
  { tag: 'Alphabetical', label: 'Abjad (A–Z)', icon: SortAsc },
]

const browseQuery = useQuery({
  queryKey: computed(() => ['public-opac-browse', activeTag.value]),
  queryFn: () => publicOpacService.browse(activeTag.value),
  staleTime: 120_000,
})

const filteredItems = computed(() => {
  const items = browseQuery.data.value?.data.items ?? []
  const q = filterText.value.trim().toLowerCase()
  if (!q) return items
  return items.filter((item) => item.label.toLowerCase().includes(q))
})

function selectTab(tag: OpacBrowseTag): void {
  activeTag.value = tag
  filterText.value = ''
}
</script>

<template>
  <section class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 pb-3.5 dark:border-slate-800">
      <div class="flex items-center gap-2">
        <BookOpen class="h-4 w-4 text-[#008037]" aria-hidden="true" />
        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
          Browse Katalog (Telusur Berdasarkan)
        </h2>
      </div>
      <input
        v-model="filterText"
        type="search"
        placeholder="Saring daftar browse..."
        aria-label="Saring daftar browse"
        class="h-8 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs text-slate-800 outline-none focus:border-[#008037] focus:bg-white sm:w-56 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
      />
    </div>

    <!-- 6 Tab Browse INLISLite -->
    <div class="mt-3.5 flex flex-wrap gap-1.5">
      <button
        v-for="tab in tabs"
        :key="tab.tag"
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition"
        :class="
          activeTag === tab.tag
            ? 'border-[#008037] bg-[#008037] text-white'
            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
        "
        @click="selectTab(tab.tag)"
      >
        <component :is="tab.icon" class="h-3.5 w-3.5" aria-hidden="true" />
        <span>{{ tab.label }}</span>
      </button>
    </div>

    <!-- Daftar Item Browse -->
    <div v-if="browseQuery.isPending.value" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
      <div
        v-for="n in 8"
        :key="n"
        class="h-10 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800"
      />
    </div>

    <div
      v-else-if="browseQuery.isError.value"
      class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300"
    >
      Gagal memuat data browse katalog. Silakan coba lagi.
    </div>

    <div
      v-else-if="filteredItems.length === 0"
      class="mt-4 rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"
    >
      Tidak ada entri untuk kategori ini.
    </div>

    <div
      v-else
      class="mt-4 grid gap-2"
      :class="activeTag === 'Alphabetical' ? 'grid-cols-4 sm:grid-cols-8 lg:grid-cols-13' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'"
    >
      <button
        v-for="item in filteredItems"
        :key="item.label"
        type="button"
        class="group flex items-center justify-between gap-2 rounded-lg border border-slate-200/90 bg-slate-50/60 px-3 py-2 text-left text-xs transition hover:border-[#008037]/50 hover:bg-[#E6F4EC]/70 dark:border-slate-800 dark:bg-slate-800/50 dark:hover:border-[#008037]/40 dark:hover:bg-blue-950/30"
        @click="emit('select', { tag: activeTag, label: item.label })"
      >
        <span class="truncate font-medium text-slate-800 group-hover:text-[#008037] dark:text-slate-200 dark:group-hover:text-blue-400">
          {{ item.label }}
        </span>
        <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">
          {{ item.total }}
        </span>
      </button>
    </div>
  </section>
</template>
