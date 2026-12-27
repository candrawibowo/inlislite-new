<script setup lang="ts">
import { computed, defineAsyncComponent, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { ChevronDown, Eye, Search, ShieldCheck, Printer, Trash2, UserPlus } from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import { useMemberBasket } from '@/composables/useMemberBasket'
import { encodeCode128B } from '@/utils/code128'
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
const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()
const { basketList, addToBasket } = useMemberBasket()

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

const confirmDeleteTarget = ref<{ id: number; fullname: string; active_loans_count: number } | null>(null)

function confirmDeleteMember(m: { id: number; fullname: string; active_loans_count: number }): void {
  actionFeedback.value = null
  if (m.active_loans_count > 0) {
    actionFeedback.value = {
      type: 'error',
      message: `Anggota "${m.fullname}" tidak dapat dihapus karena masih memiliki ${m.active_loans_count} pinjaman aktif.`,
    }
    return
  }
  confirmDeleteTarget.value = m
}

function openMemberDetail(id: number): void {
  router.push({ name: 'member-detail', params: { id } })
}

// Selection & Bulk Actions
type BulkMemberAction = 'activate' | 'extend' | 'print_front' | 'print_back' | 'add_basket'

const BULK_ACTIONS: Array<{ value: BulkMemberAction; label: string }> = [
  { value: 'activate', label: 'Aktivasi' },
  { value: 'extend', label: 'Perpanjangan Masa Berlaku Anggota' },
  { value: 'print_front', label: 'Cetak kartu anggota' },
  { value: 'print_back', label: 'Cetak kartu belakang' },
  { value: 'add_basket', label: 'Masukan ke keranjang anggota' },
]

const selectedIds = ref<number[]>([])
const actionMenuOpen = ref(false)
const actionSearch = ref('')
const extendModalOpen = ref(false)
const extendMonths = ref(12)
const isPrintingBatch = ref(false)

const currentRows = computed(() => data.value?.data ?? [])
const allCurrentSelected = computed(
  () => currentRows.value.length > 0 && currentRows.value.every((m) => selectedIds.value.includes(m.id)),
)
const filteredBulkActions = computed(() => {
  const q = actionSearch.value.trim().toLowerCase()
  if (!q) return BULK_ACTIONS
  return BULK_ACTIONS.filter((a) => a.label.toLowerCase().includes(q))
})

function toggleSelectAll(): void {
  if (allCurrentSelected.value) {
    const pageIds = new Set(currentRows.value.map((m) => m.id))
    selectedIds.value = selectedIds.value.filter((id) => !pageIds.has(id))
  } else {
    const merged = new Set([...selectedIds.value, ...currentRows.value.map((m) => m.id)])
    selectedIds.value = Array.from(merged)
  }
}

function toggleSelectRow(id: number): void {
  if (selectedIds.value.includes(id)) {
    selectedIds.value = selectedIds.value.filter((i) => i !== id)
  } else {
    selectedIds.value = [...selectedIds.value, id]
  }
}

function escapeHtml(value: unknown): string {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

const batchMutation = useMutation({
  mutationFn: (payload: { action: 'activate' | 'extend'; member_ids: number[]; extend_months?: number }) =>
    memberService.batchAction(payload),
  onSuccess: (res) => {
    toast.success('Aksi massal berhasil', res.message || 'Data anggota terpilih berhasil diperbarui.')
    selectedIds.value = []
    extendModalOpen.value = false
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
    queryClient.invalidateQueries({ queryKey: ['member-detail'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menjalankan aksi massal.',
    }
  },
})

function buildBarcodeSvg(value: unknown): string {
  const clean = String(value ?? '').trim()
  if (!clean) return ''
  const encoded = encodeCode128B(clean)
  const rects = encoded.bars
    .map((b) => `<rect x="${b.x}" y="0" width="${b.w}" height="28" fill="#0f172a"/>`)
    .join('')
  return `<svg viewBox="0 0 ${encoded.width} 28" class="barcode" xmlns="http://www.w3.org/2000/svg">${rects}</svg>`
}

function getInitials(value: unknown): string {
  const clean = String(value ?? 'A').trim()
  if (!clean) return 'A'
  const parts = clean.split(/\s+/)
  return parts.length >= 2
    ? `${parts[0][0]}${parts[1][0]}`.toUpperCase()
    : clean.slice(0, 2).toUpperCase()
}

function openBatchPrintWindow(title: string, bodyHtml: string): void {
  const win = window.open('', '_blank', 'width=960,height=720')
  if (!win) {
    actionFeedback.value = { type: 'error', message: 'Pop-up diblokir browser. Izinkan pop-up untuk mencetak kartu.' }
    return
  }
  win.document.open()
  win.document.write(`<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>${escapeHtml(title)}</title>
  <style>
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    @page { size: A4 portrait; margin: 8mm; }
    body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; margin: 0; padding: 0; color: #0f172a; background: #fff; }
    .grid { display: grid; grid-template-columns: repeat(2, 85.6mm); gap: 6mm 6mm; justify-content: center; }
    .card { width: 85.6mm; height: 54mm; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; page-break-inside: avoid; break-inside: avoid; background: #fff; }
    .card-head { background: #005223; color: #fff; padding: 6px 10px; display: flex; justify-content: space-between; align-items: center; }
    .card-eyebrow { font-size: 5.5px; letter-spacing: 0.9px; text-transform: uppercase; color: #bfdbfe; font-weight: 600; }
    .card-title { font-size: 8px; font-weight: 700; color: #fff; line-height: 1.2; }
    .badge { font-size: 6px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 2px 6px; border-radius: 999px; background: rgba(52, 211, 153, 0.22); color: #d1fae5; border: 1px solid rgba(167, 243, 208, 0.35); }
    .accent { height: 2.5px; background: #10b981; width: 100%; }
    .body { flex: 1; display: flex; align-items: center; gap: 8px; padding: 7px 10px; }
    .avatar { width: 14mm; height: 17mm; border-radius: 6px; background: #eff6ff; border: 1px solid #dbeafe; color: #005223; display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0; }
    .avatar-init { font-size: 12px; font-weight: 800; line-height: 1; }
    .avatar-sub { font-size: 4.5px; letter-spacing: 0.8px; text-transform: uppercase; color: #008037; margin-top: 2px; font-weight: 700; }
    .info { min-width: 0; flex: 1; }
    .fullname { font-size: 9.5px; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .type-pill { display: inline-block; margin-top: 2px; background: #f1f5f9; color: #334155; font-size: 6.2px; font-weight: 600; padding: 1.5px 5px; border-radius: 4px; }
    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-top: 5px; }
    .meta-lbl { font-size: 5px; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; display: block; }
    .meta-val { font-family: ui-monospace, monospace; font-size: 6.8px; font-weight: 700; color: #005223; }
    .rules { margin: 0; padding: 7px 10px 4px 20px; font-size: 6.4px; line-height: 1.45; color: #334155; flex: 1; }
    .rules li { margin-bottom: 2.5px; }
    .foot { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 4px 10px; display: flex; justify-content: space-between; align-items: center; }
    .foot-txt { font-size: 5.5px; color: #64748b; line-height: 1.3; }
    .foot-id { font-family: ui-monospace, monospace; font-size: 6px; font-weight: 600; color: #334155; }
    .barcode { height: 6.5mm; width: 32mm; flex-shrink: 0; }
    .sign { width: 18mm; border-bottom: 1px solid #94a3b8; margin-top: 8px; }
    @media print { body { padding: 0; } }
  </style>
</head>
<body>${bodyHtml}</body>
</html>`)
  win.document.close()
  win.focus()
  win.print()
}

async function printBatchCards(side: 'front' | 'back'): Promise<void> {
  isPrintingBatch.value = true
  actionFeedback.value = null
  try {
    if (side === 'back') {
      const cardsHtml = selectedIds.value
        .map(
          () => `<div class="card">
            <div>
              <div class="card-head">
                <div class="card-title" style="text-transform:uppercase;letter-spacing:0.6px;font-size:6.8px;">Ketentuan Kartu Anggota</div>
                <span style="font-size:6px;color:#6ee7b7;font-weight:700;">Iopri Library</span>
              </div>
              <div class="accent"></div>
            </div>
            <ol class="rules">
              <li>Kartu ini bersifat pribadi, tidak dapat dipindahtangankan, dan wajib dibawa saat meminjam koleksi.</li>
              <li>Batas masa pinjam: <strong>Umum &amp; Mahasiswa/Pelajar 3 hari</strong>; <strong>Staff/Karyawan Kantor PPKS 14 hari</strong>.</li>
              <li>Pemegang kartu bertanggung jawab penuh atas koleksi yang dipinjam hingga dikembalikan.</li>
              <li>Jika ditemukan, mohon dikembalikan ke Perpustakaan Pusat Penelitian Kelapa Sawit.</li>
            </ol>
            <div class="foot">
              <div class="foot-txt"><strong>Perpustakaan PPKS</strong><br/>Medan, Sumatera Utara</div>
              <div style="text-align:right;"><span class="foot-txt">Petugas</span><div class="sign"></div></div>
            </div>
          </div>`,
        )
        .join('')
      openBatchPrintWindow('Cetak Kartu Anggota (Belakang)', `<div class="grid">${cardsHtml}</div>`)
      return
    }

    const results = await Promise.all(selectedIds.value.map((id) => adminMediaService.getMemberCardPrint(id)))
    const cardsHtml = results
      .map((res) => {
        const d = (res.data ?? {}) as Record<string, unknown>
        return `<div class="card">
          <div>
            <div class="card-head">
              <div style="min-width:0;flex:1;padding-right:6px;">
                <div class="card-eyebrow">Kartu Anggota Perpustakaan</div>
                <div class="card-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(d.library_name || 'Perpustakaan Pusat Penelitian Kelapa Sawit')}</div>
              </div>
              <span class="badge" style="flex-shrink:0;">${escapeHtml(d.status_label || 'Aktif')}</span>
            </div>
            <div class="accent"></div>
          </div>
          <div class="body">
            <div class="avatar">
              <span class="avatar-init">${escapeHtml(getInitials(d.fullname))}</span>
              <span class="avatar-sub">Anggota</span>
            </div>
            <div class="info">
              <div class="fullname">${escapeHtml(d.fullname || '-')}</div>
              <span class="type-pill">${escapeHtml(d.jenis_anggota_label || 'Umum')}</span>
              <div class="meta">
                <div><span class="meta-lbl">No. Anggota</span><span class="meta-val">${escapeHtml(d.member_no || '-')}</span></div>
                <div><span class="meta-lbl">Berlaku s.d.</span><span class="meta-val" style="color:#0f172a;">${escapeHtml(d.end_date || '-')}</span></div>
              </div>
            </div>
          </div>
          <div class="foot">
            <div class="foot-txt">Iopri Library • PPKS<br/><span class="foot-id">ID: ${escapeHtml(d.identity_no || '-')}</span></div>
            ${buildBarcodeSvg(d.member_no)}
          </div>
        </div>`
      })
      .join('')
    openBatchPrintWindow('Cetak Kartu Anggota', `<div class="grid">${cardsHtml}</div>`)
  } catch (err) {
    actionFeedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memuat data cetak kartu anggota.',
    }
  } finally {
    isPrintingBatch.value = false
  }
}

function handleBulkAction(action: BulkMemberAction): void {
  actionMenuOpen.value = false
  actionSearch.value = ''
  actionFeedback.value = null

  if (selectedIds.value.length === 0) {
    actionFeedback.value = {
      type: 'error',
      message: 'Pilih minimal satu anggota terlebih dahulu menggunakan kotak centang.',
    }
    return
  }

  if (action === 'activate') {
    batchMutation.mutate({ action: 'activate', member_ids: [...selectedIds.value] })
  } else if (action === 'extend') {
    extendMonths.value = 12
    extendModalOpen.value = true
  } else if (action === 'print_front') {
    void printBatchCards('front')
  } else if (action === 'print_back') {
    void printBatchCards('back')
  } else if (action === 'add_basket') {
    const selectedRows = currentRows.value.filter((m) => selectedIds.value.includes(m.id))
    let added = 0
    for (const m of selectedRows) {
      const existed = basketList.value.some((b) => b.id === m.id)
      if (!existed) {
        addToBasket({
          id: m.id,
          member_no: m.member_no,
          fullname: m.fullname,
          identity_no: m.identity_no ?? null,
          status_label: m.status_label,
          end_date: m.end_date ?? null,
        })
        added++
      }
    }
    toast.success(
      'Ditambahkan ke keranjang',
      added > 0
        ? `${added} anggota ditambahkan ke keranjang anggota.`
        : 'Semua anggota yang dipilih sudah ada di keranjang.',
    )
    selectedIds.value = []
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
        class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#006B2E]"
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

      <!-- Filters & Bulk Action Toolbar -->
      <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
          <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="search"
            type="search"
            placeholder="Cari nomor anggota, nama, NIK, atau email..."
            aria-label="Cari Anggota"
            class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-10 pr-3.5 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-900"
            @input="page = 1"
          />
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <select
            v-model="statusFilter"
            aria-label="Filter Status Anggota"
            class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
            @change="page = 1"
          >
            <option value="">Semua Status</option>
            <option value="3">Aktif</option>
            <option value="5">Suspend</option>
            <option value="1">Pending</option>
          </select>

          <!-- Searchable Bulk Action Dropdown -->
          <div class="relative">
            <button
              type="button"
              :disabled="batchMutation.isPending.value || isPrintingBatch"
              class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
              @click.stop="actionMenuOpen = !actionMenuOpen"
            >
              <span>Aksi{{ selectedIds.length > 0 ? ` (${selectedIds.length})` : '' }}</span>
              <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform" :class="actionMenuOpen ? 'rotate-180' : ''" />
            </button>

            <div v-if="actionMenuOpen" class="fixed inset-0 z-20" @click="actionMenuOpen = false" />
            <div
              v-if="actionMenuOpen"
              role="menu"
              class="absolute right-0 z-30 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-900"
            >
              <div class="relative mb-1.5">
                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="actionSearch"
                  type="text"
                  placeholder="Cari aksi..."
                  aria-label="Cari aksi anggota"
                  class="h-8 w-full rounded-lg border border-slate-200 bg-slate-50 pl-8 pr-2.5 text-xs outline-none focus:border-[#008037] focus:bg-white dark:border-slate-700 dark:bg-slate-800"
                />
              </div>

              <button
                v-for="item in filteredBulkActions"
                :key="item.value"
                type="button"
                role="menuitem"
                class="flex w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-[#008037] hover:text-white dark:text-slate-200 dark:hover:bg-[#008037]"
                @click="handleBulkAction(item.value)"
              >
                {{ item.label }}
              </button>
              <p v-if="filteredBulkActions.length === 0" class="px-3 py-2 text-xs text-slate-400">
                Aksi tidak ditemukan.
              </p>
            </div>
          </div>

          <span
            v-if="selectedIds.length > 0"
            class="inline-flex h-9 items-center rounded-lg bg-[#E6F4EC] px-3 text-xs font-semibold text-[#005223] dark:bg-blue-950/40 dark:text-emerald-300"
          >
            {{ selectedIds.length }} dipilih
            <button type="button" class="ml-2 underline hover:text-blue-900 dark:hover:text-white" @click="selectedIds = []">
              Reset
            </button>
          </span>
        </div>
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
                  <th scope="col" class="w-10 px-4 py-3 text-center">
                    <input
                      type="checkbox"
                      :checked="allCurrentSelected"
                      aria-label="Pilih semua anggota di halaman ini"
                      class="h-4 w-4 rounded border-slate-300 text-[#008037] focus:ring-[#008037]"
                      @change="toggleSelectAll"
                    />
                  </th>
                  <th scope="col" class="px-5 py-3 font-medium">Member Number</th>
                  <th scope="col" class="px-5 py-3 font-medium">Nama &amp; Kontak</th>
                  <th scope="col" class="px-5 py-3 font-medium">Jenis Anggota</th>
                  <th scope="col" class="px-5 py-3 font-medium">Berlaku Hingga</th>
                  <th scope="col" class="px-5 py-3 font-medium">Pinjaman Aktif</th>
                  <th scope="col" class="px-5 py-3 text-center font-medium">Status</th>
                  <th scope="col" class="px-5 py-3 text-center font-medium">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr
                  v-for="m in data.data"
                  :key="m.id"
                  class="align-middle hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                  :class="selectedIds.includes(m.id) ? 'bg-[#E6F4EC]/40 dark:bg-blue-950/20' : ''"
                >
                  <td class="px-4 py-3 text-center">
                    <input
                      type="checkbox"
                      :checked="selectedIds.includes(m.id)"
                      :aria-label="`Pilih anggota ${m.fullname}`"
                      class="h-4 w-4 rounded border-slate-300 text-[#008037] focus:ring-[#008037]"
                      @change="toggleSelectRow(m.id)"
                    />
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold">{{ m.member_no }}</td>
                  <td class="px-5 py-3">
                    <button
                      type="button"
                      class="text-left font-medium text-slate-900 hover:text-[#008037] hover:underline dark:text-white dark:hover:text-blue-400"
                      @click="openMemberDetail(m.id)"
                    >
                      {{ m.fullname }}
                    </button>
                    <p class="text-xs text-slate-500">{{ m.identity_no }} • {{ m.email ?? '-' }}</p>
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 text-xs">{{ m.jenis_anggota_label ?? 'Umum' }}</td>
                  <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">{{ m.end_date ?? '-' }}</td>
                  <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums">
                    {{ m.active_loans_count }} / {{ m.max_quota }}
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 text-center">
                    <StatusBadge :variant="statusVariant(m.status_id)" :label="m.status_label" />
                  </td>
                  <td class="whitespace-nowrap px-5 py-3 text-center">
                    <div class="inline-flex items-center gap-1.5">
                      <button
                        type="button"
                        class="inline-flex h-7 items-center gap-1 rounded-full border border-[#B3DFC5] bg-[#E6F4EC] px-3 text-xs font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:border-blue-900/60 dark:bg-blue-950/40 dark:text-emerald-300"
                        @click="openMemberDetail(m.id)"
                      >
                        <Eye class="h-3.5 w-3.5" />
                        Lihat Detail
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
                        class="inline-flex items-center gap-1 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-2.5 py-1 text-xs font-medium text-[#006B2E] hover:bg-[#D1EAD9] dark:border-blue-900 dark:bg-blue-950/40 dark:text-emerald-300"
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

    <!-- Modal Perpanjangan Masa Berlaku Anggota Massal -->
    <div
      v-if="extendModalOpen"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="extendModalOpen = false"
    >
      <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Perpanjangan Masa Berlaku Anggota</h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
          Perpanjang masa berlaku untuk <strong>{{ selectedIds.length }}</strong> anggota terpilih.
        </p>
        <div class="mt-4">
          <label for="bulk_extend_months" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Durasi Perpanjangan</label>
          <select
            id="bulk_extend_months"
            v-model.number="extendMonths"
            class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
          >
            <option :value="6">6 Bulan</option>
            <option :value="12">12 Bulan (1 Tahun)</option>
            <option :value="24">24 Bulan (2 Tahun)</option>
          </select>
        </div>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200"
            @click="extendModalOpen = false"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="batchMutation.isPending.value"
            class="h-9 rounded-lg bg-[#008037] px-3.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
            @click="batchMutation.mutate({ action: 'extend', member_ids: [...selectedIds], extend_months: extendMonths })"
          >
            {{ batchMutation.isPending.value ? 'Memproses...' : 'Perpanjang Sekarang' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Hapus Anggota -->
    <div
      v-if="confirmDeleteTarget"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmDeleteTarget = null"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Hapus Anggota?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Data anggota <strong>{{ confirmDeleteTarget.fullname }}</strong> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200"
            @click="confirmDeleteTarget = null"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="deleteMutation.isPending.value"
            class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
            @click="deleteMutation.mutate(confirmDeleteTarget.id); confirmDeleteTarget = null"
          >
            {{ deleteMutation.isPending.value ? 'Menghapus...' : 'Ya, Hapus' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
