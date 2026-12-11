<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { Check, Search } from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { task2Service } from '@/services/task2Service'
import PaginationBar from '@/components/PaginationBar.vue'

const actionMode = ref<'EXPORT' | 'EXPORTALL'>('EXPORT')
const selectedIds = ref<number[]>([])
const search = ref('')
const page = ref(1)
const feedback = ref<string | null>(null)

const catalogsQuery = useQuery({
  queryKey: computed(() => ['export-tag-catalogs', page.value, search.value]),
  queryFn: () => catalogService.list({ page: page.value, search: search.value.trim() || undefined }),
})

function toggleSelect(id: number) {
  selectedIds.value = selectedIds.value.includes(id)
    ? selectedIds.value.filter((x) => x !== id)
    : [...selectedIds.value, id]
}

async function handleDownload() {
  feedback.value = null
  if (actionMode.value === 'EXPORT' && selectedIds.value.length === 0) {
    feedback.value = 'Pilih minimal 1 katalog terlebih dahulu atau ubah Aksi ke Export Semua Data.'
    return
  }
  await task2Service.exportCatalogTagsExcel(
    actionMode.value === 'EXPORT' ? selectedIds.value : undefined,
  )
}
</script>

<template>
  <div class="space-y-4">
    <!-- Toolbar Aksi (sesuai katalog-export-data-tag/index.php INLISLite 3) -->
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center gap-2.5">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Aksi</label>
        <select
          v-model="actionMode"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
        >
          <option value="EXPORT">Export Data Terpilih ({{ selectedIds.length }})</option>
          <option value="EXPORTALL">Export Semua Data</option>
        </select>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]"
          @click="handleDownload"
        >
          <Check class="h-3.5 w-3.5" />
          Download Excel Data Tag
        </button>
      </div>

      <div class="relative w-full sm:w-72">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari judul, pengarang, penerbit..."
          class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          @input="page = 1"
        />
      </div>
    </section>

    <div
      v-if="feedback"
      class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200"
    >
      {{ feedback }}
    </div>

    <!-- Tabel Export Data Tag Katalog (Checkbox, #, Judul, Pengarang, Penerbit, Tahun Terbit) -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div tabindex="0" role="region" aria-label="Tabel Export Data Tag Katalog" class="table-region">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="w-10 px-4 py-3" />
              <th scope="col" class="w-12 px-3 py-3 font-medium">#</th>
              <th scope="col" class="px-4 py-3 font-medium">Judul</th>
              <th scope="col" class="px-4 py-3 font-medium">Pengarang</th>
              <th scope="col" class="px-4 py-3 font-medium">Penerbit</th>
              <th scope="col" class="px-4 py-3 font-medium">Tahun Terbit</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(c, idx) in catalogsQuery.data.value?.data ?? []" :key="c.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-4 py-2.5">
                <input
                  type="checkbox"
                  :checked="selectedIds.includes(c.id)"
                  :aria-label="`Pilih ${c.title}`"
                  class="h-4 w-4 rounded border-slate-300 text-[#2563EB]"
                  @change="toggleSelect(c.id)"
                />
              </td>
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ ((catalogsQuery.data.value?.meta.page ?? 1) - 1) * (catalogsQuery.data.value?.meta.per_page ?? 10) + idx + 1 }}
              </td>
              <td class="px-4 py-2.5">
                <p class="font-semibold text-slate-900 dark:text-white">{{ c.title }}</p>
                <p class="font-mono text-[11px] text-slate-500">{{ c.bibid }}</p>
              </td>
              <td class="px-4 py-2.5">{{ c.author ?? '-' }}</td>
              <td class="px-4 py-2.5">{{ c.publisher ?? '-' }}</td>
              <td class="px-4 py-2.5 tabular-nums">{{ c.publish_year ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="catalogsQuery.data.value"
        :page="page"
        :per-page="catalogsQuery.data.value.meta.per_page"
        :total="catalogsQuery.data.value.meta.total"
        :total-pages="catalogsQuery.data.value.meta.total_pages"
        @update:page="page = $event"
      />
    </section>
  </div>
</template>
