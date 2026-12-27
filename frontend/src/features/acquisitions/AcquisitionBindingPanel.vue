<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { BookCopy, Eye, Loader2, Plus, Search, Trash2, Unlink, X } from 'lucide-vue-next'
import { bindingService, type BindingCollectionItem } from '@/services/bindingService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const confirmDeleteId = ref<string | null>(null)

const bindingsQuery = useQuery({
  queryKey: computed(() => ['acquisition-bindings', search.value]),
  queryFn: () => bindingService.list(search.value),
})
const bundles = computed(() => bindingsQuery.data.value?.data ?? [])
const pager = useClientPagination(bundles, 10)

// --- Create Modal ---
const showCreateModal = ref(false)
const showAddItemsModal = ref(false)
const currentYear = String(new Date().getFullYear())
const createForm = ref({
  tahun_jilid: currentYear,
  nomor_panggil_jilid: '',
  location_name: '',
})
const candidateSearch = ref('')
const selectedDraftItems = ref<BindingCollectionItem[]>([])

const candidatesQuery = useQuery({
  queryKey: computed(() => ['binding-candidates', candidateSearch.value, showCreateModal.value, showAddItemsModal.value]),
  queryFn: () => bindingService.candidates(candidateSearch.value),
  enabled: computed(() => showCreateModal.value || showAddItemsModal.value),
})

function isDraftSelected(id: number): boolean {
  return selectedDraftItems.value.some((item) => item.id === id)
}

function toggleDraftItem(item: BindingCollectionItem) {
  const idx = selectedDraftItems.value.findIndex((i) => i.id === item.id)
  if (idx >= 0) {
    selectedDraftItems.value.splice(idx, 1)
  } else {
    selectedDraftItems.value.push(item)
  }
}

function openCreateModal() {
  createForm.value = { tahun_jilid: currentYear, nomor_panggil_jilid: '', location_name: '' }
  selectedDraftItems.value = []
  candidateSearch.value = ''
  feedback.value = null
  showCreateModal.value = true
}

const createMutation = useMutation({
  mutationFn: () =>
    bindingService.create({
      tahun_jilid: createForm.value.tahun_jilid,
      nomor_panggil_jilid: createForm.value.nomor_panggil_jilid.trim(),
      location_name: createForm.value.location_name.trim() || undefined,
      collection_ids: selectedDraftItems.value.map((i) => i.id),
    }),
  onSuccess: (res) => {
    showCreateModal.value = false
    feedback.value = { type: 'success', message: res.message }
    toast.success('Jilid dibuat', res.message)
    queryClient.invalidateQueries({ queryKey: ['acquisition-bindings'] })
    queryClient.invalidateQueries({ queryKey: ['binding-candidates'] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal membuat jilid baru.',
    }
  },
})

// --- View / Edit Modal ---
const activeBundleId = ref<string | null>(null)
const editForm = ref({ nomor_panggil_jilid: '', location_name: '' })
const addItemIds = ref<number[]>([])

const detailQuery = useQuery({
  queryKey: computed(() => ['acquisition-binding-detail', activeBundleId.value]),
  queryFn: () => bindingService.get(activeBundleId.value as string),
  enabled: computed(() => Boolean(activeBundleId.value)),
})

function openDetail(idJilid: string, callNo: string | null, loc: string | null) {
  activeBundleId.value = idJilid
  editForm.value = { nomor_panggil_jilid: callNo ?? '', location_name: loc ?? '' }
  feedback.value = null
}

function closeDetail() {
  activeBundleId.value = null
  showAddItemsModal.value = false
  addItemIds.value = []
}

const updateMutation = useMutation({
  mutationFn: () =>
    bindingService.update(activeBundleId.value as string, {
      nomor_panggil_jilid: editForm.value.nomor_panggil_jilid.trim(),
      location_name: editForm.value.location_name.trim() || undefined,
    }),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-bindings'] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-binding-detail', activeBundleId.value] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memperbarui jilid.',
    }
  },
})

