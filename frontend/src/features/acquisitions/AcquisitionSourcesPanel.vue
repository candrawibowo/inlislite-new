<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Plus, Search, Trash2, Building2, Edit3 } from 'lucide-vue-next'
import { parity100Service, type MasterRefItem } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const showForm = ref(false)
const editingId = ref<number | null>(null)
const confirmDeleteId = ref<number | null>(null)
const form = ref({
  code: '',
  name: '',
  address: '',
  phone: '',
  notes: '',
})

const partnersQuery = useQuery({
  queryKey: ['masters', 'partners'],
  queryFn: () => parity100Service.listMasters('partners'),
})

const filtered = computed(() => {
  const items = partnersQuery.data.value?.data.items ?? []
  const q = search.value.trim().toLowerCase()
  if (!q) return items
  return items.filter(
    (item) =>
      item.name.toLowerCase().includes(q) ||
      item.code.toLowerCase().includes(q) ||
      String(item.meta?.address ?? '').toLowerCase().includes(q),
  )
})

const pager = useClientPagination(filtered, 10)

function resetForm() {
  form.value = { code: '', name: '', address: '', phone: '', notes: '' }
  editingId.value = null
  showForm.value = false
}

function openCreateForm() {
  resetForm()
  showForm.value = true
}

function openEditForm(item: MasterRefItem) {
  editingId.value = item.id
  form.value = {
    code: item.code,
    name: item.name,
    address: String(item.meta?.address ?? ''),
    phone: String(item.meta?.phone ?? ''),
    notes: String(item.meta?.notes ?? ''),
  }
  showForm.value = true
}

const saveMutation = useMutation({
  mutationFn: () => {
    const payload = {
      code: form.value.code.trim() || `SRC-${Date.now().toString().slice(-4)}`,
      name: form.value.name.trim(),
      meta: {
        address: form.value.address.trim() || null,
        phone: form.value.phone.trim() || null,
        notes: form.value.notes.trim() || null,
      },
    }
    if (editingId.value !== null) {
      return parity100Service.updateMaster('partners', editingId.value, payload)
    }
    return parity100Service.createMaster('partners', payload)
  },
  onSuccess: () => {
    const isEdit = editingId.value !== null
    toast.success(
      isEdit ? 'Data diperbarui' : 'Data telah disimpan',
      isEdit
        ? 'Nama sumber perolehan berhasil diperbarui.'
        : 'Nama sumber perolehan berhasil ditambahkan.',
    )
    resetForm()
    queryClient.invalidateQueries({ queryKey: ['masters', 'partners'] })
  },
  onError: (err) => {
    toast.error('Gagal menyimpan sumber', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => parity100Service.deleteMaster('partners', id),
  onSuccess: () => {
    confirmDeleteId.value = null
    toast.info('Sumber perolehan dihapus', 'Data berhasil dihapus dari daftar.')
    queryClient.invalidateQueries({ queryKey: ['masters', 'partners'] })
  },
  onError: (err) => {
    toast.error('Gagal menghapus sumber', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="flex items-center gap-2 text-base font-bold">
          <Building2 class="h-4 w-4 text-[#2563EB]" />
          Daftar Nama Sumber Perolehan
        </h2>
        <p class="text-xs text-slate-500">Kelola daftar rekanan, penerbit, dan donatur sumber perolehan koleksi.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
          <input
            v-model="search"
            type="search"
            placeholder="Cari kode, nama sumber, alamat..."
            class="rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          />
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]"
          @click="showForm && editingId === null ? resetForm() : openCreateForm()"
        >
          <Plus class="h-3.5 w-3.5" />
          Tambah Sumber
        </button>
      </div>
    </div>

    <form
      v-if="showForm"
      class="grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60 sm:grid-cols-12"
      @submit.prevent="saveMutation.mutate()"
    >
      <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-semibold">Kode</label>
        <input
          v-model="form.code"
          placeholder="cth: SRC-01"
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-4">
        <label class="mb-1 block text-xs font-semibold">Nama Sumber Perolehan *</label>
        <input
          v-model="form.name"
          required
          placeholder="Masukkan nama toko buku / penerbit / donatur..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">Alamat</label>
        <input
          v-model="form.address"
          placeholder="Masukkan alamat..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">Telepon</label>
        <input
          v-model="form.phone"
          placeholder="Masukkan nomor telepon..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-12">
        <label class="mb-1 block text-xs font-semibold">Catatan</label>
        <input
          v-model="form.notes"
          placeholder="Catatan tambahan rekanan / donatur (opsional)..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="flex justify-end gap-2 sm:col-span-12">
        <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold dark:border-slate-700" @click="resetForm">
          Batal
        </button>
        <button
          type="submit"
          :disabled="saveMutation.isPending.value"
          class="rounded-lg bg-[#2563EB] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-60"
        >
          {{ saveMutation.isPending.value ? 'Menyimpan...' : editingId !== null ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
      </div>
    </form>

    <div tabindex="0" role="region" aria-label="Daftar Nama Sumber Perolehan" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
          <tr>
            <th scope="col" class="px-3 py-2.5">Kode</th>
            <th scope="col" class="px-3 py-2.5">Nama Sumber</th>
            <th scope="col" class="px-3 py-2.5">Alamat</th>
            <th scope="col" class="px-3 py-2.5">Telepon</th>
            <th scope="col" class="px-3 py-2.5">Catatan</th>
            <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="item in pager.paginatedItems.value" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
            <td class="px-3 py-2.5 font-mono font-semibold text-[#2563EB]">{{ item.code }}</td>
            <td class="px-3 py-2.5 font-medium">{{ item.name }}</td>
            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ item.meta?.address || '-' }}</td>
            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ item.meta?.phone || '-' }}</td>
            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ item.meta?.notes || '-' }}</td>
            <td class="whitespace-nowrap px-3 py-2.5 text-right">
              <div v-if="confirmDeleteId === item.id" class="inline-flex items-center gap-1.5">
                <span class="text-[11px] font-medium text-rose-600">Yakin hapus?</span>
                <button
                  type="button"
                  :disabled="deleteMutation.isPending.value"
                  class="rounded-md bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
                  @click="deleteMutation.mutate(item.id)"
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
                  class="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                  @click="openEditForm(item)"
                >
                  <Edit3 class="h-3 w-3" />
                  Edit
                </button>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-md border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                  @click="confirmDeleteId = item.id"
                >
                  <Trash2 class="h-3 w-3" />
                  Hapus
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!partnersQuery.isLoading.value && pager.paginatedItems.value.length === 0">
            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data nama sumber perolehan.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <PaginationBar
      :page="pager.page.value"
      :per-page="pager.perPage"
      :total="pager.total.value"
      :total-pages="pager.totalPages.value"
      @update:page="pager.page.value = $event"
    />
  </section>
</template>
