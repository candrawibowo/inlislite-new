<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import {
  ArrowLeft,
  Building2,
  CheckCircle2,
  MapPin,
  RefreshCw,
  RotateCcw,
  Search,
  UserCheck,
  UserPlus,
  UserRound,
  Users,
} from 'lucide-vue-next'
import {
  checkGuestbookMember,
  fetchGuestbookOptions,
  fetchGuestbookStats,
  submitPublicGuestbook,
  type GuestbookMemberCheck,
  type GuestbookOptions,
  type GuestbookStats,
  type GuestbookSubmitResult,
} from '@/services/publicGuestbookService'
import { ApiClientError } from '@/services/apiClient'

const STORAGE_KEY = 'inlislite_guestbook_location_v1'

const options = ref<GuestbookOptions>({
  libraries: [],
  tujuan_individu: [],
  tujuan_rombongan: [],
  profesi: [],
  pendidikan: [],
})
const loadingOptions = ref(true)

const selectedLibrary = ref('')
const selectedLocation = ref('')
const savedLocation = ref<{ library: string; location: string } | null>(null)
const isChangingLocation = ref(false)

const stats = ref<GuestbookStats>({
  anggota_today: 0,
  non_anggota_today: 0,
  rombongan_today: 0,
  total_today: 0,
  recent: [],
})

type ActiveTab = 'anggota' | 'non_anggota' | 'rombongan'
const activeTab = ref<ActiveTab>('anggota')

// Tab 1: Anggota
const memberNoInput = ref('')
const memberInputRef = ref<HTMLInputElement | null>(null)
const checkingMember = ref(false)
const memberCheckError = ref('')
const verifiedMember = ref<GuestbookMemberCheck | null>(null)
const memberPurpose = ref('Membaca / Riset')
const memberInfo = ref('')

// Tab 2: Non Anggota
const nonMemberForm = reactive({
  nama: '',
  profesi: '',
  pendidikan_terakhir: '',
  jenis_kelamin: '',
  alamat: '',
  tujuan_kunjungan: '',
  information: '',
})

// Tab 3: Rombongan
const groupForm = reactive({
  nama_ketua: '',
  telepon_ketua: '',
  asal_instansi: '',
  alamat_instansi: '',
  telepon_instansi: '',
  email_instansi: '',
  count_personel: 1,
  count_laki: 0,
  count_perempuan: 0,
  tujuan_kunjungan: '',
  information: '',
  profesi: {
    pns: 0,
    pswasta: 0,
    peneliti: 0,
    guru: 0,
    dosen: 0,
    pensiunan: 0,
    tni: 0,
    wiraswasta: 0,
    pelajar: 0,
    mahasiswa: 0,
    lainnya: 0,
  },
  pendidikan: {
    sd: 0,
    smp: 0,
    sma: 0,
    d1: 0,
    d2: 0,
    d3: 0,
    s1: 0,
    s2: 0,
    s3: 0,
  },
})

const submitting = ref(false)
const submitError = ref('')
const lastSubmit = ref<GuestbookSubmitResult | null>(null)

const availableLocations = computed(() => {
  const found = options.value.libraries.find((item) => item.name === selectedLibrary.value)
  return found?.locations ?? []
})

const showLocationSetup = computed(() => !savedLocation.value || isChangingLocation.value)

async function loadInitial() {
  loadingOptions.value = true
  try {
    const res = await fetchGuestbookOptions()
    options.value = res.data

    const raw = localStorage.getItem(STORAGE_KEY)
    if (raw) {
      const parsed = JSON.parse(raw) as { library?: string; location?: string }
      if (parsed.library && parsed.location) {
        savedLocation.value = { library: parsed.library, location: parsed.location }
        selectedLibrary.value = parsed.library
        selectedLocation.value = parsed.location
        await loadStats()
        return
      }
    }

    if (options.value.libraries.length > 0) {
      selectedLibrary.value = options.value.libraries[0]?.name ?? ''
      selectedLocation.value = options.value.libraries[0]?.locations[0] ?? ''
    }
  } finally {
    loadingOptions.value = false
  }
}

watch(selectedLibrary, (newLib) => {
  const group = options.value.libraries.find((l) => l.name === newLib)
  if (group && !group.locations.includes(selectedLocation.value)) {
    selectedLocation.value = group.locations[0] ?? ''
  }
})

