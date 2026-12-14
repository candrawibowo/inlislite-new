<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { ArchiveRestore, Search } from 'lucide-vue-next'
import { acquisitionService } from '@/services/acquisitionService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const page = ref(1)

const quarantineQuery = useQuery({
  queryKey: computed(() => ['acquisition-quarantine', { page: page.value, search: search.value }]),
  queryFn: () =>
    acquisitionService.listCollections({
      page: page.value,
      search: search.value.trim() || undefined,
      quarantined: true,
    }),
})

const restoreMutation = useMutation({
  mutationFn: (id: number) => acquisitionService.restoreCollection(id),
  onSuccess: (res) => {
    toast.success('Koleksi dipulihkan', res.message)
    queryClient.invalidateQueries({ queryKey: ['acquisition-quarantine'] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err) => {
    toast.error('Gagal memulihkan koleksi', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-base font-bold">Karantina Koleksi</h2>
        <p class="text-xs text-slate-500">Daftar eksemplar koleksi yang sedang dikarantina dan dapat dipulihkan ke layanan.</p>
      </div>
      <div class="relative">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari barcode, nomor induk, judul..."
          class="rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          @input="page = 1"
        />
      </div>
    </div>

    <div tabindex="0" role="region" aria-label="Tabel Karantina Koleksi" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
          <tr>
            <th scope="col" class="px-3 py-2.5">No Barcode</th>
            <th scope="col" class="px-3 py-2.5">Nomor Induk</th>
            <th scope="col" class="px-3 py-2.5">Data Bibliografis</th>
            <th scope="col" class="px-3 py-2.5">Lokasi Ruang</th>
            <th scope="col" class="px-3 py-2.5">Status</th>
            <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="item in quarantineQuery.data.value?.data ?? []" :key="item.id">
            <td class="px-3 py-2.5 font-mono font-semibold text-[#2563EB]">
              <RouterLink :to="`/backoffice/acquisitions/collections/${item.id}`" class="hover:underline">{{ item.barcode }}</RouterLink>
            </td>
            <td class="px-3 py-2.5 font-mono">{{ item.no_induk }}</td>
            <td class="px-3 py-2.5">
              <p class="font-medium">{{ item.title }}</p>
              <p class="text-[11px] text-slate-500">{{ item.author ?? '-' }}</p>
            </td>
            <td class="px-3 py-2.5">{{ item.location_name ?? '-' }}</td>
            <td class="px-3 py-2.5">
              <StatusBadge variant="danger" label="Karantina" />
            </td>
            <td class="px-3 py-2.5 text-right">
              <button
                type="button"
                :disabled="restoreMutation.isPending.value"
                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                @click="restoreMutation.mutate(item.id)"
              >
                <ArchiveRestore class="h-3.5 w-3.5" />
                Pulihkan
              </button>
            </td>
          </tr>
          <tr v-if="!quarantineQuery.isLoading.value && (quarantineQuery.data.value?.data?.length ?? 0) === 0">
            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada koleksi dalam karantina.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <PaginationBar
      v-if="quarantineQuery.data.value?.meta"
      :page="quarantineQuery.data.value.meta.page"
      :per-page="quarantineQuery.data.value.meta.per_page"
      :total="quarantineQuery.data.value.meta.total"
      :total-pages="quarantineQuery.data.value.meta.total_pages"
      @update:page="page = $event"
    />
  </section>
</template>