const addItemsMutation = useMutation({
  mutationFn: () => bindingService.addItems(activeBundleId.value as string, addItemIds.value),
  onSuccess: (res) => {
    showAddItemsModal.value = false
    addItemIds.value = []
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-bindings'] })
    queryClient.invalidateQueries({ queryKey: ['acquisition-binding-detail', activeBundleId.value] })
    queryClient.invalidateQueries({ queryKey: ['binding-candidates'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menambahkan eksemplar ke jilid.',
    }
  },
})

const removeItemMutation = useMutation({
  mutationFn: (collectionId: number) => bindingService.removeItem(activeBundleId.value as string, collectionId),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-bindings'] })
    queryClient.invalidateQueries({ queryKey: ['binding-candidates'] })
    if (res.data.remaining === 0) {
      closeDetail()
    } else {
      queryClient.invalidateQueries({ queryKey: ['acquisition-binding-detail', activeBundleId.value] })
    }
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal melepas eksemplar dari jilid.',
    }
  },
})

const deleteMutation = useMutation({
  mutationFn: (idJilid: string) => bindingService.destroy(idJilid),
  onSuccess: (res) => {
    confirmDeleteId.value = null
    if (activeBundleId.value) closeDetail()
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-bindings'] })
    queryClient.invalidateQueries({ queryKey: ['binding-candidates'] })
  },
  onError: (err) => {
    confirmDeleteId.value = null
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menghapus jilid.',
    }
  },
})

function toggleAddItemId(id: number) {
  const idx = addItemIds.value.indexOf(id)
  if (idx >= 0) addItemIds.value.splice(idx, 1)
  else addItemIds.value.push(id)
}
</script>

