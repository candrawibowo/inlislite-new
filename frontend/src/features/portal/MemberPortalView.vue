<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import {
  AlertTriangle,
  ArrowLeft,
  BookCheck,
  BookMarked,
  BookOpen,
  BookPlus,
  CalendarClock,
  CheckCircle2,
  Gift,
  Heart,
  History,
  KeyRound,
  LayoutDashboard,
  Lock,
  LogOut,
  MapPin,
  RefreshCw,
  Trash2,
  UserCog,
  UserRound,
} from 'lucide-vue-next'
import {
  createMemberPortalProposal,
  deleteMemberPortalProposal,
  fetchMemberPortalDashboard,
  fetchMemberPortalList,
  fetchMemberPortalLoans,
  fetchMemberPortalProfile,
  fetchMemberPortalRenewals,
  getMemberToken,
  memberPortalActivatePassword,
  memberPortalChangePassword,
  memberPortalForgotLookup,
  memberPortalLogin,
  removeMemberPortalFavorite,
  renewMemberPortalLoan,
  setMemberToken,
  type MemberLoanRow,
  type MemberPortalDashboard,
} from '@/services/publicMemberPortalService'
import { ApiClientError } from '@/services/apiClient'

type AuthMode = 'login' | 'activate' | 'forgot'
type SectionKey =
  | 'dashboard'
  | 'profile'
  | 'loans_active'
  | 'loans_returned'
  | 'renewals'
  | 'violations'
  | 'bookings'
  | 'favorites'
  | 'proposals'
  | 'read_on_location'
  | 'visits'
  | 'lockers'
  | 'donations'
  | 'password'

const authMode = ref<AuthMode>('login')
const authLoading = ref(false)
const authError = ref('')
const authSuccess = ref('')

const loginForm = reactive({
  member_no: '',
  password: '',
})

const activateForm = reactive({
  member_no: '',
  identity_or_email: '',
  new_password: '',
})

const forgotForm = reactive({
  identity_or_email: '',
  new_password: '',
  found_member_no: '',
  found_fullname: '',
})

const isAuthenticated = ref(false)
const loadingDashboard = ref(false)
const dashboard = ref<MemberPortalDashboard | null>(null)
const activeSection = ref<SectionKey>('dashboard')

