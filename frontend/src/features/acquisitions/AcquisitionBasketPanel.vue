<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { Eye, EyeOff, Printer, Search, ShieldAlert, ShoppingBasket, Trash2 } from 'lucide-vue-next'
import { acquisitionService } from '@/services/acquisitionService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'
import type { CollectionInventoryItem } from '@/types/api'

const props = defineProps<{
  items: CollectionInventoryItem[]
}>()

const emit = defineEmits<{
  remove: [id: number]
  removeMany: [ids: number[]]
  clear: []
  printLabels: [ids: number[]]
}>()

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const selectedIds = ref<number[]>([])
const showClearConfirm = ref(false)
const showQuarantineConfirm = ref(false)

const filteredItems = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return props.items
  return props.items.filter(
    (item) =>
      item.barcode.toLowerCase().includes(q) ||
      String(item.no_induk ?? '').toLowerCase().includes(q) ||
      item.title.toLowerCase().includes(q) ||
      String(item.author ?? '').toLowerCase().includes(q) ||
      String(item.location_name ?? '').toLowerCase().includes(q),
  )
})

const pager = useClientPagination(filteredItems, 10)

const allVisibleSelected = computed(
  () =>
    pager.paginatedItems.value.length > 0 &&
    pager.paginatedItems.value.every((c) => selectedIds.value.includes(c.id)),
)

watch(
  () => props.items.map((i) => i.id).join(','),
  () => {
    const valid = new Set(props.items.map((i) => i.id))
    selectedIds.value = selectedIds.value.filter((id) => valid.has(id))
  },
)

function toggleSelectAll() {
  if (allVisibleSelected.value) {
    const visible = new Set(pager.paginatedItems.value.map((c) => c.id))
    selectedIds.value = selectedIds.value.filter((id) => !visible.has(id))
  } else {
    const merged = new Set(selectedIds.value)
    for (const c of pager.paginatedItems.value) merged.add(c.id)
    selectedIds.value = Array.from(merged)
  }
}

function toggleSelectRow(id: number) {
  const idx = selectedIds.value.indexOf(id)
  if (idx >= 0) selectedIds.value.splice(idx, 1)
  else selectedIds.value.push(id)
}

function statusVariant(statusId: number) {
  if (statusId === 1) return 'success'
  if (statusId === 3) return 'danger'
  return 'warning'
}

