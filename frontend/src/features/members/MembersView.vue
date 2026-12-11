<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Search, UserPlus, CalendarPlus, ShieldCheck, Loader2, X, Printer, Upload } from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'
import MemberExtendedPanel from './MemberExtendedPanel.vue'

const route = useRoute()
const queryClient = useQueryClient()
const activeTab = computed<'list' | 'extended'>(() => (route.query.tab === 'extended' ? 'extended' : 'list'))

const search = ref('')
const statusFilter = ref('')
const page = ref(1)

const queryKey = computed(() => ['members', { page: page.value, search: search.value, status: statusFilter.value }])

const { data, isLoading, isError, error, refetch } = useQuery({
  queryKey,
  queryFn: () =>
    memberService.list({
      page: page.value,
      per_page: 10,
      search: search.value.trim() || undefined,
      status: statusFilter.value || undefined,
    }),
})

// Native <dialog> modal for creating a new member
const dialogRef = ref<HTMLDialogElement | null>(null)
const form = ref({
  fullname: '',
  identity_no: '',
  email: '',
  phone: '',
  address: '',
  max_quota: 3,
})
const formError = ref('')

function openCreateModal() {
  formError.value = ''
  dialogRef.value?.showModal()
}

function closeCreateModal() {
  dialogRef.value?.close()
}

const createMutation = useMutation({
  mutationFn: () =>
    memberService.create({
      fullname: form.value.fullname.trim(),
      identity_no: form.value.identity_no.trim(),
      email: form.value.email.trim() || undefined,
      phone: form.value.phone.trim() || undefined,
      address: form.value.address.trim() || undefined,
      max_quota: form.value.max_quota,
    }),
  onSuccess: () => {
    form.value = { fullname: '', identity_no: '', email: '', phone: '', address: '', max_quota: 3 }
    closeCreateModal()
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    formError.value = err instanceof ApiClientError ? err.message : 'Gagal mendaftarkan anggota.'
  },
})

const extendMutation = useMutation({
  mutationFn: (id: number) => memberService.extend(id, 12),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['members'] }),
})

const clearSuspendMutation = useMutation({
  mutationFn: (id: number) => memberService.clearSuspend(id),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['members'] }),
})

const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)
const actionFeedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

async function openMemberCardPrint(id: number) {
  actionFeedback.value = null
  try {
    const res = await adminMediaService.getMemberCardPrint(id)
    printDialog.value?.open('member-card', 'Cetak Kartu Anggota', res.data)
  } catch (err) {
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memuat data kartu anggota.',
    }
  }
}

async function handlePhotoUpload(memberId: number, event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  actionFeedback.value = null
  try {
    await adminMediaService.uploadMemberPhoto(memberId, file)
    actionFeedback.value = { type: 'success', message: 'Foto anggota berhasil diperbarui.' }
    queryClient.invalidateQueries({ queryKey: ['members'] })
  } catch (err) {
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengunggah foto anggota.',
    }
  } finally {
    input.value = ''
  }
}

