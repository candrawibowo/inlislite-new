<script setup lang="ts">
import { ref, computed, defineAsyncComponent, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useQueryClient } from '@tanstack/vue-query'
import { ScanBarcode, CheckCircle2, AlertCircle, Trash2, Loader2, Printer, X } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import { createScanDebouncer, normalizeScannedCode } from '@/utils/barcodeScanner'
import type { CollectionCheck, MemberEligibility, ReturnPreviewItem } from '@/types/api'

const CirculationExtendedPanel = defineAsyncComponent(() => import('./CirculationExtendedPanel.vue'))
const CirculationListPanel = defineAsyncComponent(() => import('./CirculationListPanel.vue'))
const CirculationViolationsPanel = defineAsyncComponent(() => import('./CirculationViolationsPanel.vue'))
const CirculationMemberInfoTabs = defineAsyncComponent(() => import('./CirculationMemberInfoTabs.vue'))
const CirculationShipmentsPanel = defineAsyncComponent(() => import('./CirculationShipmentsPanel.vue'))

type CirculationTab =
  | 'loan'
  | 'loan-continues'
  | 'bookings'
  | 'loan-list'
  | 'extend'
  | 'extend-list'
  | 'return'
  | 'return-continues'
  | 'return-multiple'
  | 'return-list'
  | 'violations'
  | 'opname'
  | 'shipments'

const route = useRoute()
const queryClient = useQueryClient()
const activeTab = computed<CirculationTab>(() => {
  const t = String(route.query.tab ?? 'loan')
  if (t === 'extend') return 'extend-list'
  if (t === 'return' || t === 'return-continues' || t === 'return-multiple') return 'return-list'
  const valid: CirculationTab[] = [
    'loan', 'loan-continues', 'bookings', 'loan-list',
    'extend-list', 'return-list', 'violations', 'opname', 'shipments',
  ]
  return valid.includes(t as CirculationTab) ? (t as CirculationTab) : 'loan'
})

const tabMeta = computed(() => {
  const map: Record<CirculationTab, { title: string; subtitle: string }> = {
    loan: { title: 'Entri Peminjaman', subtitle: 'Scan nomor anggota dan barcode koleksi untuk mencatat peminjaman.' },
    'loan-continues': { title: 'Entri Peminjaman Susulan', subtitle: 'Catat peminjaman susulan dengan penyesuaian tanggal pinjam dan jatuh tempo.' },
    bookings: { title: 'Daftar Koleksi Dipesan', subtitle: 'Kelola antrean koleksi yang dipesan melalui OPAC.' },
    'loan-list': { title: 'Daftar Peminjaman', subtitle: 'Daftar seluruh koleksi yang sedang dipinjam anggota.' },
    extend: { title: 'Entri Perpanjangan', subtitle: 'Perpanjang masa pinjam koleksi berdasarkan barcode.' },
    'extend-list': { title: 'Daftar Perpanjangan', subtitle: 'Riwayat transaksi peminjaman yang pernah diperpanjang.' },
    return: { title: 'Entri Pengembalian', subtitle: 'Scan barcode koleksi untuk pengembalian dan kalkulasi denda otomatis.' },
    'return-continues': { title: 'Entri Pengembalian Susulan', subtitle: 'Catat pengembalian susulan per koleksi.' },
    'return-multiple': { title: 'Entri Pengembalian Multiple', subtitle: 'Proses pengembalian banyak barcode sekaligus dalam satu transaksi.' },
    'return-list': { title: 'Daftar Pengembalian', subtitle: 'Riwayat seluruh koleksi yang telah dikembalikan.' },
    violations: { title: 'Data Pelanggaran', subtitle: 'Daftar denda keterlambatan, suspensi, dan status pelunasan.' },
    opname: { title: 'Stock Opname', subtitle: 'Pemindaian dan pelaporan stok koleksi perpustakaan.' },
    shipments: { title: 'Verifikasi Koleksi Siap Layan', subtitle: 'Verifikasi koleksi siap layan dari pengolahan ke sirkulasi.' },
  }
  return map[activeTab.value]
})

