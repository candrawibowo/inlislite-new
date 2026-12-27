<script setup lang="ts">
import { ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { BookOpen, KeyRound, FileCheck2, Loader2, Printer } from 'lucide-vue-next'
import { supportService } from '@/services/supportService'
import { adminMediaService } from '@/services/adminMediaService'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'

const queryClient = useQueryClient()
const activeTab = ref<'read' | 'locker' | 'deposit'>('read')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

// --- READ ON LOCATION ---
const readBarcode = ref('')
const readMode = ref<'in' | 'out'>('in')
const readMemberNo = ref('')
const readQuery = useQuery({ queryKey: ['read-on-location'], queryFn: () => supportService.listReadOnLocation() })

const scanReadMutation = useMutation({
  mutationFn: () =>
    supportService.scanReadOnLocation({
      barcode: readBarcode.value.trim(),
      mode: readMode.value,
      member_no: readMemberNo.value.trim() || undefined,
    }),
  onSuccess: (res) => {
    readBarcode.value = ''
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['read-on-location'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal memproses scan.' }
  },
})

// --- LOCKER ---
const lockerMemberNo = ref('MBR20260001')
const newLockerForm = ref({ code: '', name: '' })
const lockersQuery = useQuery({ queryKey: ['lockers'], queryFn: () => supportService.listLockers() })

const createLockerMutation = useMutation({
  mutationFn: () => task2Service.createLocker(newLockerForm.value.code, newLockerForm.value.name),
  onSuccess: (res) => {
    newLockerForm.value = { code: '', name: '' }
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['lockers'] })
  },
})

const toggleLockerMaintMutation = useMutation({
  mutationFn: (payload: { id: number; status: 'AVAILABLE' | 'MAINTENANCE' }) =>
    task2Service.updateLockerStatus(payload.id, payload.status),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['lockers'] }),
})

const lockerMutation = useMutation({
  mutationFn: (payload: { locker_id: number; action: 'checkin' | 'checkout' }) =>
    supportService.lockerTransaction({
      locker_id: payload.locker_id,
      action: payload.action,
      member_no: payload.action === 'checkin' ? lockerMemberNo.value.trim() : undefined,
    }),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['lockers'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Transaksi loker gagal.' }
  },
})

// --- DEPOSIT ---
const depositForm = ref({
  publisher_name: '',
  title: '',
  author: '',
  isbn: '',
  deposit_type: 'KARYA_CETAK' as 'KARYA_CETAK' | 'KARYA_REKAM',
  copies: 2,
})
const depositsQuery = useQuery({ queryKey: ['deposits'], queryFn: () => supportService.listDeposits() })

const createDepositMutation = useMutation({
  mutationFn: () =>
    supportService.createDeposit({
      publisher_name: depositForm.value.publisher_name.trim(),
      title: depositForm.value.title.trim(),
      author: depositForm.value.author.trim() || undefined,
      isbn: depositForm.value.isbn.trim() || undefined,
      deposit_type: depositForm.value.deposit_type,
      copies: depositForm.value.copies,
    }),
  onSuccess: (res) => {
    depositForm.value = { publisher_name: '', title: '', author: '', isbn: '', deposit_type: 'KARYA_CETAK', copies: 2 }
    feedback.value = {
      type: 'success',
      message: `Deposit dicatat (${res.data.letter_no}) • Surat Terima Kasih: ${res.data.thank_you_letter_no}`,
    }
    queryClient.invalidateQueries({ queryKey: ['deposits'] })
  },
})

