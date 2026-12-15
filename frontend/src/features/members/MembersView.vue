<script setup lang="ts">
import { computed, defineAsyncComponent, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Eye, Search, ShieldCheck, Printer, Trash2, UserPlus, X } from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'

const MemberEntryPanel = defineAsyncComponent(() => import('./MemberEntryPanel.vue'))
const MemberImportPanel = defineAsyncComponent(() => import('./MemberImportPanel.vue'))
const MemberDonationsPanel = defineAsyncComponent(() => import('./MemberDonationsPanel.vue'))
const MemberRenewalsPanel = defineAsyncComponent(() => import('./MemberRenewalsPanel.vue'))
const MemberBasketPanel = defineAsyncComponent(() => import('./MemberBasketPanel.vue'))

type MemberTab = 'entry' | 'list' | 'import' | 'donations' | 'renewals' | 'basket'

const route = useRoute()
const queryClient = useQueryClient()
const toast = useToast()

const activeTab = computed<MemberTab>(() => {
  const t = String(route.query.tab ?? 'list')
  if (t === 'entry' || t === 'import' || t === 'donations' || t === 'renewals' || t === 'basket') {
    return t
  }
  return 'list'
})

const tabMeta = computed(() => {
  switch (activeTab.value) {
    case 'entry':
      return { title: 'Entri Anggota', subtitle: 'Formulir pendaftaran anggota baru perpustakaan.' }
    case 'import':
      return { title: 'Import Data dari Excel', subtitle: 'Unggah data anggota massal dari template Excel.' }
    case 'donations':
      return { title: 'Daftar Sumbangan', subtitle: 'Kelola daftar dan entri sumbangan koleksi dari anggota.' }
    case 'renewals':
      return { title: 'Daftar Perpanjangan', subtitle: 'Pantau masa berlaku dan perpanjang keanggotaan.' }
    case 'basket':
      return { title: 'Keranjang Anggota', subtitle: 'Proses massal (aktivasi, perpanjangan, cetak kartu) anggota terpilih.' }
    default:
      return { title: 'Daftar Anggota', subtitle: 'Kelola data anggota, jenis anggota, dan status keanggotaan.' }
  }
})

const search = ref('')
const statusFilter = ref('')
const page = ref(1)
const perPage = ref(10)

const queryKey = computed(() => ['members', { page: page.value, per_page: perPage.value, search: search.value, status: statusFilter.value }])

const { data, isLoading, isError, error, refetch } = useQuery({
  queryKey,
  enabled: computed(() => activeTab.value === 'list'),
  queryFn: () =>
    memberService.list({
      page: page.value,
      per_page: perPage.value,
      search: search.value.trim() || undefined,
      status: statusFilter.value || undefined,
    }),
})

const clearSuspendMutation = useMutation({
  mutationFn: (id: number) => memberService.clearSuspend(id),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['members'] }),
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => memberService.remove(id),
  onSuccess: (res) => {
    toast.success('Anggota dihapus', res.message)
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menghapus anggota.',
    }
  },
})

function confirmDeleteMember(m: { id: number; fullname: string; active_loans_count: number }): void {
  actionFeedback.value = null
  if (m.active_loans_count > 0) {
    actionFeedback.value = {
      type: 'error',
      message: `Anggota "${m.fullname}" tidak dapat dihapus karena masih memiliki ${m.active_loans_count} pinjaman aktif.`,
    }
    return
  }
  if (window.confirm(`Hapus anggota "${m.fullname}"? Tindakan ini tidak dapat dibatalkan.`)) {
    deleteMutation.mutate(m.id)
  }
}

const detailDialogRef = ref<HTMLDialogElement | null>(null)
const detailMember = ref<Record<string, unknown> | null>(null)
const detailLoading = ref(false)

async function openMemberDetail(id: number): Promise<void> {
  detailLoading.value = true
  detailMember.value = null
  detailDialogRef.value?.showModal()
  try {
    const res = await memberService.get(id)
    detailMember.value = res.data
  } catch (err) {
    detailDialogRef.value?.close()
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memuat detail anggota.',
    }
  } finally {
    detailLoading.value = false
  }
}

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

