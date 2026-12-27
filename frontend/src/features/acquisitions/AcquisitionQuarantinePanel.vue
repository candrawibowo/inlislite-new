<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { ArchiveRestore, Search, Trash2 } from 'lucide-vue-next'
import { acquisitionService } from '@/services/acquisitionService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const page = ref(1)
const perPage = ref(10)
const selectedIds = ref<number[]>([])
const showDeleteModal = ref(false)
const singleDeleteId = ref<number | null>(null)

const quarantineQuery = useQuery({
  queryKey: computed(() => ['acquisition-quarantine', { page: page.value, per_page: perPage.value, search: search.value }]),
  queryFn: () =>
    acquisitionService.listCollections({
      page: page.value,
      per_page: perPage.value,
      search: search.value.trim() || undefined,
      quarantined: true,
    }),
})

const items = computed(() => quarantineQuery.data.value?.data ?? [])
const allVisibleSelected = computed(
  () => items.value.length > 0 && items.value.every((c) => selectedIds.value.includes(c.id)),
)

watch([page, perPage, search], () => {
  selectedIds.value = []
})

function toggleSelectAll() {
  if (allVisibleSelected.value) {
    const visible = new Set(items.value.map((c) => c.id))
    selectedIds.value = selectedIds.value.filter((id) => !visible.has(id))
  } else {
    const merged = new Set(selectedIds.value)
    for (const c of items.value) merged.add(c.id)
    selectedIds.value = Array.from(merged)
  }
}

function toggleSelectRow(id: number) {
  const idx = selectedIds.value.indexOf(id)
  if (idx >= 0) selectedIds.value.splice(idx, 1)
  else selectedIds.value.push(id)
}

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

