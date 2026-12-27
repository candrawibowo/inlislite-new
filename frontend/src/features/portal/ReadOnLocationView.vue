<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import {
  ArrowLeft,
  Barcode,
  BookOpen,
  Building2,
  CheckCircle2,
  Clock,
  MapPin,
  RefreshCw,
  Search,
  UserCheck,
  UserRound,
  Users,
} from 'lucide-vue-next'
import {
  checkKioskMember,
  fetchPublicLocations,
  fetchReadOnLocationStats,
  scanPublicReadOnLocation,
  type KioskMemberCheck,
  type LibraryLocationGroup,
  type ReadOnLocationScanResult,
  type ReadOnLocationStats,
} from '@/services/publicReadOnLocationService'
import { ApiClientError } from '@/services/apiClient'

const STORAGE_KEY = 'inlislite_bacaditempat_location_v1'

const libraries = ref<LibraryLocationGroup[]>([])
const loadingLocations = ref(true)
const selectedLibrary = ref('')
const selectedLocation = ref('')
const savedLocation = ref<{ library: string; location: string } | null>(null)
const isChangingLocation = ref(false)

const stats = ref<ReadOnLocationStats>({
  eksemplar_today: 0,
  judul_today: 0,
  recent: [],
})

const memberNoInput = ref('')
const checkingMember = ref(false)
const memberError = ref('')
const activeVisitor = ref<{
  isMember: boolean
  member: KioskMemberCheck | null
} | null>(null)

const barcodeInput = ref('')
const scanningBook = ref(false)
const scanError = ref('')
const lastScanResult = ref<ReadOnLocationScanResult | null>(null)
const countdownSeconds = ref(0)

const memberInputRef = ref<HTMLInputElement | null>(null)
const barcodeInputRef = ref<HTMLInputElement | null>(null)

let countdownTimer: number | null = null

const availableLocations = computed(() => {
  const found = libraries.value.find((item) => item.name === selectedLibrary.value)
  return found?.locations ?? []
})

const showLocationSetup = computed(() => !savedLocation.value || isChangingLocation.value)

function clearCountdown() {
  if (countdownTimer !== null) {
    window.clearInterval(countdownTimer)
    countdownTimer = null
  }
  countdownSeconds.value = 0
}

function startResetCountdown() {
  clearCountdown()
  countdownSeconds.value = 10
  countdownTimer = window.setInterval(() => {
    if (countdownSeconds.value <= 1) {
      resetToVisitorStep()
    } else {
      countdownSeconds.value -= 1
    }
  }, 1000)
}

async function loadLocations() {
  loadingLocations.value = true
  try {
    const res = await fetchPublicLocations()
    libraries.value = res.data.libraries

    const rawSaved = localStorage.getItem(STORAGE_KEY)
    if (rawSaved) {
      const parsed = JSON.parse(rawSaved) as { library?: string; location?: string }
      if (parsed.library && parsed.location) {
        savedLocation.value = { library: parsed.library, location: parsed.location }
        selectedLibrary.value = parsed.library
        selectedLocation.value = parsed.location
        await loadStats()
        return
      }
    }

    if (libraries.value.length > 0) {
      selectedLibrary.value = libraries.value[0]?.name ?? ''
      selectedLocation.value = libraries.value[0]?.locations[0] ?? ''
    }
  } finally {
    loadingLocations.value = false
  }
}

watch(selectedLibrary, (newLib) => {
  const group = libraries.value.find((l) => l.name === newLib)
  if (group && !group.locations.includes(selectedLocation.value)) {
    selectedLocation.value = group.locations[0] ?? ''
  }
})

async function loadStats() {
  if (!savedLocation.value) return
  try {
    const res = await fetchReadOnLocationStats({
      location_library: savedLocation.value.library,
      location: savedLocation.value.location,
    })
    stats.value = res.data
  } catch {
    // Non-blocking for kiosk flow
  }
}

async function saveLocation() {
  if (!selectedLibrary.value || !selectedLocation.value) return
  const payload = {
    library: selectedLibrary.value,
    location: selectedLocation.value,
  }
  localStorage.setItem(STORAGE_KEY, JSON.stringify(payload))
  savedLocation.value = payload
  isChangingLocation.value = false
  resetToVisitorStep()
  await loadStats()
}