const isLoanTab = computed(() => activeTab.value === 'loan' || activeTab.value === 'loan-continues')
const returnEntryType = ref<'single' | 'continues' | 'multiple'>('single')
const continuesReturnDate = ref(new Date().toISOString().slice(0, 10))
const continuesLoanDate = ref(new Date().toISOString().slice(0, 10))
const continuesDueDate = ref(new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10))
const multipleBarcodesInput = ref('')

watch(
  () => String(route.query.tab ?? ''),
  (raw) => {
    if (raw === 'return-continues') returnEntryType.value = 'continues'
    else if (raw === 'return-multiple') returnEntryType.value = 'multiple'
    else if (raw === 'return') returnEntryType.value = 'single'
  },
  { immediate: true },
)

// --- LOAN STATE (Stateless Cart in Vue, no $_SESSION) ---
const memberNoInput = ref('')
const memberLoading = ref(false)
const eligibility = ref<MemberEligibility | null>(null)
const loanBarcodeInput = ref('')
const loanCart = ref<CollectionCheck[]>([])
const loanSubmitting = ref(false)

// --- RETURN STATE (Unified Return + Violation Atomic Flow) ---
const returnBarcodeInput = ref('')
const returnLoading = ref(false)
const returnItems = ref<
  Array<
    ReturnPreviewItem & {
      fine_amount: number
      suspend_days: number
      paid: boolean
      notes: string
    }
  >
>([])
const returnSubmitting = ref(false)

// --- FEEDBACK ---
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

function showFeedback(type: 'success' | 'error', message: string) {
  feedback.value = { type, message }
}

const scanDebouncer = createScanDebouncer(1200)

async function handleCheckMember() {
  feedback.value = null
  const code = normalizeScannedCode(memberNoInput.value)
  if (!code) return
  memberNoInput.value = code

  memberLoading.value = true
  try {
    const res = await circulationService.checkMemberEligibility(code)
    eligibility.value = res.data
    loanCart.value = []
  } catch (err) {
    eligibility.value = null
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Anggota tidak ditemukan.')
  } finally {
    memberLoading.value = false
  }
}

async function handleAddLoanBarcode() {
  feedback.value = null
  const barcode = normalizeScannedCode(loanBarcodeInput.value)
  if (!barcode || !eligibility.value) return
  if (!scanDebouncer.shouldAccept(`loan:${barcode}`)) {
    loanBarcodeInput.value = ''
    return
  }

  if (loanCart.value.some((c) => c.barcode === barcode)) {
    showFeedback('error', `Barcode ${barcode} sudah ada di keranjang peminjaman.`)
    loanBarcodeInput.value = ''
    return
  }

  if (loanCart.value.length >= eligibility.value.member.remaining_quota) {
    showFeedback('error', 'Jumlah item melebihi sisa kuota pinjam anggota.')
    return
  }

  try {
    const res = await circulationService.checkCollection(barcode)
    if (!res.data.available_for_loan) {
      showFeedback('error', `Koleksi ${barcode} tidak tersedia (status: ${res.data.status_label}).`)
      return
    }
    loanCart.value.push(res.data)
    loanBarcodeInput.value = ''
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Barcode koleksi tidak ditemukan.')
  }
}

function removeLoanItem(barcode: string) {
  loanCart.value = loanCart.value.filter((item) => item.barcode !== barcode)
}

async function handleCommitLoan() {
  if (!eligibility.value || loanCart.value.length === 0) return

  loanSubmitting.value = true
  feedback.value = null
  try {
    const barcodes = loanCart.value.map((c) => c.barcode)
    const res =
      activeTab.value === 'loan-continues'
        ? await circulationService.createLoanContinues({
            member_no: eligibility.value.member.member_no,
            barcodes,
            loan_date: continuesLoanDate.value || undefined,
            due_date: continuesDueDate.value || undefined,
          })
        : await circulationService.createLoan(eligibility.value.member.member_no, barcodes)
    showFeedback('success', `Peminjaman ${res.data.loan_id} berhasil disimpan (${res.data.items.length} koleksi).`)
    loanCart.value = []
    await handleCheckMember()
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
    queryClient.invalidateQueries({ queryKey: ['circulation-list'] })
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal menyimpan peminjaman.')
  } finally {
    loanSubmitting.value = false
  }
}