const batchMutation = useMutation({
  mutationFn: (payload: { ids: number[]; action: 'restore' | 'delete_permanent' }) =>
    acquisitionService.batchActionCollections(payload.ids, payload.action),
  onSuccess: (res, vars) => {
    showDeleteModal.value = false
    singleDeleteId.value = null
    selectedIds.value = []
    toast.success(
      vars.action === 'restore' ? 'Koleksi dipulihkan' : 'Koleksi dihapus permanen',
      res.message,
    )
    queryClient.invalidateQueries({ queryKey: ['acquisition-quarantine'] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err) => {
    showDeleteModal.value = false
    singleDeleteId.value = null
    toast.error('Gagal memproses aksi', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

function openBatchDelete() {
  singleDeleteId.value = null
  showDeleteModal.value = true
}

function openSingleDelete(id: number) {
  singleDeleteId.value = id
  showDeleteModal.value = true
}

function confirmPermanentDelete() {
  const ids = singleDeleteId.value !== null ? [singleDeleteId.value] : [...selectedIds.value]
  if (ids.length === 0) return
  batchMutation.mutate({ ids, action: 'delete_permanent' })
}

const deleteTargetCount = computed(() =>
  singleDeleteId.value !== null ? 1 : selectedIds.value.length,
)
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="text-base font-bold">Karantina Koleksi</h2>
        <p class="text-xs text-slate-500">Daftar eksemplar koleksi yang sedang dikarantina untuk dipulihkan atau dihapus permanen.</p>
      </div>
      <div class="relative w-full sm:w-72">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari barcode, nomor induk, judul..."
          aria-label="Cari karantina koleksi"
          class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          @input="page = 1"
        />
      </div>
    </div>

    <!-- Contextual Batch Action Bar -->
    <div
      v-if="selectedIds.length > 0"
      role="region"
      aria-label="Aksi massal karantina koleksi"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/90 px-4 py-2.5 text-xs dark:border-blue-900/60 dark:bg-blue-950/50"
    >
      <p class="font-semibold text-blue-900 dark:text-emerald-200">{{ selectedIds.length }} koleksi dipilih</p>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
          @click="batchMutation.mutate({ ids: [...selectedIds], action: 'restore' })"
        >
          <ArchiveRestore class="h-3.5 w-3.5" />
          Pulihkan Terpilih
        </button>
        <button
          type="button"
          :disabled="batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
          @click="openBatchDelete"
        >
          <Trash2 class="h-3.5 w-3.5" />
          Hapus Permanen
        </button>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
          @click="selectedIds = []"
        >
          Batal
        </button>
      </div>
    </div>

    <!-- Table (Header seragam dengan Daftar Koleksi INLISLite 3) -->
    <div tabindex="0" role="region" aria-label="Tabel Karantina Koleksi" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
          <tr>
            <th scope="col" class="w-10 px-3 py-3">
              <input
                type="checkbox"
                :checked="allVisibleSelected"
                aria-label="Pilih semua koleksi di karantina"
                class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]"
                @change="toggleSelectAll"
              />
            </th>
            <th scope="col" class="px-3 py-3 font-semibold">#</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">No Barcode</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Tanggal Pengadaan</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Nomor Induk</th>
            <th scope="col" class="min-w-52 px-3 py-3 font-semibold">Data Bibliografis</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Bentuk Fisik</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Jenis Sumber</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Kategori</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Akses</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Status</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Lokasi Perpustakaan</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Lokasi Ruang</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">OPAC</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="(item, idx) in items" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
            <td class="px-3 py-2.5">
              <input
                type="checkbox"
                :checked="selectedIds.includes(item.id)"
                :aria-label="`Pilih koleksi ${item.barcode}`"
                class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]"
                @change="toggleSelectRow(item.id)"
              />
            </td>
            <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-500">
              {{ (page - 1) * perPage + idx + 1 }}
            </td>
            <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#008037]">
              <RouterLink :to="`/backoffice/acquisitions/collections/${item.id}`" class="hover:underline">
                {{ item.barcode }}
              </RouterLink>
            </td>
            <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ item.tanggal_pengadaan ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5 font-mono">{{ item.no_induk ?? '-' }}</td>
            <td class="min-w-52 px-3 py-2.5">
              <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.title }}</p>
              <p class="text-[11px] text-slate-500">{{ item.author ?? '-' }}</p>
            </td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.media_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.source_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.category_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.rule_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">
              <StatusBadge variant="danger" label="Karantina" />
            </td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.location_library_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.location_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">
              <StatusBadge :variant="item.is_opac ? 'success' : 'neutral'" :label="item.is_opac ? 'Tampil' : 'Tidak'" />
            </td>
            <td class="whitespace-nowrap px-3 py-2.5 text-right">
              <div class="inline-flex items-center gap-1.5">
                <button
                  type="button"
                  :disabled="restoreMutation.isPending.value"
                  class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                  @click="restoreMutation.mutate(item.id)"
                >
                  <ArchiveRestore class="h-3 w-3" />
                  Pulihkan
                </button>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                  @click="openSingleDelete(item.id)"
                >
                  <Trash2 class="h-3 w-3" />
                  Hapus
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!quarantineQuery.isLoading.value && items.length === 0">
            <td colspan="15" class="px-4 py-8 text-center text-slate-400">Tidak ada koleksi dalam karantina.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div
      v-if="quarantineQuery.data.value?.meta"
      class="flex flex-col gap-2 border-t border-slate-200 pt-2 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
    >
      <div class="flex items-center gap-2 text-xs text-slate-500">
        <label for="quarantine-per-page">Tampilkan</label>
        <select
          id="quarantine-per-page"
          v-model.number="perPage"
          class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @change="page = 1"
        >
          <option :value="10">10 / hal</option>
          <option :value="25">25 / hal</option>
          <option :value="50">50 / hal</option>
        </select>
      </div>
      <PaginationBar
        class="border-t-0 px-0 py-0"
        :page="quarantineQuery.data.value.meta.page"
        :per-page="quarantineQuery.data.value.meta.per_page"
        :total="quarantineQuery.data.value.meta.total"
        :total-pages="quarantineQuery.data.value.meta.total_pages"
        @update:page="page = $event"
      />
    </div>

    <!-- Modal Konfirmasi Hapus Permanen -->
    <div v-if="showDeleteModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Konfirmasi Hapus Permanen</h3>
        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
          Sebanyak <strong>{{ deleteTargetCount }} koleksi</strong> akan dihapus secara permanen dan <strong>tidak dapat dipulihkan</strong>. Lanjutkan?
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button type="button" class="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold dark:border-slate-700" @click="showDeleteModal = false; singleDeleteId = null">
            Batal
          </button>
          <button
            type="button"
            :disabled="batchMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
            @click="confirmPermanentDelete"
          >
            {{ batchMutation.isPending.value ? 'Menghapus...' : 'Ya, Hapus Permanen' }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