function openChangeLocation() {
  clearCountdown()
  if (savedLocation.value) {
    selectedLibrary.value = savedLocation.value.library
    selectedLocation.value = savedLocation.value.location
  }
  isChangingLocation.value = true
}

async function handleCheckMember() {
  memberError.value = ''
  const code = memberNoInput.value.trim()
  if (!code) {
    memberError.value = 'Silakan masukkan atau pindai Nomor Anggota terlebih dahulu.'
    return
  }

  checkingMember.value = true
  try {
    const res = await checkKioskMember(code)
    activeVisitor.value = {
      isMember: true,
      member: res.data,
    }
    lastScanResult.value = null
    scanError.value = ''
    await nextTick()
    barcodeInputRef.value?.focus()
  } catch (err) {
    memberError.value =
      err instanceof ApiClientError ? err.message : 'Gagal memeriksa nomor anggota. Silakan coba lagi.'
  } finally {
    checkingMember.value = false
  }
}

async function handleNotMember() {
  memberError.value = ''
  activeVisitor.value = {
    isMember: false,
    member: null,
  }
  lastScanResult.value = null
  scanError.value = ''
  await nextTick()
  barcodeInputRef.value?.focus()
}

async function handleScanCollection() {
  if (!savedLocation.value || !activeVisitor.value) return
  scanError.value = ''
  const barcode = barcodeInput.value.trim()
  if (!barcode) {
    scanError.value = 'Silakan masukkan atau pindai Nomor Barcode Koleksi.'
    return
  }

  scanningBook.value = true
  try {
    const res = await scanPublicReadOnLocation({
      barcode,
      is_member: activeVisitor.value.isMember,
      member_no: activeVisitor.value.member?.member_no ?? null,
      location_library: savedLocation.value.library,
      location: savedLocation.value.location,
    })
    lastScanResult.value = res.data
    stats.value.eksemplar_today = res.data.eksemplar_today
    stats.value.judul_today = res.data.judul_today
    barcodeInput.value = ''
    await loadStats()
    startResetCountdown()
  } catch (err) {
    scanError.value =
      err instanceof ApiClientError ? err.message : 'Gagal mencatat koleksi baca di tempat.'
  } finally {
    scanningBook.value = false
  }
}

function continueScanningSameVisitor() {
  clearCountdown()
  lastScanResult.value = null
  scanError.value = ''
  nextTick(() => barcodeInputRef.value?.focus())
}

function resetToVisitorStep() {
  clearCountdown()
  activeVisitor.value = null
  memberNoInput.value = ''
  memberError.value = ''
  barcodeInput.value = ''
  scanError.value = ''
  lastScanResult.value = null
  nextTick(() => memberInputRef.value?.focus())
}

onMounted(async () => {
  await loadLocations()
  if (!showLocationSetup.value) {
    await nextTick()
    memberInputRef.value?.focus()
  }
})