async function handleScanMultipleReturn() {
  feedback.value = null
  const barcodes = Array.from(
    new Set(
      multipleBarcodesInput.value
        .split(/[\s,;]+/)
        .map((b) => b.trim())
        .filter(Boolean)
    )
  ).filter((b) => !returnItems.value.some((item) => item.barcode === b))

  if (barcodes.length === 0) return

  returnLoading.value = true
  try {
    const res = await circulationService.previewReturn(barcodes)
    for (const item of res.data.items) {
      returnItems.value.push({
        ...item,
        fine_amount: item.estimated_fine,
        suspend_days: 0,
        paid: true,
        notes: item.late_days > 0 ? `Terlambat ${item.late_days} hari` : '',
      })
    }
    multipleBarcodesInput.value = ''
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal memeriksa barcode pengembalian multiple.')
  } finally {
    returnLoading.value = false
  }
}

async function handleScanReturnBarcode() {
  feedback.value = null
  const barcode = normalizeScannedCode(returnBarcodeInput.value)
  if (!barcode) return
  if (!scanDebouncer.shouldAccept(`return:${barcode}`)) {
    returnBarcodeInput.value = ''
    return
  }

  if (returnItems.value.some((item) => item.barcode === barcode)) {
    showFeedback('error', `Barcode ${barcode} sudah ada di daftar pengembalian.`)
    returnBarcodeInput.value = ''
    return
  }

  returnLoading.value = true
  try {
    const activeReturnDate = returnEntryType.value === 'continues' ? continuesReturnDate.value || undefined : undefined
    const res = await circulationService.previewReturn([barcode], activeReturnDate)
    const item = res.data.items[0]
    if (item) {
      returnItems.value.push({
        ...item,
        fine_amount: item.estimated_fine,
        suspend_days: 0,
        paid: true,
        notes: item.late_days > 0 ? `Terlambat ${item.late_days} hari` : '',
      })
    }
    returnBarcodeInput.value = ''
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal memeriksa barcode pengembalian.')
  } finally {
    returnLoading.value = false
  }
}

function removeReturnItem(barcode: string) {
  returnItems.value = returnItems.value.filter((i) => i.barcode !== barcode)
}

async function handleCommitReturn() {
  if (returnItems.value.length === 0) return

  returnSubmitting.value = true
  feedback.value = null
  try {
    const activeReturnDate = returnEntryType.value === 'continues' ? continuesReturnDate.value || undefined : undefined
    const res = await circulationService.commitReturn(
      returnItems.value.map((item) => ({
        barcode: item.barcode,
        fine_amount: item.fine_amount,
        suspend_days: item.suspend_days,
        paid: item.paid,
        notes: item.notes || undefined,
      })),
      activeReturnDate,
    )
    showFeedback('success', `${res.data.total_returned} koleksi berhasil dikembalikan.`)
    returnItems.value = []
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
    queryClient.invalidateQueries({ queryKey: ['circulation-list'] })
    queryClient.invalidateQueries({ queryKey: ['circulation-violations'] })
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-detail'] })
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal memproses pengembalian.')
  } finally {
    returnSubmitting.value = false
  }
}
watch(activeTab, () => {
  feedback.value = null
  eligibility.value = null
  loanCart.value = []
  returnItems.value = []
  loanBarcodeInput.value = ''
  returnBarcodeInput.value = ''
  multipleBarcodesInput.value = ''
})