async function loadStats() {
  if (!savedLocation.value) return
  try {
    const res = await fetchGuestbookStats(savedLocation.value.location)
    stats.value = res.data
  } catch {
    // Non-blocking
  }
}

async function saveLocation() {
  if (!selectedLibrary.value || !selectedLocation.value) return
  const payload = { library: selectedLibrary.value, location: selectedLocation.value }
  localStorage.setItem(STORAGE_KEY, JSON.stringify(payload))
  savedLocation.value = payload
  isChangingLocation.value = false
  await loadStats()
  await nextTick()
  if (activeTab.value === 'anggota') {
    memberInputRef.value?.focus()
  }
}

function openChangeLocation() {
  if (savedLocation.value) {
    selectedLibrary.value = savedLocation.value.library
    selectedLocation.value = savedLocation.value.location
  }
  isChangingLocation.value = true
}

function switchTab(tab: ActiveTab) {
  activeTab.value = tab
  submitError.value = ''
  lastSubmit.value = null
  if (tab === 'anggota') {
    nextTick(() => memberInputRef.value?.focus())
  }
}

async function handleCheckMember() {
  memberCheckError.value = ''
  submitError.value = ''
  const code = memberNoInput.value.trim()
  if (!code) {
    memberCheckError.value = 'Silakan masukkan atau pindai Nomor Anggota terlebih dahulu.'
    return
  }

  checkingMember.value = true
  try {
    const res = await checkGuestbookMember(code)
    verifiedMember.value = res.data
    memberPurpose.value = options.value.tujuan_individu[0] ?? 'Membaca / Riset'
    memberInfo.value = ''
  } catch (err) {
    verifiedMember.value = null
    memberCheckError.value =
      err instanceof ApiClientError ? err.message : 'Gagal memeriksa nomor anggota.'
  } finally {
    checkingMember.value = false
  }
}

function resetMemberForm() {
  memberNoInput.value = ''
  memberCheckError.value = ''
  verifiedMember.value = null
  memberPurpose.value = options.value.tujuan_individu[0] ?? 'Membaca / Riset'
  memberInfo.value = ''
  submitError.value = ''
  nextTick(() => memberInputRef.value?.focus())
}

function resetNonMemberForm() {
  nonMemberForm.nama = ''
  nonMemberForm.profesi = ''
  nonMemberForm.pendidikan_terakhir = ''
  nonMemberForm.jenis_kelamin = ''
  nonMemberForm.alamat = ''
  nonMemberForm.tujuan_kunjungan = ''
  nonMemberForm.information = ''
  submitError.value = ''
}

function resetGroupForm() {
  groupForm.nama_ketua = ''
  groupForm.telepon_ketua = ''
  groupForm.asal_instansi = ''
  groupForm.alamat_instansi = ''
  groupForm.telepon_instansi = ''
  groupForm.email_instansi = ''
  groupForm.count_personel = 1
  groupForm.count_laki = 0
  groupForm.count_perempuan = 0
  groupForm.tujuan_kunjungan = ''
  groupForm.information = ''
  Object.keys(groupForm.profesi).forEach((k) => {
    groupForm.profesi[k as keyof typeof groupForm.profesi] = 0
  })
  Object.keys(groupForm.pendidikan).forEach((k) => {
    groupForm.pendidikan[k as keyof typeof groupForm.pendidikan] = 0
  })
  submitError.value = ''
}

async function handleSubmitMember() {
  if (!savedLocation.value || !verifiedMember.value) return
  submitError.value = ''
  submitting.value = true
  try {
    const res = await submitPublicGuestbook({
      tab: 'anggota',
      member_no: verifiedMember.value.member_no,
      tujuan_kunjungan: memberPurpose.value,
      information: memberInfo.value,
      location_library: savedLocation.value.library,
      location: savedLocation.value.location,
    })
    lastSubmit.value = res.data
    stats.value.anggota_today = res.data.stats.anggota_today
    stats.value.non_anggota_today = res.data.stats.non_anggota_today
    stats.value.rombongan_today = res.data.stats.rombongan_today
    stats.value.total_today = res.data.stats.total_today
    resetMemberForm()
    await loadStats()
  } catch (err) {
    submitError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan buku tamu.'
  } finally {
    submitting.value = false
  }
}