const tableLoading = ref(false)
const tableRows = ref<Array<Record<string, unknown>>>([])
const loanRows = ref<MemberLoanRow[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const totalRows = ref(0)
const actionMessage = ref('')
const actionError = ref('')
const renewingId = ref<number | null>(null)

const passwordForm = reactive({
  current_password: '',
  new_password: '',
})
const savingPassword = ref(false)

const fullProfile = ref<Record<string, unknown> | null>(null)
const renewalTab = ref<'circulation' | 'membership'>('circulation')
const proposalForm = reactive({
  worksheet_name: 'Monograf',
  title: '',
  author: '',
  publisher: '',
  publish_location: '',
  publish_year: '',
  comments: '',
})
const savingProposal = ref(false)

const menuItems: Array<{ key: SectionKey; label: string; icon: unknown }> = [
  { key: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { key: 'profile', label: 'Profil Saya', icon: UserCog },
  { key: 'loans_active', label: 'Sedang Dipinjam', icon: BookOpen },
  { key: 'loans_returned', label: 'Riwayat Pengembalian', icon: History },
  { key: 'renewals', label: 'Riwayat Perpanjangan', icon: CalendarClock },
  { key: 'violations', label: 'Daftar Pelanggaran', icon: AlertTriangle },
  { key: 'bookings', label: 'Koleksi Dipesan', icon: BookMarked },
  { key: 'favorites', label: 'Koleksi Favorit', icon: Heart },
  { key: 'proposals', label: 'Usulan Koleksi', icon: BookPlus },
  { key: 'read_on_location', label: 'Baca Di Tempat', icon: BookCheck },
  { key: 'visits', label: 'Riwayat Kunjungan', icon: MapPin },
  { key: 'lockers', label: 'Data Loker', icon: Lock },
  { key: 'donations', label: 'Sumbangan Anggota', icon: Gift },
  { key: 'password', label: 'Ubah Password', icon: KeyRound },
]

const maxMonthlyValue = computed(() => {
  const stats = dashboard.value?.monthly_stats ?? []
  const maxVal = Math.max(...stats.map((s) => Math.max(s.loans, s.visits)), 1)
  return maxVal
})

async function handleLogin() {
  authError.value = ''
  authSuccess.value = ''
  authLoading.value = true
  try {
    const res = await memberPortalLogin(loginForm.member_no, loginForm.password)
    setMemberToken(res.data.token)
    isAuthenticated.value = true
    await loadDashboard()
  } catch (err) {
    authError.value = err instanceof ApiClientError ? err.message : 'Gagal masuk ke sistem.'
  } finally {
    authLoading.value = false
  }
}

async function handleActivatePassword() {
  authError.value = ''
  authSuccess.value = ''
  authLoading.value = true
  try {
    const res = await memberPortalActivatePassword({
      member_no: activateForm.member_no,
      identity_or_email: activateForm.identity_or_email,
      new_password: activateForm.new_password,
    })
    setMemberToken(res.data.token)
    isAuthenticated.value = true
    await loadDashboard()
  } catch (err) {
    authError.value = err instanceof ApiClientError ? err.message : 'Aktivasi password gagal.'
  } finally {
    authLoading.value = false
  }
}

async function handleForgotLookup() {
  authError.value = ''
  authSuccess.value = ''
  authLoading.value = true
  try {
    const res = await memberPortalForgotLookup({
      identity_or_email: forgotForm.identity_or_email,
    })
    forgotForm.found_member_no = res.data.member_no_hint
    forgotForm.found_fullname = ''
    authSuccess.value = res.message
  } catch (err) {
    authError.value = err instanceof ApiClientError ? err.message : 'Data tidak ditemukan.'
  } finally {
    authLoading.value = false
  }
}

async function loadDashboard() {
  loadingDashboard.value = true
  try {
    const res = await fetchMemberPortalDashboard()
    dashboard.value = res.data
    isAuthenticated.value = true
  } catch {
    setMemberToken(null)
    isAuthenticated.value = false
  } finally {
    loadingDashboard.value = false
  }
}

async function selectSection(section: SectionKey, page = 1) {
  activeSection.value = section
  actionMessage.value = ''
  actionError.value = ''
  currentPage.value = page

  if (section === 'dashboard') {
    await loadDashboard()
    return
  }
  if (section === 'password') {
    return
  }

  tableLoading.value = true
  try {
    if (section === 'profile') {
      const res = await fetchMemberPortalProfile()
      fullProfile.value = res.data
    } else if (section === 'renewals') {
      const res = await fetchMemberPortalRenewals(renewalTab.value, page)
      tableRows.value = res.data
      currentPage.value = res.meta.page
      lastPage.value = res.meta.total_pages
      totalRows.value = res.meta.total
    } else if (section === 'loans_active' || section === 'loans_returned') {
      const mode = section === 'loans_active' ? 'active' : 'returned'
      const res = await fetchMemberPortalLoans(mode, page)
      loanRows.value = res.data
      currentPage.value = res.meta.page
      lastPage.value = res.meta.total_pages
      totalRows.value = res.meta.total
    } else {
      const endpointMap: Record<
        string,
        | 'violations'
        | 'bookings'
        | 'read-on-location'
        | 'visits'
        | 'donations'
        | 'lockers'
        | 'favorites'
        | 'proposals'
      > = {
        violations: 'violations',
        bookings: 'bookings',
        read_on_location: 'read-on-location',
        visits: 'visits',
        donations: 'donations',
        lockers: 'lockers',
        favorites: 'favorites',
        proposals: 'proposals',
      }
      const res = await fetchMemberPortalList(endpointMap[section]!, page)
      tableRows.value = res.data
      currentPage.value = res.meta.page
      lastPage.value = res.meta.total_pages
      totalRows.value = res.meta.total
    }
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal memuat data.'
  } finally {
    tableLoading.value = false
  }
}

async function handleRemoveFavorite(id: number) {
  actionMessage.value = ''
  actionError.value = ''
  try {
    const res = await removeMemberPortalFavorite(id)
    actionMessage.value = res.message
    await selectSection('favorites', currentPage.value)
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal menghapus favorit.'
  }
}

async function handleSubmitProposal() {
  actionMessage.value = ''
  actionError.value = ''
  savingProposal.value = true
  try {
    const res = await createMemberPortalProposal({ ...proposalForm })
    actionMessage.value = res.message
    proposalForm.title = ''
    proposalForm.author = ''
    proposalForm.publisher = ''
    proposalForm.publish_location = ''
    proposalForm.publish_year = ''
    proposalForm.comments = ''
    await selectSection('proposals', 1)
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal mengirim usulan koleksi.'
  } finally {
    savingProposal.value = false
  }
}

async function handleDeleteProposal(id: number) {
  actionMessage.value = ''
  actionError.value = ''
  try {
    const res = await deleteMemberPortalProposal(id)
    actionMessage.value = res.message
    await selectSection('proposals', currentPage.value)
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal membatalkan usulan.'
  }
}

async function handleRenew(itemId: number) {
  actionMessage.value = ''
  actionError.value = ''
  renewingId.value = itemId
  try {
    const res = await renewMemberPortalLoan(itemId)
    actionMessage.value = res.message
    await selectSection('loans_active', currentPage.value)
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal memperpanjang peminjaman.'
  } finally {
    renewingId.value = null
  }
}

async function handleChangePassword() {
  actionMessage.value = ''
  actionError.value = ''
  savingPassword.value = true
  try {
    const res = await memberPortalChangePassword(
      passwordForm.current_password,
      passwordForm.new_password,
    )
    actionMessage.value = res.message
    passwordForm.current_password = ''
    passwordForm.new_password = ''
  } catch (err) {
    actionError.value = err instanceof ApiClientError ? err.message : 'Gagal mengubah password.'
  } finally {
    savingPassword.value = false
  }
}

function handleLogout() {
  setMemberToken(null)
  isAuthenticated.value = false
  dashboard.value = null
  loginForm.password = ''
  activeSection.value = 'dashboard'
}

onMounted(async () => {
  if (getMemberToken()) {
    await loadDashboard()
  }
})
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Header -->
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div>
            <p class="text-sm font-semibold leading-tight">Keanggotaan Online</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <button
            v-if="isAuthenticated"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
            @click="handleLogout"
          >
            <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
            Keluar
          </button>
          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Portal
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
      <!-- Loading sesi -->
      <div
        v-if="loadingDashboard && !dashboard"
        class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#2563EB]" aria-hidden="true" />
        <p class="mt-3 text-sm text-slate-500">Memuat data keanggotaan...</p>
      </div>

      <!-- HALAMAN LOGIN ANGGOTA (inlislite3/keanggotaan/views/site/login.php) -->
      <section
        v-else-if="!isAuthenticated"
        class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="text-center">
          <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB] dark:bg-blue-500/15 dark:text-blue-400">
            <UserRound class="h-6 w-6" aria-hidden="true" />
          </div>
          <h1 class="mt-3 text-xl font-semibold tracking-tight">
            {{
              authMode === 'login'
                ? 'Login Anggota'
                : authMode === 'activate'
                  ? 'Aktivasi Password Anggota'
                  : 'Lupa Password / No. Anggota'
            }}
          </h1>
          <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{
              authMode === 'login'
                ? 'Masuk menggunakan Nomor Anggota dan Password Anda.'
                : authMode === 'activate'
                  ? 'Verifikasi Nomor Anggota dengan Email atau No. Identitas untuk membuat password.'
                  : 'Masukkan Email atau No. Identitas yang terdaftar.'
            }}
          </p>
        </div>

        <div
          v-if="authError"
          role="alert"
          class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
        >
          {{ authError }}
        </div>

        <div
          v-if="authSuccess"
          class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
        >
          {{ authSuccess }}
          <p v-if="forgotForm.found_member_no" class="mt-1 font-semibold">
            Petunjuk No. Anggota: {{ forgotForm.found_member_no }}
          </p>
        </div>

        <!-- Form Login -->
        <form v-if="authMode === 'login'" class="mt-6 space-y-4" @submit.prevent="handleLogin">
          <div>
            <label for="mp-noanggota" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              No. Anggota <span class="text-rose-500">*</span>
            </label>
            <input
              id="mp-noanggota"
              v-model="loginForm.member_no"
              type="text"
              required
              placeholder="Contoh: MBR20260001"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="mp-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Password <span class="text-rose-500">*</span>
            </label>
            <PasswordInput
              id="mp-password"
              v-model="loginForm.password"
              required
              placeholder="Masukkan password"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <button
            type="submit"
            :disabled="authLoading"
            class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8] disabled:opacity-60"
          >
            {{ authLoading ? 'Memproses...' : 'Masuk' }}
          </button>
        </form>

        <!-- Form Aktivasi Password ("Belum memiliki password") -->
        <form v-else-if="authMode === 'activate'" class="mt-6 space-y-4" @submit.prevent="handleActivatePassword">
          <div>
            <label for="act-no" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              No. Anggota <span class="text-rose-500">*</span>
            </label>
            <input
              id="act-no"
              v-model="activateForm.member_no"
              type="text"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <div>
            <label for="act-ver" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Email atau No. Identitas (NIK/NIM) <span class="text-rose-500">*</span>
            </label>
            <input
              id="act-ver"
              v-model="activateForm.identity_or_email"
              type="text"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <div>
            <label for="act-pw" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Password Baru (min. 6 karakter) <span class="text-rose-500">*</span>
            </label>
            <PasswordInput
              id="act-pw"
              v-model="activateForm.new_password"
              minlength="6"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <button
            type="submit"
            :disabled="authLoading"
            class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60"
          >
            {{ authLoading ? 'Mengaktifkan...' : 'Aktifkan & Masuk' }}
          </button>
        </form>

        <!-- Form Lupa Password / No. Anggota -->
        <form v-else class="mt-6 space-y-4" @submit.prevent="handleForgotLookup">
          <div>
            <label for="fgt-ver" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Email atau No. Identitas <span class="text-rose-500">*</span>
            </label>
            <input
              id="fgt-ver"
              v-model="forgotForm.identity_or_email"
              type="text"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <button
            type="submit"
            :disabled="authLoading"
            class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60"
          >
            {{ authLoading ? 'Memeriksa...' : 'Cari Petunjuk Akun' }}
          </button>
        </form>

        <!-- Tautan Bawah (persis login.php inlislite3) -->
        <div class="mt-6 flex flex-col gap-2 border-t border-slate-200 pt-4 text-center text-xs dark:border-slate-800">
          <div class="flex flex-wrap justify-center gap-3">
            <button
              v-if="authMode !== 'forgot'"
              type="button"
              class="font-medium text-[#2563EB] hover:underline"
              @click="authMode = 'forgot'; authError = ''; authSuccess = ''"
            >
              Lupa password / No. Anggota ?
            </button>
            <button
              v-if="authMode !== 'activate'"
              type="button"
              class="font-medium text-[#2563EB] hover:underline"
              @click="authMode = 'activate'; authError = ''; authSuccess = ''"
            >
              Belum memiliki password
            </button>
            <button
              v-if="authMode !== 'login'"
              type="button"
              class="font-medium text-slate-600 hover:underline dark:text-slate-300"
              @click="authMode = 'login'; authError = ''; authSuccess = ''"
            >
              Kembali ke Login
            </button>
          </div>
          <RouterLink to="/pendaftaran-anggota" class="font-semibold text-slate-600 hover:text-[#2563EB] dark:text-slate-300">
            Pendaftaran Anggota Baru
          </RouterLink>
        </div>
      </section>

      <!-- DASHBOARD & MENU MANDIRI ANGGOTA -->
      <div v-else-if="dashboard" class="grid gap-6 lg:grid-cols-[240px_1fr]">
        <!-- Sidebar Menu Anggota -->
        <aside class="space-y-4">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
              <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 text-[#2563EB] dark:bg-blue-500/15">
                <img
                  v-if="dashboard.member.photo_url"
                  :src="dashboard.member.photo_url"
                  :alt="dashboard.member.fullname"
                  class="h-full w-full object-cover"
                />
                <UserRound v-else class="h-5 w-5" aria-hidden="true" />
              </div>
              <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ dashboard.member.fullname }}</p>
                <p class="truncate font-mono text-[11px] text-slate-500">{{ dashboard.member.member_no }}</p>
              </div>
            </div>
            <p v-if="dashboard.member.end_date" class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">
              Berlaku s.d. <span class="font-semibold text-slate-700 dark:text-slate-200">{{ dashboard.member.end_date }}</span>
            </p>
          </div>

          <nav class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <button
              v-for="item in menuItems"
              :key="item.key"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium transition"
              :class="activeSection === item.key
                ? 'bg-[#2563EB] text-white'
                : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
              @click="selectSection(item.key)"
            >
              <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
              <span>{{ item.label }}</span>
            </button>
          </nav>
        </aside>

        <!-- Main Content Area -->
        <section class="space-y-5">
          <div
            v-if="actionMessage"
            class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
          >
            <CheckCircle2 class="h-4 w-4 shrink-0" aria-hidden="true" />
            {{ actionMessage }}
          </div>

          <div
            v-if="actionError"
            role="alert"
            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
          >
            {{ actionError }}
          </div>

          <!-- SECTION: DASHBOARD (SmallBox + Statistik) -->
          <div v-if="activeSection === 'dashboard'" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-3">
              <button
                type="button"
                class="rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-xs transition hover:border-blue-300 dark:border-slate-800 dark:bg-slate-900"
                @click="selectSection('loans_active')"
              >
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Peminjaman Aktif</p>
                <p class="mt-2 text-3xl font-bold text-[#2563EB]">{{ dashboard.counts.active_loans }}</p>
                <p class="mt-1 text-xs text-slate-500">Lihat koleksi sedang dipinjam →</p>
              </button>

              <button
                type="button"
                class="rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-xs transition hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900"
                @click="selectSection('read_on_location')"
              >
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Baca Di Tempat</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600 dark:text-emerald-400">
                  {{ dashboard.counts.read_on_location }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Lihat riwayat baca di tempat →</p>
              </button>

              <button
                type="button"
                class="rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-xs transition hover:border-rose-300 dark:border-slate-800 dark:bg-slate-900"
                @click="selectSection('violations')"
              >
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pelanggaran</p>
                <p class="mt-2 text-3xl font-bold text-rose-600 dark:text-rose-400">
                  {{ dashboard.counts.violations }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Lihat riwayat pelanggaran →</p>
              </button>
            </div>

            <!-- Grafik Statistik 6 Bulan Terakhir -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
              <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">Statistik Aktivitas 6 Bulan Terakhir</h2>
                <div class="flex items-center gap-4 text-xs">
                  <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#2563EB]" /> Peminjaman
                  </span>
                  <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" /> Kunjungan
                  </span>
                </div>
              </div>

              <div class="mt-6 grid grid-cols-6 items-end gap-3 h-44">
                <div
                  v-for="m in dashboard.monthly_stats"
                  :key="m.ym"
                  class="flex h-full flex-col items-center justify-end gap-2"
                >
                  <div class="flex w-full flex-1 items-end justify-center gap-1.5">
                    <div
                      class="w-3.5 rounded-t bg-[#2563EB] transition-[height]"
                      :style="{ height: `${Math.max((m.loans / maxMonthlyValue) * 100, 6)}%` }"
                      :title="`Peminjaman: ${m.loans}`"
                    />
                    <div
                      class="w-3.5 rounded-t bg-emerald-500 transition-[height]"
                      :style="{ height: `${Math.max((m.visits / maxMonthlyValue) * 100, 6)}%` }"
                      :title="`Kunjungan: ${m.visits}`"
                    />
                  </div>
                  <span class="text-[11px] font-medium text-slate-500">{{ m.month }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION: UBAH PASSWORD -->
          <div
            v-else-if="activeSection === 'password'"
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
          >
            <h2 class="text-base font-semibold">Ubah Password Anggota</h2>
            <form class="mt-4 max-w-md space-y-4" @submit.prevent="handleChangePassword">
              <div>
                <label for="cp-curr" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                  Password Saat Ini <span class="text-rose-500">*</span>
                </label>
                <PasswordInput
                  id="cp-curr"
                  v-model="passwordForm.current_password"
                  required
                  class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
              <div>
                <label for="cp-new" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                  Password Baru (min. 6 karakter) <span class="text-rose-500">*</span>
                </label>
                <PasswordInput
                  id="cp-new"
                  v-model="passwordForm.new_password"
                  minlength="6"
                  required
                  class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
              <button
                type="submit"
                :disabled="savingPassword"
                class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60"
              >
                {{ savingPassword ? 'Menyimpan...' : 'Simpan Password' }}
              </button>
            </form>
          </div>

          <!-- SECTION: PROFIL LENGKAP ANGGOTA -->
          <div
            v-else-if="activeSection === 'profile'"
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
          >
            <h2 class="text-base font-semibold">Profil Lengkap Anggota</h2>
            <div v-if="tableLoading" class="py-8 text-center text-xs text-slate-500">Memuat profil...</div>
            <dl v-else-if="fullProfile" class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">No. Anggota</dt>
                <dd class="mt-0.5 font-mono font-semibold">{{ fullProfile.member_no || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Nama Lengkap</dt>
                <dd class="mt-0.5 font-semibold">{{ fullProfile.fullname || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Identitas</dt>
                <dd class="mt-0.5">{{ fullProfile.identity_type || '-' }} — {{ fullProfile.identity_no || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Tempat, Tgl. Lahir</dt>
                <dd class="mt-0.5">{{ fullProfile.place_of_birth || '-' }}, {{ fullProfile.date_of_birth || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Jenis Kelamin</dt>
                <dd class="mt-0.5">{{ fullProfile.gender || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Email & Handphone</dt>
                <dd class="mt-0.5">{{ fullProfile.email || '-' }} / {{ fullProfile.phone || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 sm:col-span-2 dark:bg-slate-800/50">
                <dt class="text-slate-400">Alamat</dt>
                <dd class="mt-0.5">
                  {{ fullProfile.address || '-' }}
                  <span v-if="fullProfile.city || fullProfile.province">
                    ({{ fullProfile.city || '' }} {{ fullProfile.province || '' }})
                  </span>
                </dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Pendidikan / Pekerjaan</dt>
                <dd class="mt-0.5">{{ fullProfile.education_level || '-' }} / {{ fullProfile.job_name || '-' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <dt class="text-slate-400">Masa Berlaku & Kuota Pinjam</dt>
                <dd class="mt-0.5">
                  {{ fullProfile.register_date || '-' }} s.d. {{ fullProfile.end_date || '-' }} ({{ fullProfile.max_loan_quota ?? 3 }} koleksi)
                </dd>
              </div>
            </dl>
          </div>

          <!-- SECTION: USULAN KOLEKSI (FORM + LIST) -->
          <div v-else-if="activeSection === 'proposals'" class="space-y-5">
            <form
              class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
              @submit.prevent="handleSubmitProposal"
            >
              <h2 class="text-base font-semibold">Ajukan Usulan Koleksi Baru</h2>
              <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="prop-ws" class="block text-xs font-semibold">Jenis Bahan</label>
                  <select
                    id="prop-ws"
                    v-model="proposalForm.worksheet_name"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  >
                    <option value="Monograf">Monograf</option>
                    <option value="Terbitan Berseri">Terbitan Berseri</option>
                    <option value="Bahan Grafis">Bahan Grafis</option>
                    <option value="Sumber Elektronik">Sumber Elektronik</option>
                  </select>
                </div>
                <div>
                  <label for="prop-title" class="block text-xs font-semibold">
                    Judul <span class="text-rose-500">*</span>
                  </label>
                  <input
                    id="prop-title"
                    v-model="proposalForm.title"
                    type="text"
                    required
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
                <div>
                  <label for="prop-author" class="block text-xs font-semibold">Pengarang</label>
                  <input
                    id="prop-author"
                    v-model="proposalForm.author"
                    type="text"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
                <div>
                  <label for="prop-pub" class="block text-xs font-semibold">Penerbit</label>
                  <input
                    id="prop-pub"
                    v-model="proposalForm.publisher"
                    type="text"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
                <div>
                  <label for="prop-loc" class="block text-xs font-semibold">Kota Terbit</label>
                  <input
                    id="prop-loc"
                    v-model="proposalForm.publish_location"
                    type="text"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
                <div>
                  <label for="prop-year" class="block text-xs font-semibold">Tahun Terbit</label>
                  <input
                    id="prop-year"
                    v-model="proposalForm.publish_year"
                    type="text"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
                <div class="sm:col-span-2">
                  <label for="prop-notes" class="block text-xs font-semibold">Keterangan / Alasan Usulan</label>
                  <textarea
                    id="prop-notes"
                    v-model="proposalForm.comments"
                    rows="2"
                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
              </div>
              <button
                type="submit"
                :disabled="savingProposal"
                class="mt-4 rounded-xl bg-[#2563EB] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60"
              >
                {{ savingProposal ? 'Mengirim...' : 'Kirim Usulan' }}
              </button>
            </form>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
              <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3 dark:border-slate-800">
                <h3 class="text-sm font-semibold">Daftar Usulan Koleksi Anda</h3>
                <span class="text-xs text-slate-500">Total: {{ totalRows }} data</span>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                    <tr>
                      <th class="px-4 py-3 font-semibold">Jenis</th>
                      <th class="px-4 py-3 font-semibold">Judul</th>
                      <th class="px-4 py-3 font-semibold">Pengarang</th>
                      <th class="px-4 py-3 font-semibold">Penerbit</th>
                      <th class="px-4 py-3 font-semibold">Status</th>
                      <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr v-if="tableRows.length === 0">
                      <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada usulan koleksi.</td>
                    </tr>
                    <tr v-for="row in tableRows" :key="String(row.id)">
                      <td class="px-4 py-3">{{ row.worksheet_name || '-' }}</td>
                      <td class="px-4 py-3 font-medium">{{ row.title || '-' }}</td>
                      <td class="px-4 py-3">{{ row.author || '-' }}</td>
                      <td class="px-4 py-3">{{ row.publisher || '-' }}</td>
                      <td class="px-4 py-3">{{ row.status || 'USULAN' }}</td>
                      <td class="px-4 py-3">
                        <button
                          type="button"
                          class="inline-flex items-center gap-1 text-rose-600 hover:underline"
                          @click="handleDeleteProposal(Number(row.id))"
                        >
                          <Trash2 class="h-3.5 w-3.5" aria-hidden="true" /> Hapus
                        </button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- SECTION: DATA TABLES -->
          <div
            v-else
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
          >
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
              <div class="flex items-center gap-3">
                <h2 class="text-sm font-semibold">
                  {{ menuItems.find((m) => m.key === activeSection)?.label }}
                </h2>
                <div v-if="activeSection === 'renewals'" class="flex gap-1">
                  <button
                    type="button"
                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                    :class="renewalTab === 'circulation' ? 'bg-[#2563EB] text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                    @click="renewalTab = 'circulation'; selectSection('renewals', 1)"
                  >
                    Perpanjangan Sirkulasi
                  </button>
                  <button
                    type="button"
                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                    :class="renewalTab === 'membership' ? 'bg-[#2563EB] text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                    @click="renewalTab = 'membership'; selectSection('renewals', 1)"
                  >
                    Perpanjangan Keanggotaan
                  </button>
                </div>
              </div>
              <span class="text-xs text-slate-500">Total: {{ totalRows }} data</span>
            </div>

            <div v-if="tableLoading" class="p-8 text-center text-xs text-slate-500">
              Memuat data...
            </div>

            <!-- Loans Table (Active & Returned) -->
            <div v-else-if="activeSection === 'loans_active' || activeSection === 'loans_returned'" class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                  <tr>
                    <th class="px-4 py-3 font-semibold">No. Peminjaman</th>
                    <th class="px-4 py-3 font-semibold">No. Barcode</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Tgl. Pinjam</th>
                    <th class="px-4 py-3 font-semibold">
                      {{ activeSection === 'loans_active' ? 'Jatuh Tempo' : 'Tgl. Kembali' }}
                    </th>
                    <th v-if="activeSection === 'loans_active'" class="px-4 py-3 font-semibold">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-if="loanRows.length === 0">
                    <td :colspan="activeSection === 'loans_active' ? 6 : 5" class="px-4 py-8 text-center text-slate-500">
                      Belum ada data peminjaman.
                    </td>
                  </tr>
                  <tr v-for="row in loanRows" :key="row.id">
                    <td class="px-4 py-3 font-mono">{{ row.loan_no }}</td>
                    <td class="px-4 py-3 font-mono">{{ row.barcode }}</td>
                    <td class="px-4 py-3 font-medium">{{ row.title }}</td>
                    <td class="px-4 py-3">{{ row.loan_date ? String(row.loan_date).slice(0, 10) : '-' }}</td>
                    <td class="px-4 py-3">
                      {{
                        activeSection === 'loans_active'
                          ? (row.due_date ? String(row.due_date).slice(0, 10) : '-')
                          : (row.actual_return ? String(row.actual_return).slice(0, 10) : '-')
                      }}
                    </td>
                    <td v-if="activeSection === 'loans_active'" class="px-4 py-3">
                      <button
                        type="button"
                        :disabled="renewingId === row.id"
                        class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-[#2563EB] transition hover:bg-blue-100 disabled:opacity-60 dark:bg-blue-500/15 dark:text-blue-300"
                        @click="handleRenew(row.id)"
                      >
                        <CalendarClock class="h-3.5 w-3.5" aria-hidden="true" />
                        {{ renewingId === row.id ? 'Proses...' : 'Perpanjang' }}
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Generic Lists (Violations, Bookings, ReadOnLocation, Visits, Lockers, Donations) -->
            <div v-else class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                  <tr v-if="activeSection === 'violations'">
                    <th class="px-4 py-3 font-semibold">No. Peminjaman</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Denda</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Catatan</th>
                  </tr>
                  <tr v-else-if="activeSection === 'bookings'">
                    <th class="px-4 py-3 font-semibold">Barcode</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Tgl. Pesan</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                  </tr>
                  <tr v-else-if="activeSection === 'read_on_location'">
                    <th class="px-4 py-3 font-semibold">Barcode</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Lokasi</th>
                    <th class="px-4 py-3 font-semibold">Waktu Baca</th>
                  </tr>
                  <tr v-else-if="activeSection === 'visits'">
                    <th class="px-4 py-3 font-semibold">Perpustakaan</th>
                    <th class="px-4 py-3 font-semibold">Lokasi</th>
                    <th class="px-4 py-3 font-semibold">Tujuan</th>
                    <th class="px-4 py-3 font-semibold">Waktu Kunjungan</th>
                  </tr>
                  <tr v-else-if="activeSection === 'donations'">
                    <th class="px-4 py-3 font-semibold">Judul Sumbangan</th>
                    <th class="px-4 py-3 font-semibold">Jumlah</th>
                    <th class="px-4 py-3 font-semibold">Catatan</th>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                  </tr>
                  <tr v-else-if="activeSection === 'renewals'">
                    <th class="px-4 py-3 font-semibold">No. Peminjaman</th>
                    <th class="px-4 py-3 font-semibold">Barcode</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Jatuh Tempo Baru</th>
                  </tr>
                  <tr v-else-if="activeSection === 'favorites'">
                    <th class="px-4 py-3 font-semibold">BIBID</th>
                    <th class="px-4 py-3 font-semibold">Judul</th>
                    <th class="px-4 py-3 font-semibold">Pengarang</th>
                    <th class="px-4 py-3 font-semibold">Penerbit</th>
                    <th class="px-4 py-3 font-semibold">Aksi</th>
                  </tr>
                  <tr v-else>
                    <th class="px-4 py-3 font-semibold">Info</th>
                    <th class="px-4 py-3 font-semibold">Keterangan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-if="tableRows.length === 0">
                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                      Belum ada data untuk kategori ini.
                    </td>
                  </tr>
                  <tr v-for="(row, idx) in tableRows" :key="idx">
                    <template v-if="activeSection === 'violations'">
                      <td class="px-4 py-3 font-mono">{{ row.loan_no || '-' }}</td>
                      <td class="px-4 py-3">{{ row.title || '-' }}</td>
                      <td class="px-4 py-3">Rp {{ Number(row.fine_amount || 0).toLocaleString('id-ID') }}</td>
                      <td class="px-4 py-3">{{ row.paid ? 'Lunas' : 'Belum Lunas' }}</td>
                      <td class="px-4 py-3">{{ row.notes || '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'bookings'">
                      <td class="px-4 py-3 font-mono">{{ row.barcode || '-' }}</td>
                      <td class="px-4 py-3 font-medium">{{ row.title || '-' }}</td>
                      <td class="px-4 py-3">{{ row.booked_at ? String(row.booked_at).slice(0, 10) : '-' }}</td>
                      <td class="px-4 py-3">{{ row.status || '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'read_on_location'">
                      <td class="px-4 py-3 font-mono">{{ row.barcode || '-' }}</td>
                      <td class="px-4 py-3 font-medium">{{ row.title || '-' }}</td>
                      <td class="px-4 py-3">{{ row.location || '-' }}</td>
                      <td class="px-4 py-3">{{ row.read_at ? String(row.read_at).slice(0, 16) : '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'visits'">
                      <td class="px-4 py-3">{{ row.location_library || '-' }}</td>
                      <td class="px-4 py-3">{{ row.location || '-' }}</td>
                      <td class="px-4 py-3">{{ row.purpose || '-' }}</td>
                      <td class="px-4 py-3">{{ row.visited_at ? String(row.visited_at).slice(0, 16) : '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'donations'">
                      <td class="px-4 py-3 font-medium">{{ row.item_title || '-' }}</td>
                      <td class="px-4 py-3">{{ row.quantity || 1 }}</td>
                      <td class="px-4 py-3">{{ row.notes || '-' }}</td>
                      <td class="px-4 py-3">{{ row.donated_at ? String(row.donated_at).slice(0, 10) : '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'renewals'">
                      <td class="px-4 py-3 font-mono">{{ row.loan_no || '-' }}</td>
                      <td class="px-4 py-3 font-mono">{{ row.barcode || '-' }}</td>
                      <td class="px-4 py-3 font-medium">{{ row.title || '-' }}</td>
                      <td class="px-4 py-3">{{ row.due_date ? String(row.due_date).slice(0, 10) : '-' }}</td>
                    </template>
                    <template v-else-if="activeSection === 'favorites'">
                      <td class="px-4 py-3 font-mono">{{ row.bibid || '-' }}</td>
                      <td class="px-4 py-3 font-medium">
                        <RouterLink :to="`/opac/${row.catalog_id}`" class="text-[#2563EB] hover:underline">
                          {{ row.title || '-' }}
                        </RouterLink>
                      </td>
                      <td class="px-4 py-3">{{ row.author || '-' }}</td>
                      <td class="px-4 py-3">{{ row.publisher || '-' }}</td>
                      <td class="px-4 py-3">
                        <button
                          type="button"
                          class="inline-flex items-center gap-1 text-rose-600 hover:underline"
                          @click="handleRemoveFavorite(Number(row.id))"
                        >
                          <Trash2 class="h-3.5 w-3.5" aria-hidden="true" /> Hapus
                        </button>
                      </td>
                    </template>
                    <template v-else>
                      <td class="px-4 py-3">{{ JSON.stringify(row) }}</td>
                    </template>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div
              v-if="lastPage > 1"
              class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs dark:border-slate-800"
            >
              <span>Halaman {{ currentPage }} dari {{ lastPage }}</span>
              <div class="flex gap-2">
                <button
                  type="button"
                  :disabled="currentPage <= 1"
                  class="rounded-lg border border-slate-300 px-3 py-1 disabled:opacity-50 dark:border-slate-700"
                  @click="selectSection(activeSection, currentPage - 1)"
                >
                  Sebelumnya
                </button>
                <button
                  type="button"
                  :disabled="currentPage >= lastPage"
                  class="rounded-lg border border-slate-300 px-3 py-1 disabled:opacity-50 dark:border-slate-700"
                  @click="selectSection(activeSection, currentPage + 1)"
                >
                  Berikutnya
                </button>
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>
