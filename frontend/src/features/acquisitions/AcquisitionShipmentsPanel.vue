<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { CheckCircle2, Plus, Send } from 'lucide-vue-next'
import { parity100Service } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const toast = useToast()

const showForm = ref(false)
const form = ref({
  barcode: '',
  from_location: 'Pusat',
  to_location: '',
  notes: '',
})

const transfersQuery = useQuery({
  queryKey: ['acquisition-transfers'],
  queryFn: () => parity100Service.listTransfers(),
})

const items = computed(() => transfersQuery.data.value?.data ?? [])
const pager = useClientPagination(items, 10)

const createMutation = useMutation({
  mutationFn: () =>
    parity100Service.createTransfer({
      barcode: form.value.barcode.trim(),
      from_location: form.value.from_location.trim(),
      to_location: form.value.to_location.trim(),
      notes: form.value.notes.trim() || undefined,
    }),
  onSuccess: (res) => {
    toast.success('Data telah disimpan', res.message)
    form.value = { barcode: '', from_location: 'Pusat', to_location: '', notes: '' }
    showForm.value = false
    queryClient.invalidateQueries({ queryKey: ['acquisition-transfers'] })
  },
  onError: (err) => {
    toast.error('Gagal mencatat pengiriman', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

const receiveMutation = useMutation({
  mutationFn: (id: number) => parity100Service.receiveTransfer(id),
  onSuccess: (res) => {
    toast.success('Pengiriman diterima', res.message)
    queryClient.invalidateQueries({ queryKey: ['acquisition-transfers'] })
  },
  onError: (err) => {
    toast.error('Gagal konfirmasi penerimaan', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="flex items-center gap-2 text-base font-bold">
          <Send class="h-4 w-4 text-[#2563EB]" />
          Pengiriman Koleksi
        </h2>
        <p class="text-xs text-slate-500">Catat pengiriman dan serah-terima koleksi antar lokasi atau cabang perpustakaan.</p>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]"
        @click="showForm = !showForm"
      >
        <Plus class="h-3.5 w-3.5" />
        Buat Pengiriman
      </button>
    </div>

    <form
      v-if="showForm"
      class="grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60 sm:grid-cols-12"
      @submit.prevent="createMutation.mutate()"
    >
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">No. Barcode Koleksi *</label>
        <input
          v-model="form.barcode"
          required
          placeholder="Masukkan No Barcode..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">Lokasi Asal *</label>
        <input
          v-model="form.from_location"
          required
          placeholder="Masukkan lokasi asal..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">Lokasi Tujuan *</label>
        <input
          v-model="form.to_location"
          required
          placeholder="Masukkan lokasi tujuan..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="sm:col-span-3">
        <label class="mb-1 block text-xs font-semibold">Catatan</label>
        <input
          v-model="form.notes"
          placeholder="Catatan pengiriman..."
          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
        />
      </div>
      <div class="flex justify-end gap-2 sm:col-span-12">
        <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold" @click="showForm = false">
          Batal
        </button>
        <button
          type="submit"
          :disabled="createMutation.isPending.value"
          class="rounded-lg bg-[#2563EB] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]"
        >
          {{ createMutation.isPending.value ? 'Mengirim...' : 'Kirim Koleksi' }}
        </button>
      </div>
    </form>

    <div tabindex="0" role="region" aria-label="Tabel Pengiriman Koleksi" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
          <tr>
            <th scope="col" class="px-3 py-2.5">Kode Kirim</th>
            <th scope="col" class="px-3 py-2.5">Barcode &amp; Judul</th>
            <th scope="col" class="px-3 py-2.5">Asal &rarr; Tujuan</th>
            <th scope="col" class="px-3 py-2.5">Status</th>
            <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="tr in pager.paginatedItems.value" :key="tr.id">
            <td class="px-3 py-2.5 font-mono font-semibold text-[#2563EB]">{{ tr.transfer_code }}</td>
            <td class="px-3 py-2.5">
              <p class="font-mono text-[11px] text-slate-500">{{ tr.barcode ?? '-' }}</p>
              <p class="font-medium">{{ tr.title ?? '-' }}</p>
            </td>
            <td class="px-3 py-2.5">{{ tr.from_location }} &rarr; {{ tr.to_location }}</td>
            <td class="px-3 py-2.5">
              <StatusBadge
                :variant="tr.status === 'RECEIVED' ? 'success' : 'warning'"
                :label="tr.status === 'RECEIVED' ? 'Diterima' : 'Dalam Pengiriman'"
              />
            </td>
            <td class="px-3 py-2.5 text-right">
              <button
                v-if="tr.status === 'IN_TRANSIT'"
                type="button"
                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                @click="receiveMutation.mutate(tr.id)"
              >
                <CheckCircle2 class="h-3.5 w-3.5" />
                Terima
              </button>
            </td>
          </tr>
          <tr v-if="!transfersQuery.isLoading.value && pager.paginatedItems.value.length === 0">
            <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat pengiriman koleksi.</td>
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
