<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowUpRight,
  BarChart3,
  BookMarked,
  BookOpenCheck,
  ClipboardCheck,
  FileText,
  Globe,
  Moon,
  ShieldCheck,
  Sun,
  UserCheck,
  UserPlus,
} from 'lucide-vue-next'
import { useAuthStore } from '@/features/auth/authStore'
import IopriLogo from '@/components/IopriLogo.vue'
import portalLibraryBg from '@/assets/portal-library-bg.webp'

const auth = useAuthStore()
const isDark = ref(false)

onMounted(() => {
  const saved = localStorage.getItem('inislite_theme')
  isDark.value = saved === 'dark'
  document.documentElement.classList.toggle('dark', isDark.value)
})

function toggleTheme(): void {
  isDark.value = !isDark.value
  document.documentElement.classList.toggle('dark', isDark.value)
  localStorage.setItem('inislite_theme', isDark.value ? 'dark' : 'light')
}

interface PortalServiceItem {
  id: string
  title: string
  subtitle: string
  to: string
  icon: unknown
  badge?: string
  accent?: boolean
}

const services: PortalServiceItem[] = [
  {
    id: 'opac',
    title: 'OPAC',
    subtitle: 'Telusuri katalog buku, nomor panggil & ketersediaan rak.',
    to: '/opac',
    icon: Globe,
  },
  {
    id: 'digital',
    title: 'Layanan Koleksi Digital',
    subtitle: 'Baca e-book, repositori PDF & dokumen digital.',
    to: '/layanan-digital',
    icon: BookOpenCheck,
  },
  {
    id: 'articles',
    title: 'Artikel',
    subtitle: 'Indeks artikel jurnal, majalah & terbitan berkala.',
    to: '/artikel',
    icon: FileText,
  },
  {
    id: 'guestbook',
    title: 'Buku Tamu',
    subtitle: 'Catat kunjungan harian pemustaka secara cepat.',
    to: '/buku-tamu',
    icon: ClipboardCheck,
  },
  {
    id: 'read-on-location',
    title: 'Baca Ditempat',
    subtitle: 'Catat koleksi yang dibaca langsung di ruang layanan.',
    to: '/baca-ditempat',
    icon: BookMarked,
  },
  {
    id: 'member-register',
    title: 'Pendaftaran Anggota',
    subtitle: 'Registrasi keanggotaan perpustakaan secara mandiri.',
    to: '/pendaftaran-anggota',
    icon: UserPlus,
  },
  {
    id: 'member-portal',
    title: 'Keanggotaan Online',
    subtitle: 'Pantau pinjaman aktif, jatuh tempo & profil anggota.',
    to: '/keanggotaan-online',
    icon: UserCheck,
  },
  {
    id: 'statistics',
    title: 'Statistik',
    subtitle: 'Ringkasan publik koleksi, kunjungan & sirkulasi.',
    to: '/statistik',
    icon: BarChart3,
  },
  {
    id: 'backoffice',
    title: 'Back Office',
    subtitle: 'Portal pengelolaan internal petugas & administrator.',
    to: '/backoffice',
    icon: ShieldCheck,
    badge: 'Petugas',
    accent: true,
  },
]
</script>