async function handleSubmitNonMember() {
  if (!savedLocation.value) return
  submitError.value = ''
  if (!nonMemberForm.nama.trim()) {
    submitError.value = 'Nama lengkap wajib diisi.'
    return
  }

  submitting.value = true
  try {
    const res = await submitPublicGuestbook({
      tab: 'non_anggota',
      ...nonMemberForm,
      location_library: savedLocation.value.library,
      location: savedLocation.value.location,
    })
    lastSubmit.value = res.data
    stats.value.anggota_today = res.data.stats.anggota_today
    stats.value.non_anggota_today = res.data.stats.non_anggota_today
    stats.value.rombongan_today = res.data.stats.rombongan_today
    stats.value.total_today = res.data.stats.total_today
    resetNonMemberForm()
    await loadStats()
  } catch (err) {
    submitError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan buku tamu.'
  } finally {
    submitting.value = false
  }
}

async function handleSubmitGroup() {
  if (!savedLocation.value) return
  submitError.value = ''
  if (!groupForm.nama_ketua.trim() || !groupForm.asal_instansi.trim()) {
    submitError.value = 'Nama Ketua dan Asal Instansi wajib diisi.'
    return
  }

  submitting.value = true
  try {
    const res = await submitPublicGuestbook({
      tab: 'rombongan',
      nama_ketua: groupForm.nama_ketua,
      telepon_ketua: groupForm.telepon_ketua,
      asal_instansi: groupForm.asal_instansi,
      alamat_instansi: groupForm.alamat_instansi,
      telepon_instansi: groupForm.telepon_instansi,
      email_instansi: groupForm.email_instansi,
      count_personel: Number(groupForm.count_personel) || 1,
      count_laki: Number(groupForm.count_laki) || 0,
      count_perempuan: Number(groupForm.count_perempuan) || 0,
      tujuan_kunjungan: groupForm.tujuan_kunjungan,
      information: groupForm.information,
      location_library: savedLocation.value.library,
      location: savedLocation.value.location,
    })
    lastSubmit.value = res.data
    stats.value.anggota_today = res.data.stats.anggota_today
    stats.value.non_anggota_today = res.data.stats.non_anggota_today
    stats.value.rombongan_today = res.data.stats.rombongan_today
    stats.value.total_today = res.data.stats.total_today
    resetGroupForm()
    await loadStats()
  } catch (err) {
    submitError.value =
      err instanceof ApiClientError ? err.message : 'Gagal menyimpan buku tamu rombongan.'
  } finally {
    submitting.value = false
  }
}

const groupProfesiFields: Array<{ key: keyof typeof groupForm.profesi; label: string }> = [
  { key: 'pns', label: 'PNS' },
  { key: 'pswasta', label: 'Pegawai Swasta' },
  { key: 'peneliti', label: 'Peneliti' },
  { key: 'guru', label: 'Guru' },
  { key: 'dosen', label: 'Dosen' },
  { key: 'pensiunan', label: 'Pensiunan' },
  { key: 'tni', label: 'TNI' },
  { key: 'wiraswasta', label: 'Wiraswasta' },
  { key: 'pelajar', label: 'Pelajar' },
  { key: 'mahasiswa', label: 'Mahasiswa' },
  { key: 'lainnya', label: 'Lainnya' },
]

const groupPendidikanFields: Array<{ key: keyof typeof groupForm.pendidikan; label: string }> = [
  { key: 'sd', label: 'SD' },
  { key: 'smp', label: 'SMP (sederajat)' },
  { key: 'sma', label: 'SMA (sederajat)' },
  { key: 'd1', label: 'Diploma (D1)' },
  { key: 'd2', label: 'Diploma (D2)' },
  { key: 'd3', label: 'Diploma (D3)' },
  { key: 's1', label: 'Sarjana (S1)' },
  { key: 's2', label: 'Magister (S2)' },
  { key: 's3', label: 'Doktor (S3)' },
]

