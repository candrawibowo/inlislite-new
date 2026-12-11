<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useQueryClient } from '@tanstack/vue-query'
import { ScanBarcode, CheckCircle2, AlertCircle, Trash2, Loader2 } from 'lucide-vue-next'
import { circulationService } from '@/services/circulationService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import CirculationExtendedPanel from './CirculationExtendedPanel.vue'
import type { CollectionCheck, MemberEligibility, ReturnPreviewItem } from '@/types/api'

const route = useRoute()
const queryClient = useQueryClient()
const activeTab = computed<'loan' | 'return' | 'extended'>(() => {
  const t = route.query.tab
  if (t === 'return' || t === 'extended') return t
  return 'loan'
})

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

async function handleCheckMember() {
  feedback.value = null
  const code = memberNoInput.value.trim()
  if (!code) return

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
  const barcode = loanBarcodeInput.value.trim()
  if (!barcode || !eligibility.value) return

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
    const res = await circulationService.createLoan(
      eligibility.value.member.member_no,
      loanCart.value.map((c) => c.barcode),
    )
    showFeedback('success', `Peminjaman ${res.data.loan_id} berhasil disimpan (${res.data.items.length} koleksi).`)
    loanCart.value = []
    await handleCheckMember()
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal menyimpan peminjaman.')
  } finally {
    loanSubmitting.value = false
  }
}

async function handleScanReturnBarcode() {
  feedback.value = null
  const barcode = returnBarcodeInput.value.trim()
  if (!barcode) return

  if (returnItems.value.some((item) => item.barcode === barcode)) {
    showFeedback('error', `Barcode ${barcode} sudah ada di daftar pengembalian.`)
    returnBarcodeInput.value = ''
    return
  }

  returnLoading.value = true
  try {
    const res = await circulationService.previewReturn([barcode])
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
    const res = await circulationService.commitReturn(
      returnItems.value.map((item) => ({
        barcode: item.barcode,
        fine_amount: item.fine_amount,
        suspend_days: item.suspend_days,
        paid: item.paid,
        notes: item.notes || undefined,
      })),
    )
    showFeedback('success', `${res.data.total_returned} koleksi berhasil dikembalikan secara atomik.`)
    returnItems.value = []
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  } catch (err) {
    showFeedback('error', err instanceof ApiClientError ? err.message : 'Gagal memproses pengembalian.')
  } finally {
    returnSubmitting.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Sirkulasi Scan-First</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Alur transaksi stateless tanpa PHP session dengan commit atomik untuk peminjaman, pengembalian, dan pelanggaran.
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
      <span>{{ feedback.message }}</span>
    </div>

    <!-- TAB 1: PEMINJAMAN SPLIT-PANE -->
    <div v-if="activeTab === 'loan'" class="grid gap-6 lg:grid-cols-12">
      <!-- Panel Kiri: Cek Anggota -->
      <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
        <h2 class="text-base font-semibold">1. Identifikasi Anggota</h2>
        <form class="flex gap-2" @submit.prevent="handleCheckMember">
          <input
            v-model="memberNoInput"
            type="text"
            placeholder="Scan / ketik No. Anggota (cth: MBR20260001)"
            aria-label="Nomor Anggota"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950"
          />
          <button
            type="submit"
            :disabled="memberLoading"
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60"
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

      <!-- Panel Kanan: Keranjang Scan & Checkout -->
      <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
        <h2 class="text-base font-semibold">2. Scan Barcode Koleksi</h2>

        <form class="flex gap-2" @submit.prevent="handleAddLoanBarcode">
          <input
            v-model="loanBarcodeInput"
            type="text"
            :disabled="!eligibility?.eligible"
            placeholder="Scan barcode koleksi (cth: B0001, B0002)"
            aria-label="Barcode Koleksi"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800/50"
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

        <div class="flex justify-end">
          <button
            type="button"
            :disabled="loanCart.length === 0 || loanSubmitting"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
            @click="handleCommitLoan"
          >
            <Loader2 v-if="loanSubmitting" class="h-4 w-4 animate-spin" />
            <span>Simpan Peminjaman ({{ loanCart.length }} Koleksi)</span>
          </button>
        </div>
      </section>
    </div>

    <!-- TAB 2: PENGEMBALIAN + PELANGGARAN ATOMIK -->
    <section
      v-else-if="activeTab === 'return'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-base font-semibold">Pengembalian & Pelanggaran Terpadu</h2>
          <p class="text-xs text-slate-500">
            Coba scan <code>B0004</code> (data seeder terlambat 3 hari) untuk melihat kalkulasi denda & commit atomik.
          </p>
        </div>
      </div>

      <form class="flex max-w-lg gap-2" @submit.prevent="handleScanReturnBarcode">
        <input
          v-model="returnBarcodeInput"
          type="text"
          placeholder="Scan barcode koleksi dikembalikan (cth: B0004)"
          aria-label="Barcode Pengembalian"
          class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950"
        />
        <button
          type="submit"
          :disabled="returnLoading"
          class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-60"
        >
          <Loader2 v-if="returnLoading" class="h-4 w-4 animate-spin" />
          <span>Periksa</span>
        </button>
      </form>

      <div
        v-if="returnItems.length === 0"
        class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700"
      >
        Scan barcode koleksi yang dikembalikan. Keterlambatan dan denda akan dihitung otomatis sebelum disimpan.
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
              <p class="font-semibold">{{ item.title }}</p>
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
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium">Suspend (Hari)</label>
              <input
                v-model.number="item.suspend_days"
                type="number"
                min="0"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
            <div class="flex items-end">
              <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="item.paid" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-600" />
                <span>Denda sudah dibayar</span>
              </label>
            </div>
          </div>
        </div>

        <div class="flex justify-end">
          <button
            type="button"
            :disabled="returnSubmitting"
            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700 disabled:opacity-50"
            @click="handleCommitReturn"
          >
            <Loader2 v-if="returnSubmitting" class="h-4 w-4 animate-spin" />
            <span>Commit Pengembalian Atomik ({{ returnItems.length }} Koleksi)</span>
          </button>
        </div>
      </div>
    </section>

    <!-- TAB 3: PERPANJANGAN, BOOKING & STOCK OPNAME -->
    <CirculationExtendedPanel
      v-else
      @notify="showFeedback($event.type, $event.message)"
    />
  </div>
</template>