function statusVariant(statusId: number) {
  if (statusId === 3) return 'success'
  if (statusId === 5) return 'danger'
  return 'warning'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">{{ tabMeta.title }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          {{ tabMeta.subtitle }}
        </p>
      </div>

      <RouterLink
        v-if="activeTab === 'list'"
        to="/backoffice/members?tab=entry"
        class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]"
      >
        <UserPlus class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Entri Anggota Baru</span>
      </RouterLink>
    </div>

    <MemberEntryPanel v-if="activeTab === 'entry'" />
    <MemberImportPanel v-else-if="activeTab === 'import'" />
    <MemberDonationsPanel v-else-if="activeTab === 'donations'" />
    <MemberRenewalsPanel v-else-if="activeTab === 'renewals'" />
    <MemberBasketPanel v-else-if="activeTab === 'basket'" />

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
                  <th scope="col" class="px-5 py-3 font-medium">Member Number</th>
                  <th scope="col" class="px-5 py-3 font-medium">Nama &amp; Kontak</th>
                  <th scope="col" class="px-5 py-3 font-medium">Jenis Anggota</th>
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
                  <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold">{{ m.member_no }}</td>
                  <td class="px-5 py-3">
                    <p class="font-medium">{{ m.fullname }}</p>
                    <p class="text-xs text-slate-500">{{ m.identity_no }} • {{ m.email ?? '-' }}</p>
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 text-xs">{{ m.jenis_anggota_label ?? 'Umum' }}</td>
                  <td class="whitespace-nowrap px-5 py-3">
                    <StatusBadge :variant="statusVariant(m.status_id)" :label="m.status_label" />
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">{{ m.end_date ?? '-' }}</td>
                  <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums">
                    {{ m.active_loans_count }} / {{ m.max_quota }}
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="openMemberDetail(m.id)"
                      >
                        <Eye class="h-3.5 w-3.5" />
                        Detail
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
                      <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300"
                        @click="openMemberCardPrint(m.id)"
                      >
                        <Printer class="h-3.5 w-3.5" />
                        Kartu
                      </button>
                      <button
                        type="button"
                        :disabled="m.active_loans_count > 0 || deleteMutation.isPending.value"
                        :title="m.active_loans_count > 0 ? 'Tidak dapat dihapus karena masih ada pinjaman aktif' : 'Hapus anggota'"
                        class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-medium transition"
                        :class="
                          m.active_loans_count > 0
                            ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-600'
                            : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300'
                        "
                        @click="confirmDeleteMember(m)"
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
            :page="page"
            :per-page="perPage"
            :total="data.meta.total"
            :total-pages="data.meta.total_pages"
            show-per-page
            @update:page="page = $event"
            @update:per-page="perPage = $event; page = 1"
          />
        </template>
      </section>
    </template>

    <PrintPreviewDialog ref="printDialog" />

    <!-- Modal Detail Anggota -->
    <dialog
      ref="detailDialogRef"
      class="m-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
        <h2 class="text-sm font-semibold">Detail Anggota</h2>
        <button
          type="button"
          class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
          @click="detailDialogRef?.close()"
        >
          <X class="h-4 w-4" />
        </button>
      </div>
      <div class="max-h-[75vh] overflow-y-auto p-5 text-xs">
        <div v-if="detailLoading" class="py-8 text-center text-slate-500">Memuat detail anggota...</div>
        <dl v-else-if="detailMember" class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
          <div><dt class="text-slate-400">Member Number</dt><dd class="font-mono font-semibold">{{ detailMember.member_no }}</dd></div>
          <div><dt class="text-slate-400">Nama Lengkap</dt><dd class="font-semibold">{{ detailMember.fullname }}</dd></div>
          <div><dt class="text-slate-400">Jenis / Nomor Identitas</dt><dd class="font-mono">{{ detailMember.identity_type || 'KTP' }} — {{ detailMember.identity_no }}</dd></div>
          <div><dt class="text-slate-400">Tempat / Tanggal Lahir</dt><dd>{{ detailMember.place_of_birth || '-' }}, {{ detailMember.date_of_birth || '-' }}</dd></div>
          <div><dt class="text-slate-400">Jenis Kelamin</dt><dd>{{ detailMember.gender || '-' }}</dd></div>
          <div><dt class="text-slate-400">Jenis Anggota &amp; Status</dt><dd>{{ detailMember.jenis_anggota_label || 'Umum' }} • {{ detailMember.status_label }}</dd></div>
          <div><dt class="text-slate-400">Email &amp; Telepon</dt><dd>{{ detailMember.email || '-' }} • {{ detailMember.phone || '-' }}</dd></div>
          <div><dt class="text-slate-400">Masa Berlaku</dt><dd class="font-mono">{{ detailMember.register_date || '-' }} s.d {{ detailMember.end_date || '-' }}</dd></div>
          <div class="sm:col-span-2"><dt class="text-slate-400">Alamat</dt><dd>{{ [detailMember.address, detailMember.city, detailMember.province].filter(Boolean).join(', ') || '-' }}</dd></div>
          <div><dt class="text-slate-400">Institusi / Unit Kerja</dt><dd>{{ detailMember.institution_name || '-' }} ({{ detailMember.unit_kerja || '-' }})</dd></div>
          <div><dt class="text-slate-400">Kontak Darurat</dt><dd>{{ detailMember.emergency_name || '-' }} ({{ detailMember.emergency_phone || '-' }})</dd></div>
          <div class="sm:col-span-2">
            <dt class="text-slate-400">Pinjaman Aktif</dt>
            <dd class="mt-1">
              <span v-if="!Array.isArray(detailMember.active_loans) || detailMember.active_loans.length === 0" class="text-slate-500">Tidak ada pinjaman aktif.</span>
              <ul v-else class="list-disc space-y-1 pl-4">
                <li v-for="(loan, i) in (detailMember.active_loans as Array<{ title?: string; barcode?: string; due_date?: string }>)" :key="i">
                  {{ loan.title || '-' }} (<code>{{ loan.barcode }}</code> • Jatuh tempo: {{ loan.due_date }})
                </li>
              </ul>
            </dd>
          </div>
        </dl>
      </div>
    </dialog>
  </div>
</template>