onMounted(async () => {
  await loadInitial()
  if (!showLocationSetup.value && activeTab.value === 'anggota') {
    await nextTick()
    memberInputRef.value?.focus()
  }
})
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Header -->
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div>
            <p class="text-sm font-semibold leading-tight">Buku Tamu Pengunjung</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <button
            v-if="savedLocation && !showLocationSetup"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            @click="openChangeLocation"
          >
            <MapPin class="h-3.5 w-3.5 text-[#008037]" aria-hidden="true" />
            <span class="hidden sm:inline">{{ savedLocation.location }}</span>
            <span class="text-slate-400">|</span>
            <span>Ganti Lokasi</span>
          </button>

          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Portal
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
      <div
        v-if="loadingOptions"
        class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#008037]" aria-hidden="true" />
        <p class="mt-3 text-sm text-slate-500">Memuat konfigurasi Buku Tamu...</p>
      </div>

      <!-- LANGKAH 1: Setting Lokasi Buku Tamu -->
      <section
        v-else-if="showLocationSetup"
        class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="flex items-center gap-3">
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-400">
            <Building2 class="h-5 w-5" aria-hidden="true" />
          </div>
          <div>
            <h1 class="text-lg font-semibold tracking-tight">Pilih Lokasi Buku Tamu</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Tentukan perpustakaan dan lokasi layanan untuk pencatatan kunjungan tamu.
            </p>
          </div>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="saveLocation">
          <div>
            <label for="gb-library" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Perpustakaan <span class="text-rose-500">*</span>
            </label>
            <select
              id="gb-library"
              v-model="selectedLibrary"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            >
              <option v-for="lib in options.libraries" :key="lib.name" :value="lib.name">
                {{ lib.name }}
              </option>
            </select>
          </div>

          <div>
            <label for="gb-location" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Lokasi Layanan <span class="text-rose-500">*</span>
            </label>
            <select
              id="gb-location"
              v-model="selectedLocation"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            >
              <option v-for="loc in availableLocations" :key="loc" :value="loc">
                {{ loc }}
              </option>
            </select>
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button
              v-if="savedLocation"
              type="button"
              class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="isChangingLocation = false"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#006B2E]"
            >
              Simpan
            </button>
          </div>
        </form>
      </section>

      <!-- LANGKAH 2: Buku Tamu 3 Tab -->
      <div v-else class="space-y-6">
        <!-- Ringkasan Kunjungan Hari Ini -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-[#008037]">{{ stats.total_today }}</p>
          </div>
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Anggota</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.anggota_today }}</p>
          </div>
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Non Anggota</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ stats.non_anggota_today }}</p>
          </div>
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rombongan</p>
            <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ stats.rombongan_today }}</p>
          </div>
        </div>

        <!-- Notifikasi Sukses dengan Transisi Halus -->
        <Transition
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="translate-y-2 opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-if="lastSubmit"
            class="flex items-start justify-between gap-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10"
          >
            <div class="flex items-start gap-3">
              <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
              <div>
                <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">
                  Selamat datang, {{ lastSubmit.visitor_name }}! Kunjungan Anda berhasil dicatat.
                </p>
                <p class="mt-0.5 text-xs text-emerald-700 dark:text-emerald-300">
                  <span v-if="lastSubmit.member_no">No. Anggota: {{ lastSubmit.member_no }}</span>
                  <span v-else-if="lastSubmit.no_pengunjung">No. Pengunjung: {{ lastSubmit.no_pengunjung }}</span>
                  <span v-if="lastSubmit.asal_instansi"> • {{ lastSubmit.asal_instansi }} ({{ lastSubmit.count_personel }} orang)</span>
                </p>
              </div>
            </div>
            <button
              type="button"
              class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300"
              @click="lastSubmit = null"
            >
              Tutup
            </button>
          </div>
        </Transition>

        <!-- Card Utama 3 Tab -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <!-- Tab Navigation (Anggota, Non Anggota, Rombongan) -->
          <div class="flex border-b border-slate-200 bg-slate-50/70 px-4 pt-3 dark:border-slate-800 dark:bg-slate-900/60" role="tablist">
            <button
              type="button"
              role="tab"
              :aria-selected="activeTab === 'anggota'"
              class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-xs font-semibold transition"
              :class="activeTab === 'anggota'
                ? 'border-[#008037] text-[#008037]'
                : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
              @click="switchTab('anggota')"
            >
              <UserCheck class="h-4 w-4" aria-hidden="true" />
              Anggota
            </button>

            <button
              type="button"
              role="tab"
              :aria-selected="activeTab === 'non_anggota'"
              class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-xs font-semibold transition"
              :class="activeTab === 'non_anggota'
                ? 'border-[#008037] text-[#008037]'
                : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
              @click="switchTab('non_anggota')"
            >
              <UserPlus class="h-4 w-4" aria-hidden="true" />
              Non Anggota
            </button>

            <button
              type="button"
              role="tab"
              :aria-selected="activeTab === 'rombongan'"
              class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-xs font-semibold transition"
              :class="activeTab === 'rombongan'
                ? 'border-[#008037] text-[#008037]'
                : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
              @click="switchTab('rombongan')"
            >
              <Users class="h-4 w-4" aria-hidden="true" />
              Rombongan
            </button>
          </div>

          <div class="p-6 sm:p-8">
            <div
              v-if="submitError"
              role="alert"
              class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
            >
              {{ submitError }}
            </div>

            <!-- TAB 1: ANGGOTA -->
            <div v-if="activeTab === 'anggota'" class="space-y-6">
              <form class="mx-auto max-w-lg space-y-4" @submit.prevent="handleCheckMember">
                <div>
                  <label for="gb-member-no" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    No. Anggota <span class="text-rose-500">*</span>
                  </label>
                  <div class="mt-1.5 flex gap-2">
                    <input
                      id="gb-member-no"
                      ref="memberInputRef"
                      v-model="memberNoInput"
                      type="text"
                      autocomplete="off"
                      placeholder="Pindai atau ketik Nomor Anggota..."
                      class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800"
                    />
                    <button
                      type="submit"
                      :disabled="checkingMember"
                      class="inline-flex items-center gap-1.5 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
                    >
                      <Search class="h-4 w-4" aria-hidden="true" />
                      {{ checkingMember ? 'Cek...' : 'Cek' }}
                    </button>
                  </div>
                </div>

                <div
                  v-if="memberCheckError"
                  role="alert"
                  class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
                >
                  {{ memberCheckError }}
                </div>
              </form>

              <!-- Detail Member (#detail-member) -->
              <form
                v-if="verifiedMember"
                class="mx-auto max-w-xl space-y-5 rounded-2xl border border-slate-200 bg-slate-50/60 p-5 dark:border-slate-800 dark:bg-slate-800/40"
                @submit.prevent="handleSubmitMember"
              >
                <div class="flex items-center gap-3.5 border-b border-slate-200 pb-4 dark:border-slate-700">
                  <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-800">
                    <img
                      v-if="verifiedMember.photo_url"
                      :src="verifiedMember.photo_url"
                      :alt="verifiedMember.fullname"
                      class="h-full w-full object-cover"
                    />
                    <UserRound v-else class="h-7 w-7" aria-hidden="true" />
                  </div>
                  <div>
                    <p class="text-xs font-semibold text-[#008037]">{{ verifiedMember.member_no }}</p>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ verifiedMember.fullname }}</h2>
                  </div>
                </div>

                <div>
                  <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan Kunjungan</p>
                  <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <label
                      v-for="tujuan in options.tujuan_individu"
                      :key="tujuan"
                      class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs transition hover:border-blue-300 dark:border-slate-700 dark:bg-slate-900"
                    >
                      <input v-model="memberPurpose" type="radio" :value="tujuan" class="accent-[#008037]" />
                      <span>{{ tujuan }}</span>
                    </label>
                  </div>
                </div>

                <div>
                  <label for="gb-member-info" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Informasi yang anda cari
                  </label>
                  <textarea
                    id="gb-member-info"
                    v-model="memberInfo"
                    rows="2"
                    placeholder="Opsional: tuliskan judul/subjek atau layanan yang dicari..."
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-900"
                  />
                </div>

                <div class="flex items-center gap-2">
                  <button
                    type="submit"
                    :disabled="submitting"
                    class="rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
                  >
                    {{ submitting ? 'Menyimpan...' : 'Simpan' }}
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    @click="resetMemberForm"
                  >
                    <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                    Ulangi
                  </button>
                </div>
              </form>
            </div>

            <!-- TAB 2: NON ANGGOTA -->
            <form v-else-if="activeTab === 'non_anggota'" class="space-y-5" @submit.prevent="handleSubmitNonMember">
              <div class="grid gap-5 sm:grid-cols-2">
                <div>
                  <label for="nm-nama" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama <span class="text-rose-500">*</span>
                  </label>
                  <input
                    id="nm-nama"
                    v-model="nonMemberForm.nama"
                    type="text"
                    required
                    placeholder="Nama lengkap pengunjung"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="nm-tujuan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tujuan Kunjungan
                  </label>
                  <select
                    id="nm-tujuan"
                    v-model="nonMemberForm.tujuan_kunjungan"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800"
                  >
                    <option value="">Pilih Tujuan Kunjungan</option>
                    <option v-for="tujuan in options.tujuan_individu" :key="tujuan" :value="tujuan">
                      {{ tujuan }}
                    </option>
                  </select>
                </div>
              </div>

              <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Kelamin</p>
                <div class="mt-2 flex flex-wrap gap-3">
                  <label
                    v-for="jk in ['Laki-laki', 'Perempuan']"
                    :key="jk"
                    class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-xs dark:border-slate-700"
                  >
                    <input v-model="nonMemberForm.jenis_kelamin" type="radio" :value="jk" class="accent-[#008037]" />
                    <span>{{ jk }}</span>
                  </label>
                </div>
              </div>

              <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Profesi</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-4">
                  <label
                    v-for="p in options.profesi"
                    :key="p"
                    class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs dark:border-slate-700"
                  >
                    <input v-model="nonMemberForm.profesi" type="radio" :value="p" class="accent-[#008037]" />
                    <span>{{ p }}</span>
                  </label>
                </div>
              </div>

              <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pendidikan Terakhir</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-4">
                  <label
                    v-for="edu in options.pendidikan"
                    :key="edu"
                    class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs dark:border-slate-700"
                  >
                    <input v-model="nonMemberForm.pendidikan_terakhir" type="radio" :value="edu" class="accent-[#008037]" />
                    <span>{{ edu }}</span>
                  </label>
                </div>
              </div>

              <div class="grid gap-5 sm:grid-cols-2">
                <div>
                  <label for="nm-alamat" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Alamat
                  </label>
                  <textarea
                    id="nm-alamat"
                    v-model="nonMemberForm.alamat"
                    rows="2"
                    placeholder="Alamat domisili / instansi..."
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="nm-info" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Informasi yang anda cari
                  </label>
                  <textarea
                    id="nm-info"
                    v-model="nonMemberForm.information"
                    rows="2"
                    placeholder="Koleksi / topik yang dicari..."
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
              </div>

              <div class="flex items-center gap-2 pt-2">
                <button
                  type="submit"
                  :disabled="submitting"
                  class="rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
                >
                  {{ submitting ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                  @click="resetNonMemberForm"
                >
                  <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                  Ulangi
                </button>
              </div>
            </form>

            <!-- TAB 3: ROMBONGAN -->
            <form v-else class="space-y-6" @submit.prevent="handleSubmitGroup">
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="grp-ketua" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nama Ketua Rombongan <span class="text-rose-500">*</span>
                  </label>
                  <input
                    id="grp-ketua"
                    v-model="groupForm.nama_ketua"
                    type="text"
                    required
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="grp-telp-ketua" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Nomor Telepon Ketua
                  </label>
                  <input
                    id="grp-telp-ketua"
                    v-model="groupForm.telepon_ketua"
                    type="text"
                    inputmode="numeric"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="grp-instansi" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Asal Instansi <span class="text-rose-500">*</span>
                  </label>
                  <input
                    id="grp-instansi"
                    v-model="groupForm.asal_instansi"
                    type="text"
                    required
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="grp-telp-instansi" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Telepon Instansi
                  </label>
                  <input
                    id="grp-telp-instansi"
                    v-model="groupForm.telepon_instansi"
                    type="text"
                    inputmode="numeric"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="grp-email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Email Instansi
                  </label>
                  <input
                    id="grp-email"
                    v-model="groupForm.email_instansi"
                    type="email"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>

                <div>
                  <label for="grp-alamat" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Alamat Instansi
                  </label>
                  <input
                    id="grp-alamat"
                    v-model="groupForm.alamat_instansi"
                    type="text"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
              </div>

              <!-- Jumlah Personel & Jenis Kelamin -->
              <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-800/40">
                <div>
                  <label for="grp-total" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Jumlah Personel <span class="text-rose-500">*</span>
                  </label>
                  <input
                    id="grp-total"
                    v-model.number="groupForm.count_personel"
                    type="number"
                    min="1"
                    required
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
                  />
                </div>
                <div>
                  <label for="grp-laki" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Laki-laki
                  </label>
                  <input
                    id="grp-laki"
                    v-model.number="groupForm.count_laki"
                    type="number"
                    min="0"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
                  />
                </div>
                <div>
                  <label for="grp-perempuan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Perempuan
                  </label>
                  <input
                    id="grp-perempuan"
                    v-model.number="groupForm.count_perempuan"
                    type="number"
                    min="0"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
                  />
                </div>
              </div>

              <!-- Rincian Pekerjaan -->
              <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pekerjaan (Jumlah Orang)</p>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                  <div
                    v-for="item in groupProfesiFields"
                    :key="item.key"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-1.5 dark:border-slate-700"
                  >
                    <input
                      :id="`grp-prof-${item.key}`"
                      v-model.number="groupForm.profesi[item.key]"
                      type="number"
                      min="0"
                      class="w-14 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                    <label :for="`grp-prof-${item.key}`" class="text-xs text-slate-700 dark:text-slate-300">
                      {{ item.label }}
                    </label>
                  </div>
                </div>
              </div>

              <!-- Rincian Pendidikan Terakhir -->
              <div>
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pendidikan Terakhir (Jumlah Orang)</p>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                  <div
                    v-for="item in groupPendidikanFields"
                    :key="item.key"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-1.5 dark:border-slate-700"
                  >
                    <input
                      :id="`grp-edu-${item.key}`"
                      v-model.number="groupForm.pendidikan[item.key]"
                      type="number"
                      min="0"
                      class="w-14 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                    />
                    <label :for="`grp-edu-${item.key}`" class="text-xs text-slate-700 dark:text-slate-300">
                      {{ item.label }}
                    </label>
                  </div>
                </div>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="grp-tujuan" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Tujuan Kunjungan
                  </label>
                  <select
                    id="grp-tujuan"
                    v-model="groupForm.tujuan_kunjungan"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  >
                    <option value="">Pilih Tujuan Kunjungan</option>
                    <option v-for="tujuan in options.tujuan_rombongan" :key="tujuan" :value="tujuan">
                      {{ tujuan }}
                    </option>
                  </select>
                </div>

                <div>
                  <label for="grp-info" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Informasi yang anda cari
                  </label>
                  <textarea
                    id="grp-info"
                    v-model="groupForm.information"
                    rows="2"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                  />
                </div>
              </div>

              <div class="flex items-center gap-2 pt-2">
                <button
                  type="submit"
                  :disabled="submitting"
                  class="rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] disabled:opacity-60"
                >
                  {{ submitting ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                  @click="resetGroupForm"
                >
                  <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                  Ulangi
                </button>
              </div>
            </form>
          </div>
        </section>

        <!-- 5 Kunjungan Terbaru Hari Ini -->
        <section
          v-if="stats.recent.length > 0"
          class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Kunjungan Terbaru Hari Ini ({{ savedLocation?.location }})
          </h3>
          <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
            <li
              v-for="item in stats.recent"
              :key="item.id"
              class="flex items-center justify-between gap-4 py-2.5 text-xs"
            >
              <div class="min-w-0">
                <p class="truncate font-medium text-slate-900 dark:text-slate-100">
                  {{ item.visitor_name }}
                  <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ item.visitor_type }}
                  </span>
                </p>
                <p class="truncate text-slate-500 dark:text-slate-400">
                  {{ item.member_no || item.no_pengunjung || '-' }} • {{ item.purpose || '-' }}
                </p>
              </div>
              <span class="shrink-0 text-[11px] text-slate-400">
                {{ item.visited_at ? new Date(item.visited_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '' }}
              </span>
            </li>
          </ul>
        </section>
      </div>
    </main>
  </div>
</template>