<template>
  <div class="relative flex min-h-screen flex-col overflow-hidden bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Background Ilustrasi Perpustakaan Modern -->
    <div
      aria-hidden="true"
      class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-55 dark:opacity-35"
      :style="{ backgroundImage: `url(${portalLibraryBg})` }"
    />
    <div
      aria-hidden="true"
      class="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-50/60 via-slate-50/40 to-slate-100/70 dark:from-slate-950/75 dark:via-slate-950/55 dark:to-slate-950/80"
    />

    <!-- Header Ringkas -->
    <header class="relative z-20 border-b border-slate-200/70 bg-white/95 dark:border-slate-800/80 dark:bg-slate-900/95">
      <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div class="flex flex-col leading-tight">
            <span class="text-sm font-semibold tracking-tight text-slate-900 dark:text-white">
              Iopri Library
            </span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">
              Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </span>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-200/90 bg-white/80 p-1.5 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
            :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
            @click="toggleTheme"
          >
            <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
            <Moon v-else class="h-4 w-4" aria-hidden="true" />
          </button>

          <RouterLink
            to="/backoffice"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white shadow-xs transition hover:bg-[#006B2E]"
          >
            <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
            <span>{{ auth.isAuthenticated ? 'Buka Back Office' : 'Login Petugas' }}</span>
          </RouterLink>
        </div>
      </div>
    </header>

    <!-- Kontainer Bento 3x3 Terpadu -->
    <main class="relative z-10 mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 py-6 sm:px-6">
      <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white/95 shadow-[0_20px_50px_-15px_rgba(15,23,42,0.12)] dark:border-slate-800 dark:bg-slate-900/95">
        <!-- Header Card -->
        <div class="border-b border-slate-200/80 px-6 py-4 dark:border-slate-800">
          <p class="text-xs font-semibold uppercase tracking-wider text-[#008037] dark:text-emerald-400">
            Welcome to Iopri Library
          </p>
          <h1 class="mt-0.5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">
            Pilih Layanan Perpustakaan
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Akses katalog publik, layanan keanggotaan, dan pengelolaan internal dalam satu portal.
          </p>
        </div>

        <!-- Grid 3x3 Hairline (Tanpa Kotak Bertumpuk) -->
        <div class="grid gap-px bg-slate-200/75 sm:grid-cols-2 lg:grid-cols-3 dark:bg-slate-800/80">
          <RouterLink
            v-for="item in services"
            :key="item.id"
            :to="item.to"
            class="group relative flex flex-col justify-between p-5 transition-colors duration-150"
            :class="
              item.accent
                ? 'bg-[#008037] text-white hover:bg-[#006B2E]'
                : 'bg-white text-slate-900 hover:bg-slate-50/90 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800/70'
            "
          >
            <div class="flex items-start justify-between gap-3">
              <div
                class="flex h-9 w-9 items-center justify-center rounded-lg transition-colors"
                :class="
                  item.accent
                    ? 'bg-white/15 text-white'
                    : 'bg-slate-100 text-slate-700 group-hover:bg-[#E6F4EC] group-hover:text-[#008037] dark:bg-slate-800 dark:text-slate-300 dark:group-hover:bg-[#008037]/20 dark:group-hover:text-emerald-400'
                "
              >
                <component :is="item.icon" class="h-4 w-4" aria-hidden="true" />
              </div>

              <div class="flex items-center gap-1.5">
                <span
                  v-if="item.badge"
                  class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-medium text-white"
                >
                  {{ item.badge }}
                </span>
                <ArrowUpRight
                  class="h-4 w-4 transition-transform duration-150 group-hover:-translate-y-0.5 group-hover:translate-x-0.5"
                  :class="item.accent ? 'text-[#E6F4EC]' : 'text-slate-300 group-hover:text-[#008037] dark:text-slate-600 dark:group-hover:text-emerald-400'"
                  aria-hidden="true"
                />
              </div>
            </div>

            <div class="mt-4">
              <h2 class="text-sm font-semibold tracking-tight">
                {{ item.title }}
              </h2>
              <p
                class="mt-1 line-clamp-2 text-xs leading-relaxed"
                :class="item.accent ? 'text-[#E6F4EC]' : 'text-slate-500 dark:text-slate-400'"
              >
                {{ item.subtitle }}
              </p>
            </div>
          </RouterLink>
        </div>
      </div>
    </main>

    <!-- Footer Atribusi INLISLite (Ketentuan Open Source Perpusnas) -->
    <footer class="relative z-10 border-t border-slate-200/70 bg-white/95 py-3 text-center text-[11px] text-slate-600 dark:border-slate-800/70 dark:bg-slate-900/95 dark:text-slate-400">
      <span>INLISLite Integrated Library System</span>
      <span class="mx-1.5">•</span>
      <span>© Perpustakaan Nasional Republik Indonesia</span>
    </footer>
  </div>
</template>