<template>
  <div class="space-y-5">
    <div
      v-if="feedback"
      role="status"
      class="flex items-center justify-between rounded-xl border px-4 py-3 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      <span>{{ feedback.message }}</span>
      <button type="button" class="underline" @click="feedback = null">Tutup</button>
    </div>

    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="flex items-center gap-2 text-base font-bold">
            <BookCopy class="h-4 w-4 text-[#008037]" />
            Jilid Koleksi
          </h2>
          <p class="text-xs text-slate-500">Kelompokkan beberapa eksemplar atau edisi serial menjadi satu bundel jilid.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
            <input
              v-model="search"
              type="search"
              placeholder="Cari ID Jilid, judul, barcode..."
              class="h-9 rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
          <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
            @click="openCreateModal"
          >
            <Plus class="h-3.5 w-3.5" />
            Tambah Jilid
          </button>
        </div>
      </div>

      <div tabindex="0" role="region" aria-label="Tabel Jilid Koleksi" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2.5">#</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">ID Jilid</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">Tahun Jilid</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">Nomor Panggil Jilid</th>
              <th scope="col" class="px-3 py-2.5">Data Bibliografis</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Eksemplar</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(b, idx) in pager.paginatedItems.value" :key="b.id_jilid" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ (pager.page.value - 1) * pager.perPage.value + idx + 1 }}
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#008037]">
                {{ b.id_jilid }}
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ b.tahun_jilid ?? '-' }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px]">{{ b.nomor_panggil_jilid ?? '-' }}</td>
              <td class="min-w-60 px-3 py-2.5">
                <p class="font-medium text-slate-900 dark:text-slate-100">{{ b.title ?? '-' }}</p>
                <p class="text-[11px] text-slate-500">
                  {{ b.author ?? '-' }} • {{ b.location_name ?? '-' }}
                </p>
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <StatusBadge variant="primary" :label="`${b.eksemplar} eks`" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <div v-if="confirmDeleteId === b.id_jilid" class="inline-flex items-center gap-1.5">
                  <span class="text-[11px] font-medium text-rose-600">Hapus jilid?</span>
                  <button
                    type="button"
                    class="rounded-md bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
                    @click="deleteMutation.mutate(b.id_jilid)"
                  >
                    Ya
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                    @click="confirmDeleteId = null"
                  >
                    Batal
                  </button>
                </div>
                <div v-else class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                    @click="openDetail(b.id_jilid, b.nomor_panggil_jilid, b.location_name)"
                  >
                    <Eye class="h-3 w-3" />
                    Lihat / Edit
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                    @click="confirmDeleteId = b.id_jilid"
                  >
                    <Trash2 class="h-3 w-3" />
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!bindingsQuery.isLoading.value && pager.paginatedItems.value.length === 0">
              <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                Belum ada bundel jilid koleksi. Klik <strong>Tambah Jilid</strong> untuk menggabungkan beberapa eksemplar ke dalam 1 jilid.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        :page="pager.page.value"
        :per-page="pager.perPage.value"
        :total="pager.total.value"
        :total-pages="pager.totalPages.value"
        @update:page="pager.page.value = $event"
      />
    </section>

    <!-- Modal Tambah Jilid Baru -->
    <div v-if="showCreateModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="flex max-h-[90vh] w-full max-w-3xl flex-col rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
          <h3 class="text-sm font-bold">Tambah Jilid Koleksi Baru</h3>
          <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="showCreateModal = false">
            <X class="h-4 w-4" />
          </button>
        </div>

        <form class="flex-1 space-y-4 overflow-y-auto p-5" @submit.prevent="createMutation.mutate()">
          <div class="grid gap-3 sm:grid-cols-3">
            <div>
              <label class="mb-1 block text-xs font-semibold">Tahun Jilid</label>
              <input v-model="createForm.tahun_jilid" readonly class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-mono text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold">Nomor Panggil Jilid *</label>
              <input v-model="createForm.nomor_panggil_jilid" required placeholder="cth: JLD 633.851 PPK 2026" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-mono outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold">Lokasi Ruang</label>
              <input v-model="createForm.location_name" placeholder="Opsional (cth: Ruang Referensi)" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950" />
            </div>
          </div>

          <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="text-xs font-semibold">Pilih Eksemplar untuk Dijilid ({{ selectedDraftItems.length }} dipilih)</p>
              <div class="relative w-64">
                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input v-model="candidateSearch" type="search" placeholder="Cari barcode, judul, edisi..." class="h-8 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-2.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950" />
              </div>
            </div>

            <div class="max-h-60 overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-700">
              <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800">
                  <tr>
                    <th class="w-10 px-3 py-2">Pilih</th>
                    <th class="px-3 py-2">Barcode</th>
                    <th class="px-3 py-2">No. Induk</th>
                    <th class="px-3 py-2">Judul &amp; Edisi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr
                    v-for="item in candidatesQuery.data.value?.data ?? []"
                    :key="item.id"
                    class="cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50"
                    @click="toggleDraftItem(item)"
                  >
                    <td class="px-3 py-2">
                      <input type="checkbox" :checked="isDraftSelected(item.id)" class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]" @click.stop="toggleDraftItem(item)" />
                    </td>
                    <td class="px-3 py-2 font-mono font-semibold text-[#008037]">{{ item.barcode }}</td>
                    <td class="px-3 py-2 font-mono">{{ item.no_induk ?? '-' }}</td>
                    <td class="px-3 py-2">
                      <p class="font-medium">{{ item.title ?? '-' }}</p>
                      <p v-if="item.serial_edition" class="text-[11px] text-slate-500">Edisi: {{ item.serial_edition }} ({{ item.serial_publish_date ?? '-' }})</p>
                    </td>
                  </tr>
                  <tr v-if="!candidatesQuery.isLoading.value && (candidatesQuery.data.value?.data ?? []).length === 0">
                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">Tidak ada eksemplar bebas yang ditemukan.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
            <button type="button" class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold dark:border-slate-700" @click="showCreateModal = false">Batal</button>
            <button
              type="submit"
              :disabled="selectedDraftItems.length === 0 || !createForm.nomor_panggil_jilid.trim() || createMutation.isPending.value"
              class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
            >
              <Loader2 v-if="createMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
              Simpan Jilid ({{ selectedDraftItems.length }} eks)
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Lihat / Edit Jilid -->
    <div v-if="activeBundleId" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="flex max-h-[90vh] w-full max-w-3xl flex-col rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
          <div>
            <h3 class="text-sm font-bold">Detail Jilid: <span class="font-mono text-[#008037]">{{ activeBundleId }}</span></h3>
            <p class="text-[11px] text-slate-500">{{ detailQuery.data.value?.data.title ?? '-' }}</p>
          </div>
          <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="closeDetail">
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto p-5">
          <form class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50 sm:grid-cols-12" @submit.prevent="updateMutation.mutate()">
            <div class="sm:col-span-5">
              <label class="mb-1 block text-xs font-semibold">Nomor Panggil Jilid *</label>
              <input v-model="editForm.nomor_panggil_jilid" required class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-mono dark:border-slate-700 dark:bg-slate-900" />
            </div>
            <div class="sm:col-span-4">
              <label class="mb-1 block text-xs font-semibold">Lokasi Ruang</label>
              <input v-model="editForm.location_name" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-900" />
            </div>
            <div class="flex items-end sm:col-span-3">
              <button type="submit" :disabled="updateMutation.isPending.value" class="h-9 w-full rounded-lg bg-[#008037] px-3 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60">
                Simpan Perubahan
              </button>
            </div>
          </form>

          <div class="flex items-center justify-between">
            <p class="text-xs font-semibold">Daftar Eksemplar dalam Jilid ({{ detailQuery.data.value?.data.items.length ?? 0 }} eks)</p>
            <button
              type="button"
              class="inline-flex h-8 items-center gap-1 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-3 text-xs font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:border-blue-900 dark:bg-blue-950/40"
              @click="showAddItemsModal = !showAddItemsModal; candidateSearch = ''; addItemIds = []"
            >
              <Plus class="h-3.5 w-3.5" />
              Tambah Koleksi
            </button>
          </div>

          <div v-if="showAddItemsModal" class="space-y-2 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC]/40 p-3 dark:border-blue-900/50 dark:bg-blue-950/20">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <input v-model="candidateSearch" type="search" placeholder="Cari eksemplar bebas..." class="h-8 w-64 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-900" />
              <button
                type="button"
                :disabled="addItemIds.length === 0 || addItemsMutation.isPending.value"
                class="h-8 rounded-lg bg-[#008037] px-3 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
                @click="addItemsMutation.mutate()"
              >
                Tambahkan ({{ addItemIds.length }})
              </button>
            </div>
            <div class="max-h-40 overflow-y-auto rounded border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
              <table class="w-full text-left text-[11px]">
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="cand in candidatesQuery.data.value?.data ?? []" :key="cand.id" class="cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50" @click="toggleAddItemId(cand.id)">
                    <td class="w-8 px-2.5 py-1.5"><input type="checkbox" :checked="addItemIds.includes(cand.id)" @click.stop="toggleAddItemId(cand.id)" /></td>
                    <td class="px-2.5 py-1.5 font-mono font-semibold text-[#008037]">{{ cand.barcode }}</td>
                    <td class="px-2.5 py-1.5">{{ cand.title ?? '-' }} <span v-if="cand.serial_edition" class="text-slate-500">({{ cand.serial_edition }})</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80">
                <tr>
                  <th class="px-3 py-2">#</th>
                  <th class="px-3 py-2">No Barcode</th>
                  <th class="px-3 py-2">No. Induk</th>
                  <th class="px-3 py-2">Data Bibliografis</th>
                  <th class="px-3 py-2">Edisi Serial</th>
                  <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="(item, idx) in detailQuery.data.value?.data.items ?? []" :key="item.id">
                  <td class="px-3 py-2 tabular-nums text-slate-500">{{ idx + 1 }}</td>
                  <td class="px-3 py-2 font-mono font-semibold text-[#008037]">{{ item.barcode }}</td>
                  <td class="px-3 py-2 font-mono">{{ item.no_induk ?? '-' }}</td>
                  <td class="px-3 py-2">{{ item.title ?? '-' }}</td>
                  <td class="px-3 py-2">{{ item.serial_edition ?? '-' }}</td>
                  <td class="px-3 py-2 text-right">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded border border-amber-300 px-2 py-0.5 text-[11px] font-semibold text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-300"
                      @click="removeItemMutation.mutate(item.id)"
                    >
                      <Unlink class="h-3 w-3" />
                      Lepas
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 dark:border-slate-800">
          <div v-if="confirmDeleteId === activeBundleId" class="inline-flex items-center gap-2 text-xs">
            <span class="font-medium text-rose-700 dark:text-rose-300">Hapus jilid &amp; lepas semua eksemplar?</span>
            <button
              type="button"
              :disabled="deleteMutation.isPending.value"
              class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
              @click="deleteMutation.mutate(activeBundleId as string)"
            >
              Ya, Hapus
            </button>
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300"
              @click="confirmDeleteId = null"
            >
              Batal
            </button>
          </div>
          <button
            v-else
            type="button"
            :disabled="deleteMutation.isPending.value"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-rose-200 px-3 text-xs font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-900/50 dark:text-rose-400"
            @click="confirmDeleteId = activeBundleId"
          >
            <Trash2 class="h-3.5 w-3.5" />
            Hapus Jilid (Lepas Semua)
          </button>
          <button type="button" class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold dark:border-slate-700" @click="closeDetail">
            Selesai
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