const batchMutation = useMutation({
  mutationFn: (action: 'opac_show' | 'opac_hide' | 'quarantine') =>
    acquisitionService.batchActionCollections(selectedIds.value, action),
  onSuccess: (res, action) => {
    toast.success('Aksi massal berhasil', res.message)
    if (action === 'quarantine') {
      showQuarantineConfirm.value = false
      emit('removeMany', [...selectedIds.value])
    }
    selectedIds.value = []
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err) => {
    showQuarantineConfirm.value = false
    toast.error('Gagal memproses aksi massal', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

function removeSelectedFromBasket() {
  emit('removeMany', [...selectedIds.value])
  selectedIds.value = []
}

function confirmClearBasket() {
  showClearConfirm.value = false
  selectedIds.value = []
  emit('clear')
}
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <!-- Header & Toolbar -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="flex items-center gap-2 text-base font-bold">
          <ShoppingBasket class="h-4 w-4 text-[#008037]" />
          Keranjang Koleksi ({{ props.items.length }})
        </h2>
        <p class="text-xs text-slate-500">Kumpulan eksemplar terpilih dari Daftar Koleksi untuk tindak lanjut cetak label, ubah OPAC, atau karantina.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
          <input
            v-model="search"
            type="search"
            placeholder="Cari barcode, judul, lokasi..."
            aria-label="Cari keranjang koleksi"
            class="h-9 rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <template v-if="props.items.length > 0">
          <div v-if="showClearConfirm" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-xs dark:border-rose-900 dark:bg-rose-950/30">
            <span class="font-medium text-rose-700 dark:text-rose-300">Kosongkan?</span>
            <button type="button" class="rounded bg-rose-600 px-2 py-0.5 text-[11px] font-semibold text-white hover:bg-rose-700" @click="confirmClearBasket">
              Ya
            </button>
            <button type="button" class="rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300" @click="showClearConfirm = false">
              Batal
            </button>
          </div>
          <button
            v-else
            type="button"
            class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
            @click="showClearConfirm = true"
          >
            <Trash2 class="h-3.5 w-3.5" />
            Kosongkan Keranjang
          </button>
        </template>
      </div>
    </div>

    <!-- Contextual Batch Action Bar -->
    <div
      v-if="selectedIds.length > 0"
      role="region"
      aria-label="Aksi massal keranjang koleksi"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/90 px-4 py-2.5 text-xs dark:border-blue-900/60 dark:bg-blue-950/50"
    >
      <p class="font-semibold text-blue-900 dark:text-emerald-200">{{ selectedIds.length }} koleksi dipilih</p>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 font-medium text-emerald-700 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-800 dark:bg-slate-900 dark:text-emerald-300"
          @click="batchMutation.mutate('opac_show')"
        >
          <Eye class="h-3.5 w-3.5" />
          Tampil OPAC
        </button>
        <button
          type="button"
          :disabled="batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @click="batchMutation.mutate('opac_hide')"
        >
          <EyeOff class="h-3.5 w-3.5" />
          Sembunyikan OPAC
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg border border-blue-300 bg-white px-2.5 py-1.5 font-medium text-[#008037] hover:bg-[#E6F4EC] dark:border-blue-800 dark:bg-slate-900 dark:text-emerald-300"
          @click="emit('printLabels', [...selectedIds])"
        >
          <Printer class="h-3.5 w-3.5" />
          Cetak Label
        </button>
        <button
          type="button"
          :disabled="batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg border border-rose-300 bg-white px-2.5 py-1.5 font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-300"
          @click="showQuarantineConfirm = true"
        >
          <ShieldAlert class="h-3.5 w-3.5" />
          Karantina
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:bg-slate-900 dark:text-amber-300"
          @click="removeSelectedFromBasket"
        >
          <Trash2 class="h-3.5 w-3.5" />
          Hapus dari Keranjang
        </button>
      </div>
    </div>

    <!-- Table (Header seragam dengan Daftar Koleksi INLISLite 3) -->
    <div tabindex="0" role="region" aria-label="Tabel Keranjang Koleksi" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
          <tr>
            <th scope="col" class="w-10 px-3 py-3">
              <input
                type="checkbox"
                :checked="allVisibleSelected"
                aria-label="Pilih semua koleksi di keranjang"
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
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Ketersediaan</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Lokasi Perpustakaan</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Lokasi Ruang</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">OPAC</th>
            <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="(item, idx) in pager.paginatedItems.value" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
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
              {{ (pager.page.value - 1) * pager.perPage.value + idx + 1 }}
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
              <StatusBadge :variant="statusVariant(item.status_id)" :label="item.status_label" />
            </td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.location_library_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">{{ item.location_name ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5">
              <StatusBadge :variant="item.is_opac ? 'success' : 'neutral'" :label="item.is_opac ? 'Tampil' : 'Tidak'" />
            </td>
            <td class="whitespace-nowrap px-3 py-2.5 text-right">
              <button
                type="button"
                class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                @click="emit('remove', item.id)"
              >
                Keluarkan
              </button>
            </td>
          </tr>
          <tr v-if="pager.paginatedItems.value.length === 0">
            <td colspan="15" class="px-4 py-8 text-center text-slate-400">
              {{ props.items.length === 0 ? 'Keranjang Koleksi masih kosong. Tambahkan koleksi dari menu Daftar Koleksi.' : 'Tidak ada koleksi yang cocok dengan pencarian.' }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex flex-col gap-2 border-t border-slate-200 pt-2 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
      <div class="flex items-center gap-2 text-xs text-slate-500">
        <label for="basket-per-page">Tampilkan</label>
        <select
          id="basket-per-page"
          v-model.number="pager.perPage.value"
          class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
        >
          <option :value="10">10 / hal</option>
          <option :value="25">25 / hal</option>
          <option :value="50">50 / hal</option>
        </select>
      </div>
      <PaginationBar
        class="border-t-0 px-0 py-0"
        :page="pager.page.value"
        :per-page="pager.perPage.value"
        :total="pager.total.value"
        :total-pages="pager.totalPages.value"
        @update:page="pager.page.value = $event"
      />
    </div>

    <!-- Modal Konfirmasi Karantina Massal -->
    <div v-if="showQuarantineConfirm" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Konfirmasi Karantina Massal</h3>
        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
          Sebanyak <strong>{{ selectedIds.length }} koleksi</strong> akan dipindahkan ke Karantina Koleksi, disembunyikan dari OPAC, dan dikeluarkan dari keranjang. Lanjutkan?
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button type="button" class="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold dark:border-slate-700" @click="showQuarantineConfirm = false">
            Batal
          </button>
          <button
            type="button"
            :disabled="batchMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
            @click="batchMutation.mutate('quarantine')"
          >
            {{ batchMutation.isPending.value ? 'Memproses...' : 'Ya, Karantina' }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
