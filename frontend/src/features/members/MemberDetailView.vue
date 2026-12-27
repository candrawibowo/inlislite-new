<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  ArrowLeft,
  ChevronDown,
  FileCheck2,
  KeyRound,
  Loader2,
  Printer,
  Save,
  User,
} from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'

type MemberDetailTab = 'detail' | 'violations' | 'loans' | 'renewals' | 'donations'

const route = useRoute()
const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()

const memberId = computed(() => Number(route.params.id))
const activeTab = ref<MemberDetailTab>('detail')
const printMenuOpen = ref(false)
const confirmResetOpen = ref(false)
const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const detailQuery = useQuery({
  queryKey: computed(() => ['member-detail', memberId.value]),
  queryFn: () => memberService.get(memberId.value),
  enabled: computed(() => Number.isFinite(memberId.value) && memberId.value > 0),
})

const member = computed<Record<string, unknown> | null>(() => detailQuery.data.value?.data ?? null)

const todayIso = new Date().toISOString().slice(0, 10)

const form = reactive({
  fullname: '',
  email: '',
  phone: '',
  address: '',
  place_of_birth: '',
  date_of_birth: '',
  gender: '',
  institution_name: '',
  unit_kerja: '',
  notes: '',
  max_quota: 5,
  jenis_anggota_id: 1,
  status_id: 3,
})

const loanDurationHint = computed(() =>
  form.jenis_anggota_id === 3 ? '14 hari (2 minggu)' : '3 hari',
)

watch(
  member,
  (m) => {
    if (!m) return
    form.fullname = String(m.fullname ?? '')
    form.email = String(m.email ?? '')
    form.phone = String(m.phone ?? '')
    form.address = String(m.address ?? '')
    form.place_of_birth = String(m.place_of_birth ?? '')
    form.date_of_birth = String(m.date_of_birth ?? '')
    form.gender = String(m.gender ?? '')
    form.institution_name = String(m.institution_name ?? '')
    form.unit_kerja = String(m.unit_kerja ?? '')
    form.notes = String(m.notes ?? '')
    form.max_quota = Math.max(5, Number(m.max_quota ?? 5))
    const rawJenis = Number(m.jenis_anggota_id ?? 1)
    form.jenis_anggota_id = [1, 2, 3].includes(rawJenis) ? rawJenis : 1
    form.status_id = Number(m.status_id ?? 3)
  },
  { immediate: true },
)

const violations = computed(() => (Array.isArray(member.value?.violations) ? member.value?.violations : []) as Array<Record<string, unknown>>)
const activeLoans = computed(() => (Array.isArray(member.value?.active_loans) ? member.value?.active_loans : []) as Array<Record<string, unknown>>)
const loanHistory = computed(() => (Array.isArray(member.value?.loan_history) ? member.value?.loan_history : []) as Array<Record<string, unknown>>)
const donations = computed(() => (Array.isArray(member.value?.donations) ? member.value?.donations : []) as Array<Record<string, unknown>>)

const initials = computed(() => {
  const name = String(member.value?.fullname ?? 'A').trim()
  const parts = name.split(/\s+/)
  return parts.length >= 2
    ? `${parts[0][0]}${parts[1][0]}`.toUpperCase()
    : name.slice(0, 2).toUpperCase()
})

const saveMutation = useMutation({
  mutationFn: () =>
    memberService.update(memberId.value, {
      fullname: form.fullname.trim(),
      email: form.email.trim() || null,
      phone: form.phone.trim() || null,
      address: form.address.trim() || null,
      place_of_birth: form.place_of_birth.trim() || null,
      date_of_birth: form.date_of_birth || null,
      gender: form.gender || null,
      institution_name: form.institution_name.trim() || null,
      unit_kerja: form.unit_kerja.trim() || null,
      notes: form.notes.trim() || null,
      max_quota: Math.max(5, Number(form.max_quota || 5)),
      jenis_anggota_id: Number(form.jenis_anggota_id),
      status_id: Number(form.status_id),
    }),
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Perubahan data anggota berhasil disimpan.' }
    toast.success('Data anggota disimpan', `Data "${form.fullname}" berhasil diperbarui.`)
    queryClient.invalidateQueries({ queryKey: ['member-detail', memberId.value] })
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menyimpan data anggota.',
    }
  },
})