function statusVariant(statusId: number) {
  if (statusId === 3) return 'success'
  if (statusId === 5) return 'danger'
  return 'warning'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Keanggotaan</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Kelola data anggota, perpanjangan masa berlaku 1-klik, dan status suspend.
        </p>
      </div>

      <button
        v-if="activeTab === 'list'"
        type="button"
        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
        @click="openCreateModal"
      >
        <UserPlus class="h-4 w-4" aria-hidden="true" />
        Daftar Anggota Baru
      </button>
    </div>

    <MemberExtendedPanel v-if="activeTab === 'extended'" />

    <template v-else>
    <div
      v-if="actionFeedback"
      role="status"
      aria-live="polite"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        actionFeedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ actionFeedback.message }}
    </div>

    <!-- Filters -->
    <div class="flex flex-col gap-3 sm:flex-row">
      <div class="relative flex-1">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari nomor anggota, nama, NIK, atau email..."
          aria-label="Cari Anggota"
          class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-10 pr-3.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>

      <select
        v-model="statusFilter"
        aria-label="Filter Status Anggota"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
        @change="page = 1"
      >
        <option value="">Semua Status</option>
        <option value="3">Aktif</option>
        <option value="5">Suspend</option>
        <option value="1">Pending</option>
      </select>
    </div>

    <!-- Table Card -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="isLoading" class="p-8 text-center text-sm text-slate-500">Memuat data anggota...</div>

      <div v-else-if="isError" role="alert" class="p-6 text-center text-sm text-rose-600">
        {{ error instanceof Error ? error.message : 'Gagal memuat data anggota.' }}
        <button type="button" class="ml-2 underline" @click="refetch()">Coba lagi</button>
      </div>

      <div v-else-if="data && data.data.length === 0" class="p-10 text-center text-sm text-slate-500">
        Tidak ada anggota yang sesuai dengan filter pencarian.
      </div>

      <template v-else-if="data">
        <div tabindex="0" role="region" aria-label="Daftar Anggota Perpustakaan" class="table-region">
          <table class="text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
              <tr>
                <th scope="col" class="px-5 py-3 font-medium">No. Anggota</th>
                <th scope="col" class="px-5 py-3 font-medium">Nama & Kontak</th>
                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                <th scope="col" class="px-5 py-3 font-medium">Berlaku Hingga</th>
                <th scope="col" class="px-5 py-3 font-medium">Pinjaman Aktif</th>
                <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr
                v-for="m in data.data"
                :key="m.id"
                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
              >
                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">{{ m.member_no }}</td>
                <td class="px-5 py-3">
                  <p class="font-medium">{{ m.fullname }}</p>
                  <p class="text-xs text-slate-500">{{ m.identity_no }} • {{ m.email ?? '-' }}</p>
                </td>
                <td class="whitespace-nowrap px-5 py-3">
                  <StatusBadge :variant="statusVariant(m.status_id)" :label="m.status_label" />
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-xs">{{ m.end_date }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-xs">
                  {{ m.active_loans_count }} / {{ m.max_quota }}
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                      @click="extendMutation.mutate(m.id)"
                    >
                      <CalendarPlus class="h-3.5 w-3.5" />
                      +12 Bln
                    </button>
                    <button
                      v-if="m.status_id === 5 || m.suspend_until"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300"
                      @click="clearSuspendMutation.mutate(m.id)"
                    >
                      <ShieldCheck class="h-3.5 w-3.5" />
                      Aktifkan
                    </button>
                    <label
                      class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                      <Upload class="h-3.5 w-3.5" />
                      Foto
                      <input type="file" accept="image/*" class="hidden" @change="handlePhotoUpload(m.id, $event)" />
                    </label>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300"
                      @click="openMemberCardPrint(m.id)"
                    >
                      <Printer class="h-3.5 w-3.5" />
                      Kartu
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div
          class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-500 dark:border-slate-800"
        >
          <span>Halaman {{ data.meta.page }} dari {{ data.meta.total_pages }} ({{ data.meta.total }} anggota)</span>
          <div class="flex gap-2">
            <button
              type="button"
              :disabled="page <= 1"
              class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40 dark:border-slate-700"
              @click="page -= 1"
            >
              Sebelumnya
            </button>
            <button
              type="button"
              :disabled="page >= data.meta.total_pages"
              class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40 dark:border-slate-700"
              @click="page += 1"
            >
              Berikutnya
            </button>
          </div>
        </div>
      </template>
    </section>
    </template>

    <!-- Native Accessible Dialog for Registration -->
    <dialog
      ref="dialogRef"
      aria-labelledby="create-member-title"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
        <h2 id="create-member-title" class="text-base font-semibold">Registrasi Anggota Baru</h2>
        <button
          type="button"
          aria-label="Tutup dialog"
          class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
          @click="closeCreateModal"
        >
          <X class="h-4 w-4" />
        </button>
      </div>

      <form class="space-y-4 p-6" @submit.prevent="createMutation.mutate()">
        <div
          v-if="formError"
          role="alert"
          class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
        >
          {{ formError }}
        </div>

        <div>
          <label for="m-fullname" class="mb-1 block text-xs font-medium">Nama Lengkap *</label>
          <input
            id="m-fullname"
            v-model="form.fullname"
            type="text"
            required
            placeholder="Masukkan nama lengkap anggota..."
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label for="m-nik" class="mb-1 block text-xs font-medium">NIK / No. Identitas *</label>
            <input
              id="m-nik"
              v-model="form.identity_no"
              type="text"
              required
              placeholder="Masukkan NIK / No. Identitas..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
          <div>
            <label for="m-quota" class="mb-1 block text-xs font-medium">Kuota Pinjam</label>
            <input
              id="m-quota"
              v-model.number="form.max_quota"
              type="number"
              min="1"
              max="20"
              placeholder="cth: 3"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label for="m-email" class="mb-1 block text-xs font-medium">Email</label>
            <input
              id="m-email"
              v-model="form.email"
              type="email"
              placeholder="nama@email.com"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
          <div>
            <label for="m-phone" class="mb-1 block text-xs font-medium">Telepon</label>
            <input
              id="m-phone"
              v-model="form.phone"
              type="tel"
              placeholder="08xxxxxxxxxx"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
        </div>

        <div>
          <label for="m-address" class="mb-1 block text-xs font-medium">Alamat</label>
          <input
            id="m-address"
            v-model="form.address"
            type="text"
            placeholder="Masukkan alamat lengkap..."
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
            @click="closeCreateModal"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="createMutation.isPending.value"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60"
          >
            <Loader2 v-if="createMutation.isPending.value" class="h-4 w-4 animate-spin" />
            <span>Simpan Anggota</span>
          </button>
        </div>
      </form>
    </dialog>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
