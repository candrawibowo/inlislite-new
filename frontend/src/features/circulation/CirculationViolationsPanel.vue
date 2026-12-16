<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { CheckCircle2, Plus, Search, Trash2, X } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const toast = useToast()

const page = ref(1)
const perPage = ref(10)
const search = ref('')

const violationsQuery = useQuery({
  queryKey: computed(() => ['circulation-violations', page.value, perPage.value, search.value]),
  queryFn: () => circulationService.listViolations({ page: page.value, per_page: perPage.value, search: search.value.trim() || undefined }),
})

const createDialogRef = ref<HTMLDialogElement | null>(null)
const formError = ref('')
const form = ref({
  member_no: '',
  barcode: '',
  loan_id: '',
  violation_type_id: 1 as 1 | 2,
  fine_amount: 0,
  suspend_days: 0,
  paid: false,
  notes: '',
})

const createMutation = useMutation({
  mutationFn: () =>
    circulationService.createViolation({
      member_no: form.value.member_no.trim(),
      barcode: form.value.barcode.trim(),
      loan_id: form.value.loan_id.trim() || undefined,
      violation_type_id: form.value.violation_type_id,
      fine_amount: form.value.fine_amount,
      suspend_days: form.value.suspend_days,
      paid: form.value.paid,
      notes: form.value.notes.trim() || undefined,
    }),
  onSuccess: (res) => {
    toast.success('Tersimpan', res.message)
    createDialogRef.value?.close()
    form.value = { member_no: '', barcode: '', loan_id: '', violation_type_id: 1, fine_amount: 0, suspend_days: 0, paid: false, notes: '' }
    queryClient.invalidateQueries({ queryKey: ['circulation-violations'] })
  },
  onError: (err) => {
    formError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan pelanggaran.'
  },
})

const payMutation = useMutation({
  mutationFn: (id: number) => circulationService.payViolation(id),
  onSuccess: (res) => {
    toast.success('Pelanggaran lunas', res.message)
    queryClient.invalidateQueries({ queryKey: ['circulation-violations'] })
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => circulationService.deleteViolation(id),
  onSuccess: (res) => {
    toast.success('Pelanggaran dihapus', res.message)
    queryClient.invalidateQueries({ queryKey: ['circulation-violations'] })
  },
})

function formatRupiah(amount: number): string {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount)
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div class="relative w-full sm:w-80">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari No. Anggota, Nama, Barcode, Judul..."
          class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          @input="page = 1"
        />
      </div>

      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
        @click="formError = ''; createDialogRef?.showModal()"
      >
        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Tambah</span>
      </button>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">No. Anggota</th>
              <th class="px-4 py-3 font-medium">Nama Lengkap</th>
              <th class="px-4 py-3 font-medium">No. Peminjaman</th>
              <th class="px-4 py-3 font-medium">Nomor Barcode &amp; Judul</th>
              <th class="px-4 py-3 font-medium">Jenis Pelanggaran</th>
              <th class="px-4 py-3 text-right font-medium">Jumlah Denda</th>
              <th class="px-4 py-3 text-right font-medium">Jumlah Suspend</th>
              <th class="px-4 py-3 font-medium">Lunas</th>
              <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="violationsQuery.isLoading.value">
              <td colspan="9" class="px-4 py-8 text-center text-slate-500">Memuat data pelanggaran...</td>
            </tr>
            <tr v-else-if="(violationsQuery.data.value?.data ?? []).length === 0">
              <td colspan="9" class="px-4 py-8 text-center text-slate-500">Tidak ada data pelanggaran.</td>
            </tr>
            <tr v-for="v in violationsQuery.data.value?.data ?? []" :key="v.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold">{{ v.member_no ?? '-' }}</td>
              <td class="px-4 py-3 font-medium">{{ v.member_name ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-3 font-mono">{{ v.loan_id }}</td>
              <td class="px-4 py-3">
                <p class="font-medium">{{ v.title ?? '-' }}</p>
                <p class="font-mono text-[11px] text-slate-500">{{ v.barcode ?? '-' }}</p>
              </td>
              <td class="px-4 py-3">{{ v.violation_type }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-right font-mono tabular-nums">{{ formatRupiah(v.fine_amount) }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ v.suspend_days }} hr</td>
              <td class="px-4 py-3">
                <StatusBadge :variant="v.paid ? 'success' : 'warning'" :label="v.paid ? 'Lunas' : 'Belum'" />
              </td>
              <td class="whitespace-nowrap px-4 py-3 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    v-if="!v.paid"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300"
                    @click="payMutation.mutate(v.id)"
                  >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Lunas
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
                    @click="deleteMutation.mutate(v.id)"
                  >
                    <Trash2 class="h-3.5 w-3.5" />
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        v-if="violationsQuery.data.value"
        :page="page"
        :per-page="perPage"
        :total="violationsQuery.data.value.meta.total"
        :total-pages="violationsQuery.data.value.meta.total_pages"
        show-per-page
        @update:page="page = $event"
        @update:per-page="perPage = $event; page = 1"
      />
    </section>

    <!-- Modal Create Pelanggaran -->
    <dialog
      ref="createDialogRef"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
        <h3 class="text-sm font-semibold">Tambah Data Pelanggaran</h3>
        <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="createDialogRef?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <form class="space-y-3 p-5 text-xs" @submit.prevent="createMutation.mutate()">
        <div v-if="formError" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-rose-700">{{ formError }}</div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mb-1 block font-semibold">No. Anggota <span class="text-rose-500">*</span></label>
            <input v-model="form.member_no" required placeholder="MBR..." class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block font-semibold">Nomor Barcode <span class="text-rose-500">*</span></label>
            <input v-model="form.barcode" required placeholder="B0001..." class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block font-semibold">No. Peminjaman</label>
            <input v-model="form.loan_id" placeholder="Opsional" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block font-semibold">Jenis Pelanggaran <span class="text-rose-500">*</span></label>
            <select v-model.number="form.violation_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950">
              <option :value="1">Keterlambatan</option>
              <option :value="2">Kerusakan / Hilang</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block font-semibold">Jumlah Denda (Rp)</label>
            <input v-model.number="form.fine_amount" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block font-semibold">Jumlah Suspend (Hari)</label>
            <input v-model.number="form.suspend_days" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <label class="inline-flex items-center gap-2 pt-1 font-medium">
          <input v-model="form.paid" type="checkbox" class="rounded border-slate-300 text-[#2563EB]" />
          <span>Sudah Lunas (Paid)</span>
        </label>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
          <button type="button" class="rounded-lg border border-slate-300 px-3.5 py-1.5" @click="createDialogRef?.close()">Batal</button>
          <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-1.5 font-semibold text-white hover:bg-[#1D4ED8]">Simpan</button>
        </div>
      </form>
    </dialog>
  </div>
</template>