const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)
async function openPrintDeposit(id: number) {
  const res = await adminMediaService.getDepositLetterPrint(id)
  printDialog.value?.open('deposit-letter', 'Surat Tanda Terima Kasih Deposit', res.data)
}
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Layanan Harian &amp; Deposit</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Baca di Tempat (quick-scan), Visual Grid Loker penitipan, dan Serah Simpan Karya Cetak/Rekam (UU No. 4/1990).
      </p>
    </div>

    <div role="tablist" aria-label="Layanan Pendukung" class="inline-flex rounded-xl bg-slate-200/70 p-1 dark:bg-slate-800">
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'read'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium transition"
        :class="activeTab === 'read' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'read'"
      >
        <BookOpen class="h-4 w-4" />
        Baca di Tempat
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'locker'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium transition"
        :class="activeTab === 'locker' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'locker'"
      >
        <KeyRound class="h-4 w-4" />
        Visual Grid Loker
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'deposit'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium transition"
        :class="activeTab === 'deposit' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'deposit'"
      >
        <FileCheck2 class="h-4 w-4" />
        Deposit (UU 4/1990)
      </button>
    </div>

    <div
      v-if="feedback"
      role="status"
      aria-live="polite"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- TAB 1: BACA DI TEMPAT -->
    <section
      v-if="activeTab === 'read'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <form class="grid gap-3 sm:grid-cols-12" @submit.prevent="scanReadMutation.mutate()">
        <select v-model="readMode" aria-label="Mode Scan" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 sm:col-span-3">
          <option value="in">Mode: Catat Dibaca</option>
          <option value="out">Mode: Pengembalian</option>
        </select>
        <input
          v-model="readBarcode"
          required
          placeholder="Scan Barcode Koleksi (cth: B0001)"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 sm:col-span-4"
        />
        <input
          v-model="readMemberNo"
          placeholder="No. Anggota (opsional)"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 sm:col-span-3"
        />
        <button
          type="submit"
          :disabled="scanReadMutation.isPending.value"
          class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E] sm:col-span-2"
        >
          <Loader2 v-if="scanReadMutation.isPending.value" class="h-4 w-4 animate-spin" />
          Proses
        </button>
      </form>

      <div tabindex="0" role="region" aria-label="Riwayat Baca di Tempat" class="table-region">
        <table class="text-left text-sm">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="px-4 py-2.5">Barcode &amp; Judul</th>
              <th scope="col" class="px-4 py-2.5">Anggota</th>
              <th scope="col" class="px-4 py-2.5">Waktu Baca</th>
              <th scope="col" class="px-4 py-2.5">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="item in readQuery.data.value?.data ?? []" :key="item.id">
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ item.title }}</p>
                <p class="font-mono text-xs text-slate-500">{{ item.barcode }}</p>
              </td>
              <td class="px-4 py-2.5 text-xs">{{ item.member_no ?? 'Pengunjung Umum' }}</td>
              <td class="px-4 py-2.5 text-xs">{{ item.read_at }}</td>
              <td class="px-4 py-2.5">
                <StatusBadge :variant="item.is_active ? 'primary' : 'success'" :label="item.is_active ? 'Sedang Dibaca' : 'Dikembalikan'" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- TAB 2: VISUAL GRID LOKER -->
    <section v-else-if="activeTab === 'locker'" class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <label for="locker-member" class="text-xs font-medium text-slate-600 dark:text-slate-300">No. Anggota Check-In:</label>
          <input
            id="locker-member"
            v-model="lockerMemberNo"
            class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-900"
          />
        </div>
        <form class="flex items-center gap-2" @submit.prevent="createLockerMutation.mutate()">
          <input v-model="newLockerForm.code" required placeholder="Kode (cth: L-09)" class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900" />
          <input v-model="newLockerForm.name" required placeholder="Nama Loker" class="w-36 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900" />
          <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700 dark:bg-slate-700">+ Loker</button>
        </form>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="locker in lockersQuery.data.value?.data ?? []"
          :key="locker.id"
          class="rounded-xl border p-4 shadow-xs transition"
          :class="
            locker.status === 'OCCUPIED'
              ? 'border-amber-300 bg-amber-50/50 dark:border-amber-800 dark:bg-amber-950/20'
              : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900'
          "
        >
          <div class="flex items-center justify-between">
            <span class="font-mono text-base font-semibold">{{ locker.code }}</span>
            <StatusBadge :variant="locker.status === 'AVAILABLE' ? 'success' : 'warning'" :label="locker.status" />
          </div>
          <p class="mt-1 text-xs text-slate-500">{{ locker.name }}</p>

          <div v-if="locker.active_transaction" class="mt-3 rounded-lg bg-white/80 p-2 text-xs dark:bg-slate-900/70">
            <p class="font-medium">{{ locker.active_transaction.member_name }}</p>
            <p class="font-mono text-[11px] text-slate-500">{{ locker.active_transaction.member_no }}</p>
          </div>

          <div v-if="locker.status === 'AVAILABLE'" class="mt-4 flex gap-1.5">
            <button
              type="button"
              class="flex-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E]"
              @click="lockerMutation.mutate({ locker_id: locker.id, action: 'checkin' })"
            >
              Pinjam Kunci
            </button>
            <button
              type="button"
              class="rounded-lg border border-slate-200 px-2 py-1.5 text-[11px] text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
              @click="toggleLockerMaintMutation.mutate({ id: locker.id, status: 'MAINTENANCE' })"
            >
              Maint.
            </button>
          </div>
          <button
            v-else-if="locker.status === 'MAINTENANCE'"
            type="button"
            class="mt-4 w-full rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700"
            @click="toggleLockerMaintMutation.mutate({ id: locker.id, status: 'AVAILABLE' })"
          >
            Aktifkan Loker
          </button>
          <button
            v-else
            type="button"
            class="mt-4 w-full rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700"
            @click="lockerMutation.mutate({ locker_id: locker.id, action: 'checkout' })"
          >
            Kembalikan Kunci
          </button>
        </div>
      </div>
    </section>

    <!-- TAB 3: DEPOSIT UU 4/1990 -->
    <div v-else class="grid gap-6 lg:grid-cols-12">
      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
        <h2 class="mb-3 text-base font-semibold">Catat Serah Simpan Baru</h2>
        <form class="space-y-3" @submit.prevent="createDepositMutation.mutate()">
          <div>
            <label class="mb-1 block text-xs font-medium">Penerbit / Produsen *</label>
            <input v-model="depositForm.publisher_name" required placeholder="Masukkan nama penerbit / produsen..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Judul Karya *</label>
            <input v-model="depositForm.title" required placeholder="Masukkan judul karya deposit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-medium">Jenis Deposit</label>
              <select v-model="depositForm.deposit_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                <option value="KARYA_CETAK">Karya Cetak</option>
                <option value="KARYA_REKAM">Karya Rekam</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium">Jumlah Eks</label>
              <input v-model.number="depositForm.copies" type="number" min="1" placeholder="1" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
            </div>
          </div>
          <button
            type="submit"
            :disabled="createDepositMutation.isPending.value"
            class="w-full rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]"
          >
            Simpan &amp; Terbitkan Surat Terima Kasih
          </button>
        </form>
      </section>

      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
        <h2 class="mb-3 text-base font-semibold">Daftar Transaksi Deposit</h2>
        <div tabindex="0" role="region" aria-label="Daftar Deposit" class="table-region">
          <table class="text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
              <tr>
                <th scope="col" class="px-3 py-2">No. Surat / Terima Kasih</th>
                <th scope="col" class="px-3 py-2">Judul &amp; Penerbit</th>
                <th scope="col" class="px-3 py-2">Jenis</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="d in depositsQuery.data.value?.data ?? []" :key="d.id">
                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs">
                  <p>{{ d.letter_no }}</p>
                  <p class="text-[11px] text-emerald-600">{{ d.thank_you_letter_no }}</p>
                </td>
                <td class="px-3 py-2.5">
                  <p class="font-medium">{{ d.title }}</p>
                  <p class="text-xs text-slate-500">{{ d.publisher_name }} • {{ d.copies }} eks</p>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <div class="flex items-center gap-2">
                    <StatusBadge variant="primary" :label="d.deposit_type" />
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                      @click="openPrintDeposit(d.id)"
                    >
                      <Printer class="h-3 w-3" />
                      Surat
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