onBeforeUnmount(() => {
  clearCountdown()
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
            <p class="text-sm font-semibold leading-tight">Layanan Baca Ditempat</p>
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

    <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
      <!-- Loading awal lokasi -->
      <div
        v-if="loadingLocations"
        class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#008037]" aria-hidden="true" />
        <p class="mt-3 text-sm text-slate-500">Memuat daftar lokasi layanan...</p>
      </div>

      <!-- LANGKAH 1: Setting Lokasi (settinglocations) -->
      <section
        v-else-if="showLocationSetup"
        class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="flex items-center gap-3">
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-400">
            <Building2 class="h-5 w-5" aria-hidden="true" />
          </div>
          <div>
            <h1 class="text-lg font-semibold tracking-tight">Pilih Lokasi Layanan Baca Ditempat</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Tentukan perpustakaan dan ruang baca untuk perangkat kiosk ini sebelum memulai pemindaian.
            </p>
          </div>
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="saveLocation">
          <div>
            <label for="location-library" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Perpustakaan <span class="text-rose-500">*</span>
            </label>
            <select
              id="location-library"
              v-model="selectedLibrary"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            >
              <option v-for="lib in libraries" :key="lib.name" :value="lib.name">
                {{ lib.name }}
              </option>
            </select>
          </div>

          <div>
            <label for="location-room" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Lokasi / Ruang Baca <span class="text-rose-500">*</span>
            </label>
            <select
              id="location-room"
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
              class="inline-flex items-center gap-2 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#006B2E]"
            >
              Simpan
            </button>
          </div>
        </form>
      </section>

      <!-- LANGKAH 2 & 3: Kiosk Pindai Anggota & Koleksi -->
      <div v-else class="space-y-6">
        <!-- Info Lokasi & Statistik Hari Ini (sesuai pindaikoleksi.php) -->
        <div class="grid gap-4 sm:grid-cols-3">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Lokasi Aktif</p>
            <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
              {{ savedLocation?.location }}
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ savedLocation?.library }}</p>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Dibaca Hari Ini (Eksemplar)</p>
            <p class="mt-1 text-2xl font-bold text-[#008037]">{{ stats.eksemplar_today }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">Total pemanfaatan eksemplar</p>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Dibaca Hari Ini (Judul)</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ stats.judul_today }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">Total judul unik dibaca</p>
          </div>
        </div>

        <!-- LANGKAH 2: Pindai Nomor Anggota atau Bukan Anggota (pindaino.php) -->
        <section
          v-if="!activeVisitor"
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="mx-auto max-w-lg text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-400">
              <UserCheck class="h-6 w-6" aria-hidden="true" />
            </div>
            <h1 class="mt-4 text-xl font-semibold tracking-tight">Pindai Kartu Anggota</h1>
            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
              Silakan pindai atau ketik <strong>No. Anggota</strong> Anda, atau pilih <strong>Saya Bukan Anggota</strong>.
            </p>

            <form class="mt-6 space-y-4 text-left" @submit.prevent="handleCheckMember">
              <div>
                <label for="member-no-input" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                  Nomor Anggota
                </label>
                <div class="mt-1.5 flex gap-2">
                  <input
                    id="member-no-input"
                    ref="memberInputRef"
                    v-model="memberNoInput"
                    type="text"
                    autocomplete="off"
                    placeholder="Contoh: 20260001"
                    class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                  />
                  <button
                    type="submit"
                    :disabled="checkingMember"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#006B2E] disabled:opacity-60"
                  >
                    <Search class="h-4 w-4" aria-hidden="true" />
                    {{ checkingMember ? 'Memeriksa...' : 'Cek' }}
                  </button>
                </div>
              </div>

              <div
                v-if="memberError"
                role="alert"
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
              >
                {{ memberError }}
              </div>

              <div class="relative py-2">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                  <div class="w-full border-t border-slate-200 dark:border-slate-800" />
                </div>
                <div class="relative flex justify-center text-xs">
                  <span class="bg-white px-3 text-slate-400 dark:bg-slate-900">atau</span>
                </div>
              </div>

              <button
                type="button"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                @click="handleNotMember"
              >
                <Users class="h-4 w-4 text-slate-500" aria-hidden="true" />
                Saya Bukan Anggota
              </button>
            </form>
          </div>
        </section>

        <!-- LANGKAH 3: Pindai Barcode Koleksi (#pindaiKoleksi) -->
        <section
          v-else
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
        >
          <!-- Identitas Pengunjung Aktif -->
          <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5 dark:border-slate-800">
            <div class="flex items-center gap-3.5">
              <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800">
                <img
                  v-if="activeVisitor.member?.photo_url"
                  :src="activeVisitor.member.photo_url"
                  :alt="activeVisitor.member.fullname"
                  class="h-full w-full object-cover"
                />
                <UserRound v-else class="h-7 w-7" aria-hidden="true" />
              </div>
              <div>
                <span class="inline-flex items-center rounded-full bg-[#E6F4EC] px-2.5 py-0.5 text-[11px] font-semibold text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300">
                  {{ activeVisitor.isMember ? `Anggota • ${activeVisitor.member?.member_no}` : 'Pengunjung Non-Anggota' }}
                </span>
                <h2 class="mt-1 text-base font-semibold text-slate-900 dark:text-slate-100">
                  {{ activeVisitor.member?.fullname ?? 'Pengunjung Non-Anggota' }}
                </h2>
              </div>
            </div>

            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="resetToVisitorStep"
            >
              <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
              Ganti Pengunjung
            </button>
          </div>

          <!-- Form Pindai Koleksi -->
          <form class="mt-6 space-y-4" @submit.prevent="handleScanCollection">
            <div>
              <label for="collection-barcode-input" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Nomor Barcode Koleksi <span class="text-rose-500">*</span>
              </label>
              <div class="mt-1.5 flex gap-2">
                <div class="relative flex-1">
                  <Barcode class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                  <input
                    id="collection-barcode-input"
                    ref="barcodeInputRef"
                    v-model="barcodeInput"
                    type="text"
                    autocomplete="off"
                    placeholder="Pindai atau ketik Nomor Barcode Koleksi..."
                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                  />
                </div>
                <button
                  type="submit"
                  :disabled="scanningBook"
                  class="inline-flex items-center gap-1.5 rounded-xl bg-[#008037] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#006B2E] disabled:opacity-60"
                >
                  <BookOpen class="h-4 w-4" aria-hidden="true" />
                  {{ scanningBook ? 'Menyimpan...' : 'Simpan' }}
                </button>
              </div>
            </div>

            <div
              v-if="scanError"
              role="alert"
              class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
            >
              {{ scanError }}
            </div>
          </form>

          <!-- Hasil Simpan Koleksi dengan Transisi Halus + Countdown 10 Detik -->
          <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
          >
            <div
              v-if="lastScanResult"
              class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-500/30 dark:bg-emerald-500/10"
            >
              <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                  <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                  <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                      Koleksi Tercatat Dibaca Di Tempat
                    </p>
                    <h3 class="mt-1 text-base font-semibold text-slate-900 dark:text-slate-100">
                      {{ lastScanResult.title }}
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                      Barcode: <span class="font-mono font-semibold">{{ lastScanResult.barcode }}</span>
                      <span v-if="lastScanResult.call_number"> • No. Panggil: {{ lastScanResult.call_number }}</span>
                    </p>
                  </div>
                </div>

                <div
                  v-if="countdownSeconds > 0"
                  class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700 shadow-xs dark:bg-slate-900 dark:text-emerald-300"
                >
                  <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                  Reset otomatis {{ countdownSeconds }}d
                </div>
              </div>

              <div class="mt-4 flex flex-wrap gap-2">
                <button
                  type="button"
                  class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                  @click="continueScanningSameVisitor"
                >
                  Pindai Koleksi Lain
                </button>
                <button
                  type="button"
                  class="rounded-xl border border-emerald-300 bg-white px-4 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50 dark:border-emerald-700 dark:bg-slate-900 dark:text-emerald-200"
                  @click="resetToVisitorStep"
                >
                  Selesai Sekarang
                </button>
              </div>
            </div>
          </Transition>
        </section>

        <!-- Riwayat Terbaru Hari Ini (ringan, max 5) -->
        <section
          v-if="stats.recent.length > 0"
          class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Aktivitas Terbaru Hari Ini ({{ savedLocation?.location }})
          </h3>
          <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
            <li
              v-for="item in stats.recent"
              :key="item.id"
              class="flex items-center justify-between gap-4 py-2.5 text-xs"
            >
              <div class="min-w-0">
                <p class="truncate font-medium text-slate-900 dark:text-slate-100">{{ item.title }}</p>
                <p class="text-slate-500 dark:text-slate-400">
                  {{ item.visitor_name ?? 'Pengunjung' }}
                  <span v-if="item.member_no">({{ item.member_no }})</span>
                  • <span class="font-mono">{{ item.barcode }}</span>
                </p>
              </div>
              <span class="shrink-0 text-[11px] text-slate-400">
                {{ item.read_at ? new Date(item.read_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '' }}
              </span>
            </li>
          </ul>
        </section>
      </div>
    </main>
  </div>
</template>
