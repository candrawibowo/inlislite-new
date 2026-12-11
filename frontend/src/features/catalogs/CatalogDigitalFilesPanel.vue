<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { FileText, Search } from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const search = ref('')
const page = ref(1)

const filesQuery = useQuery({
  queryKey: computed(() => ['catalog-digital-files', page.value, search.value]),
  queryFn: () => catalogService.listDigitalFiles({ page: page.value, search: search.value.trim() || undefined }),
})

function formatSize(bytes: number): string {
  if (!bytes) return '0 B'
  if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
  if (bytes >= 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${bytes} B`
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="relative w-full max-w-md">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari nama file, BIBID, atau judul katalog..."
          class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="filesQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
        Memuat daftar konten digital...
      </div>
      <div v-else-if="(filesQuery.data.value?.data.length ?? 0) === 0" class="p-8 text-center text-sm text-slate-500">
        Belum ada file konten digital yang diunggah.
      </div>
      <div v-else tabindex="0" role="region" aria-label="Daftar Konten Digital" class="table-region">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="w-12 px-3 py-3 font-medium">#</th>
              <th scope="col" class="px-4 py-3 font-medium">Nama File</th>
              <th scope="col" class="px-4 py-3 font-medium">Judul Katalog &amp; BIBID</th>
              <th scope="col" class="px-4 py-3 font-medium">Format / Ukuran</th>
              <th scope="col" class="px-4 py-3 font-medium">Tanggal Unggah</th>
              <th scope="col" class="px-4 py-3 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(f, idx) in filesQuery.data.value?.data ?? []" :key="f.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ ((filesQuery.data.value?.meta.page ?? 1) - 1) * (filesQuery.data.value?.meta.per_page ?? 10) + idx + 1 }}
              </td>
              <td class="px-4 py-2.5">
                <div class="flex items-center gap-2">
                  <FileText class="h-4 w-4 shrink-0 text-[#2563EB]" />
                  <span class="font-mono font-semibold text-slate-900 dark:text-white">{{ f.file_name }}</span>
                </div>
              </td>
              <td class="px-4 py-2.5">
                <p class="font-medium text-slate-900 dark:text-white">{{ f.catalog_title }}</p>
                <p class="font-mono text-[11px] text-slate-500">{{ f.bibid ?? '-' }}</p>
              </td>
              <td class="whitespace-nowrap px-4 py-2.5">
                <span class="font-mono font-semibold">{{ f.file_type }}</span> • {{ formatSize(f.file_size) }}
              </td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono text-slate-500">{{ f.created_at ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5">
                <StatusBadge :variant="f.is_publish ? 'success' : 'neutral'" :label="f.is_publish ? 'Publik (OPAC)' : 'Internal'" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="filesQuery.data.value"
        :page="page"
        :per-page="filesQuery.data.value.meta.per_page"
        :total="filesQuery.data.value.meta.total"
        :total-pages="filesQuery.data.value.meta.total_pages"
        @update:page="page = $event"
      />
    </section>
  </div>
</template>