function printPage(): void {
  window.print()
}
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">{{ tabMeta.title }}</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        {{ tabMeta.subtitle }}
      </p>
    </div>

    <!-- Live Feedback -->
    <div
      v-if="feedback"
      role="status"
      aria-live="polite"
      class="flex items-center gap-2.5 rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      <CheckCircle2 v-if="feedback.type === 'success'" class="h-4 w-4 shrink-0" />
      <AlertCircle v-else class="h-4 w-4 shrink-0" />
      <span class="flex-1">{{ feedback.message }}</span>
      <button
        v-if="feedback.type === 'success'"
        type="button"
        class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
        @click="printPage"
      >
        <Printer class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Cetak Slip / Struk</span>
      </button>
      <button
        type="button"
        aria-label="Tutup pesan"
        class="rounded-md p-1 opacity-70 transition hover:opacity-100"
        @click="feedback = null"
      >
        <X class="h-4 w-4" aria-hidden="true" />
      </button>
    </div>

    <!-- TAB PEMINJAMAN & PEMINJAMAN SUSULAN -->
    <div v-if="isLoanTab" class="grid gap-6 lg:grid-cols-12">
      <!-- Panel Kiri: Cek Anggota -->
      <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
        <h2 class="text-base font-semibold">1. Identifikasi Anggota</h2>
        <form class="flex gap-2" @submit.prevent="handleCheckMember">
          <input
            v-model="memberNoInput"
            type="text"
            placeholder="Scan / ketik No. Anggota (cth: MBR20260001)"
            aria-label="Nomor Anggota"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
          <button
            type="submit"
            :disabled="memberLoading"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E] disabled:opacity-60"
          >
            <Loader2 v-if="memberLoading" class="h-4 w-4 animate-spin" />
            <span>Cek</span>
          </button>
        </form>

        <div v-if="eligibility" class="space-y-4 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/50">
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="font-semibold">{{ eligibility.member.fullname }}</p>
              <p class="font-mono text-xs text-slate-500">{{ eligibility.member.member_no }}</p>
            </div>
            <StatusBadge
              :variant="eligibility.eligible ? 'success' : 'danger'"
              :label="eligibility.eligible ? 'Layak Pinjam' : 'Tidak Layak'"
            />
          </div>

          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-lg bg-white p-2.5 dark:bg-slate-900">
              <p class="text-slate-500">Sisa Kuota</p>
              <p class="mt-0.5 text-base font-semibold">
                {{ eligibility.member.remaining_quota }} / {{ eligibility.member.max_quota }}
              </p>
            </div>
            <div class="rounded-lg bg-white p-2.5 dark:bg-slate-900">
              <p class="text-slate-500">Berlaku Hingga</p>
              <p class="mt-0.5 text-base font-semibold">{{ eligibility.member.end_date }}</p>
            </div>
          </div>

          <ul v-if="eligibility.reasons.length > 0" class="space-y-1.5 text-xs text-rose-600 dark:text-rose-400">
            <li v-for="r in eligibility.reasons" :key="r.code" class="flex items-center gap-1.5">
              <AlertCircle class="h-3.5 w-3.5 shrink-0" />
              <span>{{ r.message }}</span>
            </li>
          </ul>
        </div>
      </section>

      <!-- Panel Kanan: Input Nomor Barcode Koleksi -->
      <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
        <h2 class="text-base font-semibold">2. Input Nomor Barcode Koleksi</h2>

        <form class="flex gap-2" @submit.prevent="handleAddLoanBarcode">
          <input
            v-model="loanBarcodeInput"
            type="text"
            :disabled="!eligibility?.eligible"
            placeholder="Scan barcode koleksi (cth: B0001, B0002)"
            aria-label="Barcode Koleksi"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800/50"
          />
          <button
            type="submit"
            :disabled="!eligibility?.eligible"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ScanBarcode class="h-4 w-4" />
            Tambah
          </button>
        </form>

        <div
          v-if="loanCart.length === 0"
          class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700"
        >
          Belum ada koleksi di keranjang. Cek anggota yang layak, lalu scan barcode koleksi.
        </div>

        <ul v-else class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
          <li
            v-for="item in loanCart"
            :key="item.barcode"
            class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
          >
            <div>
              <p class="font-medium">{{ item.title }}</p>
              <p class="font-mono text-xs text-slate-500">
                {{ item.barcode }} • {{ item.call_number }} • Durasi {{ item.loan_duration_days }} hari
              </p>
            </div>
            <button
              type="button"
              aria-label="Hapus dari keranjang"
              class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
              @click="removeLoanItem(item.barcode)"
            >
              <Trash2 class="h-4 w-4" />
            </button>
          </li>
        </ul>

        <div v-if="activeTab === 'loan-continues'" class="grid gap-3 rounded-lg border border-[#B3DFC5]/80 bg-[#E6F4EC]/50 p-3 sm:grid-cols-2 dark:border-blue-900/50 dark:bg-blue-950/20">
          <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Tgl. Pinjam Susulan</label>
            <input v-model="continuesLoanDate" type="date" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900" />
          </div>
          <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-700 dark:text-slate-300">Tgl. Harus Kembali</label>
            <input v-model="continuesDueDate" type="date" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900" />
          </div>
        </div>

        <div class="flex justify-end">
          <button
            type="button"
            :disabled="loanCart.length === 0 || loanSubmitting"
            class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#006B2E] disabled:cursor-not-allowed disabled:opacity-50"
            @click="handleCommitLoan"
          >
            <Loader2 v-if="loanSubmitting" class="h-4 w-4 animate-spin" />
            <span>Simpan Peminjaman ({{ loanCart.length }} Koleksi)</span>
          </button>
        </div>
      </section>

      <!-- 4 Tab Informasi Anggota + Koleksi Yang Masih Dipinjam (INLISLite 3) -->
      <CirculationMemberInfoTabs
        v-if="eligibility"
        :eligibility="eligibility"
        class="lg:col-span-12"
      />
    </div>

    <!-- TAB DAFTAR (PEMINJAMAN, PENGEMBALIAN, PERPANJANGAN) -->
    <template v-else-if="activeTab === 'loan-list' || activeTab === 'return-list' || activeTab === 'extend-list'">
      <CirculationExtendedPanel
        v-if="activeTab === 'extend-list'"
        section="extend"
        @notify="showFeedback($event.type, $event.message)"
      />

      <!-- FORM ENTRI PENGEMBALIAN TERPADU DI DALAM DAFTAR PENGEMBALIAN -->
      <section
        v-if="activeTab === 'return-list'"
        class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Entri Pengembalian</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Pilih jenis pengembalian, lalu pindai atau masukkan barcode koleksi. Keterlambatan dan denda dihitung otomatis.
            </p>
          </div>

          <!-- Jenis Entri Pengembalian -->
          <div class="inline-flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1 dark:bg-slate-800">
            <button
              type="button"
              class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
              :class="returnEntryType === 'single' ? 'bg-[#008037] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'"
              @click="returnEntryType = 'single'"
            >
              Biasa
            </button>
            <button
              type="button"
              class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
              :class="returnEntryType === 'continues' ? 'bg-[#008037] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'"
              @click="returnEntryType = 'continues'"
            >
              Susulan
            </button>
            <button
              type="button"
              class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
              :class="returnEntryType === 'multiple' ? 'bg-[#008037] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'"
              @click="returnEntryType = 'multiple'"
            >
              Multiple
            </button>
          </div>
        </div>

        <!-- Form Multiple -->
        <form v-if="returnEntryType === 'multiple'" class="space-y-2.5" @submit.prevent="handleScanMultipleReturn">
          <label for="ret_multi_barcodes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
            Daftar Barcode Koleksi
          </label>
          <textarea
            id="ret_multi_barcodes"
            v-model="multipleBarcodesInput"
            rows="3"
            placeholder="Tempel atau scan banyak barcode sekaligus (pisahkan dengan baris baru, koma, atau spasi)..."
            class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
          <button
            type="submit"
            :disabled="returnLoading"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
          >
            <Loader2 v-if="returnLoading" class="h-3.5 w-3.5 animate-spin" />
            <span>Periksa Semua Barcode</span>
          </button>
        </form>

        <!-- Form Biasa & Susulan -->
        <form v-else class="grid gap-3 sm:grid-cols-12 sm:items-end" @submit.prevent="handleScanReturnBarcode">
          <div :class="returnEntryType === 'continues' ? 'sm:col-span-6' : 'sm:col-span-9'">
            <label for="ret_single_barcode" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Nomor Barcode Koleksi <span class="text-rose-500">*</span>
            </label>
            <input
              id="ret_single_barcode"
              v-model="returnBarcodeInput"
              type="text"
              placeholder="Scan atau ketik barcode koleksi (cth: B0004)"
              class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3.5 font-mono text-xs outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div v-if="returnEntryType === 'continues'" class="sm:col-span-3">
            <label for="ret_continues_date" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Tgl. Kembali Susulan
            </label>
            <input
              id="ret_continues_date"
              v-model="continuesReturnDate"
              type="date"
              class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div class="sm:col-span-3">
            <button
              type="submit"
              :disabled="returnLoading"
              class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
            >
              <Loader2 v-if="returnLoading" class="h-3.5 w-3.5 animate-spin" />
              <span>Periksa Barcode</span>
            </button>
          </div>
        </form>

        <!-- Daftar Sementara Item Pengembalian -->
        <div
          v-if="returnItems.length === 0"
          class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-5 text-center text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-800/30"
        >
          Belum ada koleksi yang dipindai. Hasil pemeriksaan keterlambatan dan denda akan muncul di sini sebelum disimpan.
        </div>

        <div v-else class="space-y-3">
          <div
            v-for="item in returnItems"
            :key="item.barcode"
            class="rounded-xl border p-4"
            :class="
              item.has_violation
                ? 'border-amber-300 bg-amber-50/50 dark:border-amber-800 dark:bg-amber-950/20'
                : 'border-slate-200 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30'
            "
          >
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div>
                <p class="text-sm font-semibold">{{ item.title }}</p>
                <p class="text-xs text-slate-500">
                  Barcode: <code>{{ item.barcode }}</code> • Peminjam: {{ item.member_name }} ({{ item.member_no }}) • Jatuh Tempo: {{ item.due_date }}
                </p>
              </div>
              <div class="flex items-center gap-2">
                <StatusBadge
                  :variant="item.has_violation ? 'danger' : 'success'"
                  :label="item.has_violation ? `Terlambat ${item.late_days} Hari` : 'Tepat Waktu'"
                />
                <button
                  type="button"
                  aria-label="Hapus item"
                  class="rounded-lg p-1 text-slate-400 hover:text-rose-600"
                  @click="removeReturnItem(item.barcode)"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </div>

            <div v-if="item.has_violation" class="mt-3 grid gap-3 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-medium">Denda (Rp)</label>
                <input
                  v-model.number="item.fine_amount"
                  type="number"
                  min="0"
                  class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950"
                />
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium">Suspend (Hari)</label>
                <input
                  v-model.number="item.suspend_days"
                  type="number"
                  min="0"
                  class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950"
                />
              </div>
              <div class="flex items-end pb-1.5">
                <label class="inline-flex items-center gap-2 text-xs font-medium">
                  <input v-model="item.paid" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#008037]" />
                  <span>Denda sudah dibayar</span>
                </label>
              </div>
            </div>
          </div>

          <div class="flex justify-end">
            <button
              type="button"
              :disabled="returnSubmitting"
              class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#008037] px-5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-50"
              @click="handleCommitReturn"
            >
              <Loader2 v-if="returnSubmitting" class="h-3.5 w-3.5 animate-spin" />
              <span>Simpan Pengembalian ({{ returnItems.length }} Koleksi)</span>
            </button>
          </div>
        </div>
      </section>

      <CirculationListPanel :mode="activeTab" />
    </template>

    <!-- TAB DATA PELANGGARAN -->
    <CirculationViolationsPanel v-else-if="activeTab === 'violations'" />

    <!-- TAB PENERIMAAN KOLEKSI -->
    <CirculationShipmentsPanel v-else-if="activeTab === 'shipments'" />

    <!-- TAB PERPANJANGAN, BOOKING & STOCK OPNAME -->
    <CirculationExtendedPanel
      v-else
      :section="activeTab === 'extend' ? 'extend' : activeTab === 'bookings' ? 'bookings' : 'opname'"
      @notify="showFeedback($event.type, $event.message)"
    />
  </div>
</template>