const resetPasswordMutation = useMutation({
  mutationFn: () => memberService.resetPassword(memberId.value),
  onSuccess: (res) => {
    confirmResetOpen.value = false
    toast.success('Password direset', res.message || 'Password keanggotaan online direset menjadi member123.')
  },
  onError: (err) => {
    confirmResetOpen.value = false
    toast.error('Gagal mereset password', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

const extendMutation = useMutation({
  mutationFn: (months: number) => memberService.extend(memberId.value, months),
  onSuccess: () => {
    toast.success('Masa aktif diperpanjang', 'Masa berlaku keanggotaan berhasil diperpanjang 12 bulan.')
    queryClient.invalidateQueries({ queryKey: ['member-detail', memberId.value] })
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
  },
  onError: (err) => {
    toast.error('Gagal memperpanjang', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

async function handlePrintCard() {
  try {
    const res = await adminMediaService.getMemberCardPrint(memberId.value)
    printDialog.value?.open('member-card', 'Cetak Kartu Anggota', res.data)
  } catch (err) {
    toast.error('Gagal memuat kartu anggota', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  }
}

function printBebasPustaka(model: 'a4' | 'half') {
  printMenuOpen.value = false
  if (!member.value) return
  if (activeLoans.value.length > 0) {
    toast.error('Belum bebas pustaka', `Anggota masih memiliki ${activeLoans.value.length} pinjaman aktif.`)
    return
  }

  const pageSize = model === 'a4' ? 'A4 portrait' : '8.5in 5.5in landscape'
  const today = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
  const win = window.open('', '_blank', 'noopener,noreferrer,width=800,height=600')
  if (!win) {
    toast.error('Popup diblokir', 'Izinkan popup browser untuk mencetak Surat Bebas Pustaka.')
    return
  }
  const escapeHtml = (value: unknown) =>
    String(value ?? '-')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;')
  const safeName = escapeHtml(member.value.fullname)
  const safeNo = escapeHtml(member.value.member_no)
  const safeUnit = escapeHtml(member.value.unit_kerja ?? member.value.institution_name)
  win.document.write(`<!doctype html><html><head><title>Surat Bebas Pustaka - ${safeNo}</title>
    <style>@page{size:${pageSize};margin:16mm}body{font-family:system-ui,sans-serif;color:#111;line-height:1.6}
    .hdr{text-align:center;border-bottom:2px solid #111;padding-bottom:10px;margin-bottom:18px}
    .ttl{text-align:center;font-weight:700;text-decoration:underline;margin:16px 0}
    table{width:100%;border-collapse:collapse;margin:12px 0}td{padding:4px 6px}
    .sig{margin-top:36px;text-align:right}</style></head><body>
    <div class="hdr"><div style="font-size:15pt;font-weight:700">IOPRI LIBRARY</div>
    <div style="font-size:9.5pt">Perpustakaan Pusat Penelitian Kelapa Sawit</div></div>
    <div class="ttl">SURAT KETERANGAN BEBAS PUSTAKA</div>
    <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
    <table><tr><td style="width:160px">Nomor Anggota</td><td>: <strong>${safeNo}</strong></td></tr>
    <tr><td>Nama Lengkap</td><td>: <strong>${safeName}</strong></td></tr>
    <tr><td>Instansi / Unit</td><td>: ${safeUnit}</td></tr></table>
    <p>Telah mengembalikan seluruh pinjaman koleksi dan tidak memiliki tanggungan administrasi maupun denda pada Iopri Library.</p>
    <div class="sig">Diterbitkan pada ${today}<br><br><br><strong>Petugas Perpustakaan</strong></div>
    </body></html>`)
  win.document.close()
  win.focus()
  win.print()
}

function statusVariant(statusId: number) {
  if (statusId === 3) return 'success'
  if (statusId === 5) return 'danger'
  return 'warning'
}

function handleSave() {
  feedback.value = null
  if (!form.fullname.trim()) {
    feedback.value = { type: 'error', message: 'Nama lengkap wajib diisi.' }
    return
  }
  if (Number(form.max_quota) < 5) {
    feedback.value = { type: 'error', message: 'Kuota maksimal peminjaman anggota minimal 5 buku.' }
    return
  }
  saveMutation.mutate()
}

function goBack() {
  router.push({ name: 'members', query: { tab: 'list' } })
}
</script>

<template>
  <div class="space-y-5">
    <!-- Top Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex min-w-0 items-center gap-3">
        <!-- Default Avatar (tanpa upload foto) -->
        <div
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-[#005223] ring-1 ring-slate-200 dark:bg-slate-800 dark:text-emerald-300 dark:ring-slate-700"
          aria-hidden="true"
        >
          <span v-if="member">{{ initials }}</span>
          <User v-else class="h-5 w-5 text-slate-400" />
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="truncate text-base font-bold text-slate-900 dark:text-white">
              {{ member ? String(member.fullname) : 'Detail Anggota' }}
            </h1>
            <StatusBadge
              v-if="member"
              :variant="statusVariant(Number(member.status_id ?? 1))"
              :label="String(member.status_label ?? '-')"
            />
          </div>
          <p v-if="member" class="font-mono text-xs text-slate-500">
            No. Anggota: {{ member.member_no }} • Kuota: {{ member.max_quota }} buku
          </p>
        </div>
      </div>

      <div v-if="member" class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="confirmResetOpen = true"
        >
          <KeyRound class="h-3.5 w-3.5" />
          Reset Password
        </button>

        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="handlePrintCard"
        >
          <Printer class="h-3.5 w-3.5" />
          Kartu Anggota
        </button>

        <!-- Dropdown Cetak Bebas Pustaka -->
        <div class="relative">
          <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click.stop="printMenuOpen = !printMenuOpen"
          >
            <FileCheck2 class="h-3.5 w-3.5" />
            Cetak Bebas Pustaka
            <ChevronDown class="h-3.5 w-3.5 text-slate-400 transition-transform" :class="printMenuOpen ? 'rotate-180' : ''" />
          </button>

          <div v-if="printMenuOpen" class="fixed inset-0 z-20" @click="printMenuOpen = false" />
          <div
            v-if="printMenuOpen"
            role="menu"
            class="absolute right-0 z-30 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-900"
          >
            <button
              type="button"
              role="menuitem"
              class="flex w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
              @click="printBebasPustaka('a4')"
            >
              Model 1 (A4)
            </button>
            <button
              type="button"
              role="menuitem"
              class="flex w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
              @click="printBebasPustaka('half')"
            >
              Model 2 (8,5&quot; × 5,5&quot;)
            </button>
          </div>
        </div>

        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="goBack"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Selesai
        </button>

        <button
          type="button"
          :disabled="saveMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
          @click="handleSave"
        >
          <Loader2 v-if="saveMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
          <Save v-else class="h-3.5 w-3.5" />
          Simpan
        </button>
      </div>
    </div>

    <div
      v-if="feedback"
      role="alert"
      class="flex items-center justify-between rounded-xl border px-4 py-2.5 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
      "
    >
      <span>{{ feedback.message }}</span>
      <button type="button" class="underline" @click="feedback = null">Tutup</button>
    </div>

    <!-- Loading / Error -->
    <div v-if="!Number.isFinite(memberId) || memberId <= 0" class="rounded-xl border border-rose-200 bg-rose-50 p-6 text-center text-xs text-rose-700">
      ID anggota tidak valid.
    </div>
    <div v-else-if="detailQuery.isLoading.value" class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white p-12 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
      <Loader2 class="h-4 w-4 animate-spin" />
      Memuat detail anggota...
    </div>
    <div v-else-if="detailQuery.isError.value || !member" class="rounded-xl border border-rose-200 bg-rose-50 p-8 text-center text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
      <p class="font-semibold">Gagal memuat detail anggota.</p>
      <button type="button" class="mt-3 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700" @click="detailQuery.refetch()">
        Coba Lagi
      </button>
    </div>

    <!-- Main 5 Tabs (Tanpa Tab Foto Anggota) -->
    <template v-else>
      <div class="flex flex-wrap gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-900">
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeTab === 'detail' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeTab = 'detail'"
        >
          Detail Anggota
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeTab === 'violations' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeTab = 'violations'"
        >
          Data Pelanggaran ({{ violations.length }})
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeTab === 'loans' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeTab = 'loans'"
        >
          Data Peminjaman ({{ loanHistory.length }})
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeTab === 'renewals' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeTab = 'renewals'"
        >
          Data Perpanjangan
        </button>
        <button
          type="button"
          class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors"
          :class="activeTab === 'donations' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-800 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
          @click="activeTab = 'donations'"
        >
          Data Sumbangan ({{ donations.length }})
        </button>
      </div>

      <!-- TAB 1: DETAIL ANGGOTA -->
      <form
        v-if="activeTab === 'detail'"
        class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        @submit.prevent="handleSave"
      >
        <!-- Sub-container 1: Identitas Anggota -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">
            Identitas Anggota
          </h3>
          <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">No. Anggota</label>
              <input :value="member.member_no" type="text" readonly class="h-9 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 font-mono text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400" />
            </div>
            <div class="sm:col-span-2">
              <label for="m_fullname" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Nama Lengkap <span class="text-rose-500">*</span></label>
              <input id="m_fullname" v-model="form.fullname" type="text" required placeholder="Masukkan nama lengkap anggota..." class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="m_gender" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Jenis Kelamin</label>
              <select id="m_gender" v-model="form.gender" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                <option value="">-- Pilih jenis kelamin --</option>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
              </select>
            </div>
            <div>
              <label for="m_pob" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Tempat Lahir</label>
              <input id="m_pob" v-model="form.place_of_birth" type="text" placeholder="cth: Medan" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="m_dob" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Tanggal Lahir</label>
              <input id="m_dob" v-model="form.date_of_birth" type="date" :max="todayIso" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </div>

        <!-- Sub-container 2: Kontak & Alamat -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">
            Kontak &amp; Alamat
          </h3>
          <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2">
            <div>
              <label for="m_email" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Email</label>
              <input id="m_email" v-model="form.email" type="email" placeholder="nama@contoh.com" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="m_phone" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">No. Telepon / HP</label>
              <input id="m_phone" v-model="form.phone" type="text" placeholder="08xxxxxxxxxx" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div class="sm:col-span-2">
              <label for="m_address" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Alamat Lengkap</label>
              <textarea id="m_address" v-model="form.address" rows="2" placeholder="Masukkan alamat lengkap tempat tinggal..." class="w-full rounded-lg border border-slate-300 bg-white p-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </div>

        <!-- Sub-container 3: Instansi & Unit Kerja -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">
            Instansi &amp; Unit Kerja
          </h3>
          <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2">
            <div>
              <label for="m_inst" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Instansi</label>
              <input id="m_inst" v-model="form.institution_name" type="text" placeholder="cth: Pusat Penelitian Kelapa Sawit" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="m_unit" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Unit Kerja</label>
              <input id="m_unit" v-model="form.unit_kerja" type="text" placeholder="cth: Divisi Penelitian" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </div>

        <!-- Sub-container 4: Pengaturan Keanggotaan -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <h3 class="border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700/80 dark:bg-blue-950/40 dark:text-emerald-300">
            Pengaturan Keanggotaan
          </h3>
          <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
            <div>
              <label for="m_jenis" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Jenis Anggota</label>
              <select id="m_jenis" v-model.number="form.jenis_anggota_id" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                <option :value="1">Umum</option>
                <option :value="2">Mahasiswa/Pelajar</option>
                <option :value="3">Staff/Karyawan Kantor PPKS</option>
              </select>
              <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Batas masa pinjam: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ loanDurationHint }}</strong>
              </p>
            </div>
            <div>
              <label for="m_status" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Status Keanggotaan</label>
              <select id="m_status" v-model.number="form.status_id" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800">
                <option :value="1">Pending</option>
                <option :value="3">Aktif</option>
                <option :value="5">Suspend</option>
              </select>
            </div>
            <div>
              <label for="m_quota" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Kuota Pinjaman (min. 5 buku)</label>
              <input id="m_quota" v-model.number="form.max_quota" type="number" min="5" max="50" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div class="sm:col-span-3">
              <label for="m_notes" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Catatan</label>
              <textarea id="m_notes" v-model="form.notes" rows="2" placeholder="Catatan tambahan mengenai anggota (opsional)..." class="w-full rounded-lg border border-slate-300 bg-white p-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </div>

        <!-- Bottom Save Bar -->
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
          <button
            type="button"
            class="h-9 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="goBack"
          >
            Selesai
          </button>
          <button
            type="submit"
            :disabled="saveMutation.isPending.value"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
          >
            <Loader2 v-if="saveMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
            <Save v-else class="h-3.5 w-3.5" />
            {{ saveMutation.isPending.value ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </form>

      <!-- TAB 2: DATA PELANGGARAN -->
      <div v-else-if="activeTab === 'violations'" class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="violations.length === 0" class="p-8 text-center text-xs text-slate-500">Tidak ada catatan pelanggaran untuk anggota ini.</div>
        <table v-else class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th class="px-4 py-2.5 font-medium">Tanggal</th>
              <th class="px-4 py-2.5 font-medium">Koleksi</th>
              <th class="px-4 py-2.5 font-medium">Denda</th>
              <th class="px-4 py-2.5 font-medium">Status</th>
              <th class="px-4 py-2.5 font-medium">Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="(v, idx) in violations" :key="idx">
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ v.date ?? '-' }}</td>
              <td class="px-4 py-2.5"><p class="font-medium">{{ v.title ?? '-' }}</p><p class="font-mono text-[11px] text-slate-500">{{ v.barcode ?? '-' }}</p></td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">Rp {{ Number(v.fine ?? 0).toLocaleString('id-ID') }}</td>
              <td class="px-4 py-2.5"><StatusBadge :variant="v.paid ? 'success' : 'danger'" :label="v.paid ? 'Lunas' : 'Belum Lunas'" /></td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ v.notes ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TAB 3: DATA PEMINJAMAN -->
      <div v-else-if="activeTab === 'loans'" class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="loanHistory.length === 0" class="p-8 text-center text-xs text-slate-500">Belum ada riwayat peminjaman untuk anggota ini.</div>
        <table v-else class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th class="px-4 py-2.5 font-medium">Barcode</th>
              <th class="px-4 py-2.5 font-medium">Judul</th>
              <th class="px-4 py-2.5 font-medium">Tgl Pinjam</th>
              <th class="px-4 py-2.5 font-medium">Jatuh Tempo</th>
              <th class="px-4 py-2.5 font-medium">Tgl Kembali</th>
              <th class="px-4 py-2.5 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="(item, idx) in loanHistory" :key="idx">
              <td class="whitespace-nowrap px-4 py-2.5 font-mono font-semibold text-[#008037]">{{ item.barcode ?? '-' }}</td>
              <td class="px-4 py-2.5">{{ item.title ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ item.loan_date ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ item.due_date ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ item.return_date ?? '-' }}</td>
              <td class="px-4 py-2.5"><StatusBadge :variant="item.status === 'Return' ? 'success' : 'warning'" :label="item.status === 'Return' ? 'Kembali' : 'Dipinjam'" /></td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TAB 4: DATA PERPANJANGAN -->
      <div v-else-if="activeTab === 'renewals'" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-3">
          <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/40">
            <p class="text-slate-500">Tanggal Daftar</p>
            <p class="mt-1 font-mono text-sm font-semibold">{{ member.register_date ?? '-' }}</p>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/40">
            <p class="text-slate-500">Berlaku Hingga</p>
            <p class="mt-1 font-mono text-sm font-semibold text-[#008037]">{{ member.end_date ?? '-' }}</p>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-700 dark:bg-slate-800/40">
            <p class="text-slate-500">Status</p>
            <div class="mt-1"><StatusBadge :variant="statusVariant(Number(member.status_id ?? 1))" :label="String(member.status_label ?? '-')" /></div>
          </div>
        </div>
        <button
          type="button"
          :disabled="extendMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
          @click="extendMutation.mutate(12)"
        >
          {{ extendMutation.isPending.value ? 'Memperpanjang...' : 'Perpanjang 12 Bulan' }}
        </button>
      </div>

      <!-- TAB 5: DATA SUMBANGAN -->
      <div v-else class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="donations.length === 0" class="p-8 text-center text-xs text-slate-500">Belum ada catatan sumbangan koleksi dari anggota ini.</div>
        <table v-else class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th class="px-4 py-2.5 font-medium">Tanggal</th>
              <th class="px-4 py-2.5 font-medium">Judul</th>
              <th class="px-4 py-2.5 font-medium">Pengarang</th>
              <th class="px-4 py-2.5 text-center font-medium">Jumlah</th>
              <th class="px-4 py-2.5 font-medium">Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="(d, idx) in donations" :key="idx">
              <td class="whitespace-nowrap px-4 py-2.5 font-mono">{{ d.donated_at ?? '-' }}</td>
              <td class="px-4 py-2.5 font-medium">{{ d.title ?? '-' }}</td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ d.author ?? '-' }}</td>
              <td class="px-4 py-2.5 text-center tabular-nums">{{ d.copies ?? 1 }}</td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ d.notes ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- MODAL KONFIRMASI RESET PASSWORD -->
    <div
      v-if="confirmResetOpen"
      role="dialog"
      aria-modal="true"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="confirmResetOpen = false"
    >
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Reset Password Keanggotaan Online?</h3>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
          Password akun anggota <strong>{{ member?.fullname }}</strong> akan direset menjadi <code class="font-mono font-semibold text-slate-800 dark:text-slate-200">member123</code>.
        </p>
        <div class="mt-4 flex justify-end gap-2">
          <button type="button" class="h-9 rounded-lg border border-slate-300 px-3.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" @click="confirmResetOpen = false">
            Batal
          </button>
          <button type="button" :disabled="resetPasswordMutation.isPending.value" class="h-9 rounded-lg bg-[#008037] px-3.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50" @click="resetPasswordMutation.mutate()">
            {{ resetPasswordMutation.isPending.value ? 'Mereset...' : 'Ya, Reset Password' }}
          </button>
        </div>
      </div>
    </div>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
