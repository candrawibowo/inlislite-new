<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import {
  AlertTriangle,
  Bell,
  CheckCircle2,
  Clock,
  Loader2,
  Mail,
  RefreshCw,
} from 'lucide-vue-next'
import { apiRequest } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import type { ApiSuccess } from '@/types/api'

export interface DueReminderItem {
  loan_item_id: number
  loan_id: string
  member_id: number | null
  member_no: string | null
  member_name: string | null
  member_email: string | null
  has_email: boolean
  barcode: string | null
  title: string | null
  loan_date: string | null
  due_date: string | null
  days_remaining_or_late: number
  is_overdue: boolean
  estimated_fine: number
}

export interface DueSummaryPayload {
  approaching_count: number
  overdue_count: number
  total_count: number
  items: DueReminderItem[]
}

export interface SendRemindersPayload {
  sent_count: number
  skipped_no_email: number
  failed_count: number
  preview_only: boolean
}

interface MemberDueGroup {
  key: string
  memberNo: string
  memberName: string
  memberEmail: string | null
  hasEmail: boolean
  hasOverdue: boolean
  items: DueReminderItem[]
}

const props = withDefaults(
  defineProps<{
    days?: number
    autoLoad?: boolean
  }>(),
  {
    days: 2,
    autoLoad: true,
  },
)

const toast = useToast()

const isOpen = ref(false)
const loading = ref(false)
const sending = ref(false)
const errorMessage = ref<string | null>(null)
const summary = ref<DueSummaryPayload>({
  approaching_count: 0,
  overdue_count: 0,
  total_count: 0,
  items: [],
})

const badgeText = computed(() => {
  if (summary.value.total_count <= 0) return ''
  return summary.value.total_count > 99 ? '99+' : String(summary.value.total_count)
})

const groupedMembers = computed<MemberDueGroup[]>(() => {
  const map = new Map<string, MemberDueGroup>()

  for (const item of summary.value.items) {
    const key = item.member_id ? `m-${item.member_id}` : `no-${item.member_no ?? item.loan_item_id}`
    let group = map.get(key)

    if (!group) {
      group = {
        key,
        memberNo: item.member_no ?? '-',
        memberName: item.member_name ?? 'Anggota Tanpa Nama',
        memberEmail: item.member_email,
        hasEmail: item.has_email,
        hasOverdue: item.is_overdue,
        items: [],
      }
      map.set(key, group)
    }

    if (item.is_overdue) {
      group.hasOverdue = true
    }
    group.items.push(item)
  }

  return Array.from(map.values())
})

async function fetchDueSummary(): Promise<void> {
  loading.value = true
  errorMessage.value = null

  try {
    const response = await apiRequest<ApiSuccess<DueSummaryPayload>>(
      `/circulation/reminders/due-summary?days=${encodeURIComponent(String(props.days))}`,
    )
    summary.value = response.data
  } catch (err) {
    errorMessage.value =
      err instanceof Error ? err.message : 'Gagal memuat ringkasan pengingat pengembalian.'
  } finally {
    loading.value = false
  }
}

async function handleToggle(): Promise<void> {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    await fetchDueSummary()
  }
}

async function handleSendReminders(): Promise<void> {
  if (sending.value || summary.value.total_count === 0) return

  sending.value = true
  try {
    const response = await apiRequest<ApiSuccess<SendRemindersPayload>>(
      '/circulation/reminders/send',
      {
        method: 'POST',
        body: JSON.stringify({ days: props.days }),
      },
    )

    const { sent_count, skipped_no_email, failed_count, preview_only } = response.data

    if (preview_only) {
      toast.info('Mode Pratinjau Pengingat', 'Tidak ada email yang dikirim secara langsung.')
    } else if (sent_count > 0 && failed_count === 0) {
      const skippedNote = skipped_no_email > 0 ? ` (${skipped_no_email} anggota tanpa email)` : ''
      toast.success(
        'Email Pengingat Terkirim',
        `${sent_count} anggota berhasil dikirimi pengingat${skippedNote}.`,
      )
    } else if (sent_count > 0 && failed_count > 0) {
      toast.warning(
        'Sebagian Pengingat Terkirim',
        `${sent_count} terkirim, ${failed_count} gagal, ${skipped_no_email} tanpa email.`,
      )
    } else if (failed_count > 0) {
      toast.error(
        'Pengiriman Email Gagal',
        `${failed_count} pengiriman gagal diproses. Periksa konfigurasi SMTP server.`,
      )
    } else if (skipped_no_email > 0) {
      toast.warning(
        'Tidak Ada Email Terkirim',
        `${skipped_no_email} anggota belum memiliki alamat email yang valid.`,
      )
    } else {
      toast.info('Tidak Ada Pengingat Baru', 'Tidak ditemukan pinjaman aktif yang perlu diingatkan.')
    }
  } catch (err) {
    toast.error(
      'Gagal Mengirim Pengingat',
      err instanceof Error ? err.message : 'Terjadi kesalahan saat mengirim email pengingat.',
    )
  } finally {
    sending.value = false
  }
}

function handleKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && isOpen.value) {
    isOpen.value = false
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
  if (props.autoLoad) {
    void fetchDueSummary()
  }
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <div class="relative">
    <button
      type="button"
      aria-label="Notifikasi batas pengembalian koleksi"
      title="Pengingat Pengembalian Koleksi"
      :aria-expanded="isOpen"
      aria-haspopup="dialog"
      class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
      @click="handleToggle"
    >
      <Bell class="h-4 w-4" aria-hidden="true" />
      <span
        v-if="badgeText"
        class="absolute -right-1.5 -top-1.5 inline-flex min-w-4.5 items-center justify-center rounded-full px-1 py-0.5 text-[10px] font-bold leading-none text-white shadow-xs"
        :class="summary.overdue_count > 0 ? 'bg-rose-600' : 'bg-amber-500'"
      >
        {{ badgeText }}
      </span>
    </button>

    <div
      v-if="isOpen"
      class="fixed inset-0 z-30"
      @click="isOpen = false"
    />

    <div
      v-if="isOpen"
      role="dialog"
      aria-label="Daftar pinjaman mendekati jatuh tempo dan terlambat"
      class="absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900 sm:w-96"
    >
      <!-- Header -->
      <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
        <div>
          <h3 class="text-xs font-bold text-slate-900 dark:text-slate-100">
            Pengingat Pengembalian
          </h3>
          <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
            <span
              class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
            >
              {{ summary.overdue_count }} Terlambat
            </span>
            <span
              class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
            >
              {{ summary.approaching_count }} Segera Jatuh Tempo
            </span>
          </div>
        </div>

        <button
          type="button"
          :disabled="loading"
          aria-label="Muat ulang daftar pengingat"
          title="Muat ulang"
          class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 disabled:opacity-50 dark:text-slate-400 dark:hover:bg-slate-800"
          @click="fetchDueSummary"
        >
          <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': loading }" />
        </button>
      </div>

      <!-- Content -->
      <div class="max-h-80 overflow-y-auto px-3 py-2.5">
        <div v-if="loading && summary.items.length === 0" class="flex flex-col items-center justify-center py-8 text-center">
          <Loader2 class="h-6 w-6 animate-spin text-emerald-600 dark:text-emerald-400" />
          <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
            Memuat data peminjaman...
          </p>
        </div>

        <div
          v-else-if="errorMessage"
          class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-center dark:border-rose-900/60 dark:bg-rose-950/40"
        >
          <AlertTriangle class="mx-auto h-5 w-5 text-rose-600 dark:text-rose-400" />
          <p class="mt-1.5 text-xs font-medium text-rose-800 dark:text-rose-200">
            {{ errorMessage }}
          </p>
          <button
            type="button"
            class="mt-2 inline-flex items-center gap-1 rounded-md bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
            @click="fetchDueSummary"
          >
            Coba Lagi
          </button>
        </div>

        <div v-else-if="groupedMembers.length === 0" class="flex flex-col items-center justify-center py-8 text-center">
          <CheckCircle2 class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
          <p class="mt-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
            Semua peminjaman aman
          </p>
          <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
            Tidak ada koleksi terlambat atau mendekati jatuh tempo.
          </p>
        </div>

        <ul v-else class="space-y-2.5">
          <li
            v-for="group in groupedMembers"
            :key="group.key"
            class="rounded-lg border border-slate-200/80 bg-slate-50/60 p-2.5 dark:border-slate-800 dark:bg-slate-800/40"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="truncate text-xs font-bold text-slate-900 dark:text-slate-100">
                  {{ group.memberName }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ group.memberNo }}
                  <span v-if="group.memberEmail"> &middot; {{ group.memberEmail }}</span>
                </p>
              </div>
              <span
                class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                :class="
                  group.hasEmail
                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300'
                "
              >
                {{ group.hasEmail ? 'Email siap' : 'Tanpa email' }}
              </span>
            </div>

            <div class="mt-2 space-y-1.5 border-t border-slate-200/70 pt-2 dark:border-slate-700/70">
              <div
                v-for="item in group.items"
                :key="item.loan_item_id"
                class="flex items-start justify-between gap-2 text-[11px]"
              >
                <div class="min-w-0 flex-1">
                  <p class="truncate font-medium text-slate-800 dark:text-slate-200">
                    {{ item.title ?? 'Koleksi' }}
                  </p>
                  <p class="text-[10px] text-slate-500 dark:text-slate-400">
                    {{ item.barcode ?? '-' }} &middot; Tempo: {{ item.due_date ?? '-' }}
                  </p>
                </div>
                <span
                  class="inline-flex shrink-0 items-center gap-0.5 rounded px-1.5 py-0.5 text-[10px] font-bold"
                  :class="
                    item.is_overdue
                      ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300'
                      : 'bg-amber-100 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300'
                  "
                >
                  <Clock class="h-2.5 w-2.5" />
                  <template v-if="item.is_overdue">
                    Terlambat {{ item.days_remaining_or_late }}h
                  </template>
                  <template v-else-if="item.days_remaining_or_late === 0">
                    Hari ini
                  </template>
                  <template v-else>
                    Sisa {{ item.days_remaining_or_late }}h
                  </template>
                </span>
              </div>
            </div>
          </li>
        </ul>
      </div>

      <!-- Footer -->
      <div class="border-t border-slate-100 bg-slate-50/80 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900">
        <button
          type="button"
          :disabled="sending || loading || summary.total_count === 0"
          class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#008037] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#006b2e] disabled:cursor-not-allowed disabled:opacity-50"
          @click="handleSendReminders"
        >
          <Loader2 v-if="sending" class="h-3.5 w-3.5 animate-spin" />
          <Mail v-else class="h-3.5 w-3.5" />
          <span>{{ sending ? 'Mengirim Pengingat...' : 'Kirim Email Pengingat' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>
