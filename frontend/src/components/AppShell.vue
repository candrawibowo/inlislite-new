<script setup lang="ts">
import { computed, ref, watch, onMounted } from 'vue'
import { useRoute, useRouter, RouterLink, RouterView } from 'vue-router'
import {
  Activity,
  LayoutDashboard,
  Users,
  ArrowLeftRight,
  PackagePlus,
  Library,
  ClipboardCheck,
  Globe,
  FileText,
  BookOpen,
  BarChart3,
  Settings,
  ChevronDown,
  ChevronRight,
  KeyRound,
  LogOut,
  Moon,
  Sun,
  Menu,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/features/auth/authStore'
import LoanDueNotificationBell from '@/components/LoanDueNotificationBell.vue'
import IopriLogo from '@/components/IopriLogo.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const isDark = ref(false)
const mobileNavOpen = ref(false)
const profileMenuOpen = ref(false)
const currentYear = new Date().getFullYear()

const userInitials = computed(() => {
  const name = auth.user?.name?.trim() || 'P'
  const parts = name.split(/\s+/)
  return parts.length >= 2
    ? `${parts[0][0]}${parts[1][0]}`.toUpperCase()
    : name.slice(0, 2).toUpperCase()
})

interface NavChild {
  label: string
  labelEn: string
  path: string
  tab: string
  report?: string
  children?: NavChild[]
}

interface NavItem {
  name: string
  label: string
  labelEn: string
  to: string
  icon: unknown
  defaultTab?: string
  children?: NavChild[]
}

const navItems: NavItem[] = [
  { name: 'dashboard', label: 'Beranda', labelEn: 'Home', to: '/backoffice', icon: LayoutDashboard },
  {
    name: 'acquisitions',
    label: 'Akuisisi',
    labelEn: 'Acquisitions',
    to: '/backoffice/acquisitions',
    icon: PackagePlus,
    defaultTab: 'inventory',
    children: [
      { label: 'Daftar Nama Sumber Perolehan', labelEn: 'Acquisition Sources', path: '/backoffice/acquisitions', tab: 'sources' },
      { label: 'Entri Koleksi', labelEn: 'Collection Entry', path: '/backoffice/acquisitions', tab: 'entry' },
      { label: 'Daftar Koleksi', labelEn: 'Collection List', path: '/backoffice/acquisitions', tab: 'inventory' },
      { label: 'Jilid Koleksi', labelEn: 'Collection Binding', path: '/backoffice/acquisitions', tab: 'binding' },
      { label: 'Kardeks Terbitan Berkala', labelEn: 'Serial Cardex', path: '/backoffice/acquisitions', tab: 'cardex' },
      { label: 'Daftar Usulan Koleksi', labelEn: 'Proposal List', path: '/backoffice/acquisitions', tab: 'proposals' },
      { label: 'Import Data dari Excel', labelEn: 'Import from Excel', path: '/backoffice/acquisitions', tab: 'import' },
      { label: 'Keranjang Koleksi', labelEn: 'Collection Basket', path: '/backoffice/acquisitions', tab: 'basket' },
      { label: 'Karantina Koleksi', labelEn: 'Collection Quarantine', path: '/backoffice/acquisitions', tab: 'quarantine' },
      { label: 'Pengiriman Koleksi', labelEn: 'Collection Shipments', path: '/backoffice/acquisitions', tab: 'shipments' },
    ],
  },
  {
    name: 'catalogs',
    label: 'Katalog',
    labelEn: 'Catalog',
    to: '/backoffice/catalogs',
    icon: Library,
    children: [
      { label: 'Entri Katalog', labelEn: 'Catalog Entry', path: '/backoffice/catalogs', tab: 'entry' },
      { label: 'Salin Katalog', labelEn: 'Copy Catalog', path: '/backoffice/catalogs', tab: 'copy' },
      { label: 'Daftar Katalog', labelEn: 'Catalog List', path: '/backoffice/catalogs', tab: 'catalogs' },
      { label: 'Export Data Tag Katalog', labelEn: 'Export Catalog Tags', path: '/backoffice/catalogs', tab: 'export-tag' },
      { label: 'Daftar Konten Digital', labelEn: 'Digital Contents', path: '/backoffice/catalogs', tab: 'digital' },
      { label: 'Keranjang Katalog', labelEn: 'Catalog Basket', path: '/backoffice/catalogs', tab: 'basket' },
      { label: 'Karantina Katalog', labelEn: 'Catalog Quarantine', path: '/backoffice/catalogs', tab: 'quarantine' },
      { label: 'Daftar Koleksi Artikel', labelEn: 'Article Collections', path: '/backoffice/catalogs', tab: 'articles' },
    ],
  },
  {
    name: 'members',
    label: 'Keanggotaan',
    labelEn: 'Members',
    to: '/backoffice/members',
    icon: Users,
    children: [
      { label: 'Entri Anggota', labelEn: 'Entry Member', path: '/backoffice/members', tab: 'entry' },
      { label: 'Daftar Anggota', labelEn: 'List Member', path: '/backoffice/members', tab: 'list' },
      { label: 'Import Data dari Excel', labelEn: 'Import Excel', path: '/backoffice/members', tab: 'import' },
      { label: 'Daftar Sumbangan', labelEn: 'Donations', path: '/backoffice/members', tab: 'donations' },
      { label: 'Daftar Perpanjangan', labelEn: 'Renewals', path: '/backoffice/members', tab: 'renewals' },
      { label: 'Keranjang Anggota', labelEn: 'Member Basket', path: '/backoffice/members', tab: 'basket' },
    ],
  },
  {
    name: 'circulation',
    label: 'Sirkulasi',
    labelEn: 'Circulation',
    to: '/backoffice/circulation',
    icon: ArrowLeftRight,
    children: [
      { label: 'Entri Peminjaman', labelEn: 'Entry Loan', path: '/backoffice/circulation', tab: 'loan' },
      { label: 'Entri Peminjaman Susulan', labelEn: 'Loan Continues', path: '/backoffice/circulation', tab: 'loan-continues' },
      { label: 'Daftar Koleksi Dipesan', labelEn: 'Bookings', path: '/backoffice/circulation', tab: 'bookings' },
      { label: 'Daftar Peminjaman', labelEn: 'Loan List', path: '/backoffice/circulation', tab: 'loan-list' },
      { label: 'Daftar Perpanjangan', labelEn: 'Renewal List', path: '/backoffice/circulation', tab: 'extend-list' },
      { label: 'Daftar Pengembalian', labelEn: 'Return List', path: '/backoffice/circulation', tab: 'return-list' },
      { label: 'Data Pelanggaran', labelEn: 'Violations', path: '/backoffice/circulation', tab: 'violations' },
      { label: 'Stock Opname', labelEn: 'Stock Opname', path: '/backoffice/circulation', tab: 'opname' },
      { label: 'Verifikasi Koleksi Siap Layan', labelEn: 'Collection Verification', path: '/backoffice/circulation', tab: 'shipments' },
    ],
  },
  {
    name: 'guestbook',
    label: 'Buku Tamu',
    labelEn: 'Guestbook',
    to: '/backoffice/guestbook',
    icon: ClipboardCheck,
    children: [
      { label: 'Anggota', labelEn: 'Members', path: '/backoffice/guestbook', tab: 'anggota' },
      { label: 'Non Anggota', labelEn: 'Non Members', path: '/backoffice/guestbook', tab: 'nonanggota' },
      { label: 'Rombongan', labelEn: 'Group', path: '/backoffice/guestbook', tab: 'rombongan' },
    ],
  },
  {
    name: 'opac',
    label: 'Opac',
    labelEn: 'OPAC',
    to: '/backoffice/opac',
    icon: Globe,
    children: [
      { label: 'Koleksi Tayang OPAC', labelEn: 'Published OPAC', path: '/backoffice/opac', tab: 'published' },
      { label: 'Histori Pencarian Sederhana', labelEn: 'Simple Search History', path: '/backoffice/opac', tab: 'simple' },
      { label: 'Histori Pencarian Lanjut', labelEn: 'Advanced Search History', path: '/backoffice/opac', tab: 'advanced' },
      { label: 'Histori Pencarian Telusur', labelEn: 'Browse History', path: '/backoffice/opac', tab: 'browse' },
    ],
  },
  {
    name: 'digital',
    label: 'Layanan Koleksi Digital',
    labelEn: 'Digital Collection',
    to: '/backoffice/digital',
    icon: FileText,
    children: [
      { label: 'Daftar Koleksi Digital', labelEn: 'Digital Assets', path: '/backoffice/digital', tab: 'digital' },
      { label: 'Riwayat Pencarian LKD', labelEn: 'LKD History', path: '/backoffice/digital', tab: 'history' },
    ],
  },
  {
    name: 'read-on-location',
    label: 'Baca Ditempat',
    labelEn: 'Read On Location',
    to: '/backoffice/read-on-location',
    icon: BookOpen,
    children: [
      { label: 'Anggota', labelEn: 'Members', path: '/backoffice/read-on-location', tab: 'anggota' },
      { label: 'Non Anggota', labelEn: 'Non Members', path: '/backoffice/read-on-location', tab: 'nonanggota' },
      { label: 'Pengembalian Koleksi Baca Ditempat', labelEn: 'Return Read On Location', path: '/backoffice/read-on-location', tab: 'returned' },
    ],
  },
  {
    name: 'reports',
    label: 'Laporan',
    labelEn: 'Reports',
    to: '/backoffice/reports',
    icon: BarChart3,
    children: [
      { label: 'Katalog', labelEn: 'Catalogs', path: '/backoffice/reports', tab: 'katalog' },
      { label: 'Koleksi', labelEn: 'Collections', path: '/backoffice/reports', tab: 'koleksi' },
      { label: 'Anggota', labelEn: 'Members', path: '/backoffice/reports', tab: 'anggota' },
      { label: 'Sirkulasi', labelEn: 'Circulation', path: '/backoffice/reports', tab: 'sirkulasi' },
      { label: 'Buku Tamu', labelEn: 'Guestbook', path: '/backoffice/reports', tab: 'buku_tamu' },
      { label: 'Loker', labelEn: 'Lockers', path: '/backoffice/reports', tab: 'loker' },
      { label: 'Baca Ditempat', labelEn: 'Read On Location', path: '/backoffice/reports', tab: 'baca_ditempat' },
      { label: 'OPAC', labelEn: 'OPAC', path: '/backoffice/reports', tab: 'opac' },
      { label: 'Artikel', labelEn: 'Articles', path: '/backoffice/reports', tab: 'artikel' },
      { label: 'SMS Gateway', labelEn: 'SMS Gateway', path: '/backoffice/reports', tab: 'sms' },
      { label: 'Deposit', labelEn: 'Deposit', path: '/backoffice/reports', tab: 'deposit' },
    ],
  },
  {
    name: 'administration',
    label: 'Administrasi',
    labelEn: 'Administration',
    to: '/backoffice/administration',
    icon: Settings,
    children: [
      { label: 'Pengaturan Sistem', labelEn: 'System Settings', path: '/backoffice/administration', tab: 'settings' },
      { label: 'Master Data & Utilitas', labelEn: 'Master Data & Tools', path: '/backoffice/administration', tab: 'masters' },
      { label: 'User, Role & Audit Log', labelEn: 'Users, Roles & Audit', path: '/backoffice/administration', tab: 'rbac' },
      { label: 'Mutasi & SMS Gateway', labelEn: 'Transfers & SMS', path: '/backoffice/administration', tab: 'ops' },
    ],
  },
]

const openGroups = ref<Record<string, boolean>>({})
const openSubGroups = ref<Record<string, boolean>>({})

watch(
  [() => route.name, () => route.query.tab],
  ([name, tab]) => {
    if (name) {
      openGroups.value[String(name)] = true
      if (typeof tab === 'string' && tab !== '') {
        openSubGroups.value[`${String(name)}:${tab}`] = true
      }
    }
  },
  { immediate: true },
)

function toggleGroup(name: string) {
  openGroups.value[name] = !openGroups.value[name]
}

function toggleSubGroup(key: string) {
  openSubGroups.value[key] = !openSubGroups.value[key]
}

function isChildActive(item: NavItem, child: NavChild): boolean {
  if (route.name !== item.name) return false
  const currentTab = typeof route.query.tab === 'string' ? route.query.tab : (item.defaultTab ?? item.children?.[0]?.tab)
  if (child.report) {
    const currentReport = typeof route.query.report === 'string' ? route.query.report : child.report
    return currentTab === child.tab && currentReport === child.report
  }
  return currentTab === child.tab
}

function toggleDarkMode() {
  isDark.value = !isDark.value
  document.documentElement.classList.toggle('dark', isDark.value)
  localStorage.setItem('inislite_theme', isDark.value ? 'dark' : 'light')
}

function goToProfile(tab: 'password' | 'logs') {
  profileMenuOpen.value = false
  router.push({ name: 'profile', query: { tab } })
}

async function handleLogout() {
  profileMenuOpen.value = false
  await auth.logout()
  router.push({ name: 'login' })
}

onMounted(() => {
  const saved = localStorage.getItem('inislite_theme')
  isDark.value = saved === 'dark'
  document.documentElement.classList.toggle('dark', isDark.value)
})
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Skip link for keyboard accessibility -->
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#008037] focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
    >
      Lewati ke konten utama
    </a>

    <div class="flex min-h-screen">
      <!-- Desktop Sidebar -->
      <aside
        class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 lg:sticky lg:top-0 lg:flex lg:h-screen"
      >
        <div class="flex h-14 items-center gap-3 border-b border-slate-200 px-6 dark:border-slate-800">
          <IopriLogo size="sm" />
          <div>
            <p class="text-sm font-semibold leading-tight text-slate-900 dark:text-slate-100">Iopri Library</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Back Office</p>
          </div>
        </div>

        <nav aria-label="Navigasi Utama" class="flex-1 space-y-0.5 overflow-y-auto p-3">
          <div v-for="item in navItems" :key="item.name">
            <!-- Direct Link (no children) -->
            <RouterLink
              v-if="!item.children"
              :to="item.to"
              class="flex items-center gap-3 rounded-lg px-3 py-2 text-[13px] font-medium transition-colors"
              :class="
                route.name === item.name
                  ? 'bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300'
                  : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
              "
              :aria-current="route.name === item.name ? 'page' : undefined"
            >
              <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
              <span>{{ item.label }}</span>
            </RouterLink>

            <!-- Accordion Group -->
            <div v-else>
              <button
                type="button"
                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-[13px] font-medium transition-colors"
                :class="
                  route.name === item.name
                    ? 'bg-[#E6F4EC]/70 text-[#008037] dark:bg-emerald-500/10 dark:text-emerald-300'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                "
                :aria-expanded="Boolean(openGroups[item.name])"
                @click="toggleGroup(item.name)"
              >
                <span class="flex items-center gap-3">
                  <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                  <span class="text-left">{{ item.label }}</span>
                </span>
                <ChevronRight
                  class="h-3.5 w-3.5 shrink-0 transition-transform duration-150"
                  :class="openGroups[item.name] ? 'rotate-90' : ''"
                  aria-hidden="true"
                />
              </button>

              <div
                class="accordion-panel"
                :class="openGroups[item.name] ? 'is-open' : ''"
                :aria-hidden="!openGroups[item.name]"
              >
                <div class="accordion-inner">
                  <ul class="mt-0.5 space-y-0.5 border-l border-slate-200 pl-3 ml-5 dark:border-slate-800">
                    <li v-for="child in item.children" :key="child.tab">
                      <template v-if="child.children && child.children.length > 0">
                        <button
                          type="button"
                          class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors"
                          :class="
                            isChildActive(item, child)
                              ? 'bg-[#E6F4EC]/70 text-[#008037] dark:bg-emerald-500/10 dark:text-emerald-300'
                              : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                          "
                          @click="toggleSubGroup(`${item.name}:${child.tab}`)"
                        >
                          <span>{{ child.label }}</span>
                          <ChevronRight
                            class="h-3 w-3 shrink-0 transition-transform duration-150"
                            :class="openSubGroups[`${item.name}:${child.tab}`] ? 'rotate-90' : ''"
                            aria-hidden="true"
                          />
                        </button>
                        <ul
                          v-show="openSubGroups[`${item.name}:${child.tab}`]"
                          class="mt-0.5 ml-2.5 space-y-0.5 border-l border-slate-200 pl-2.5 dark:border-slate-800"
                        >
                          <li v-for="sub in child.children" :key="`${sub.tab}-${sub.report}`">
                            <RouterLink
                              :to="{ path: sub.path, query: { tab: sub.tab, report: sub.report } }"
                              :tabindex="openGroups[item.name] ? 0 : -1"
                              class="block rounded-md px-2 py-1 text-[11px] font-medium transition-colors"
                              :class="
                                isChildActive(item, sub)
                                  ? 'bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300'
                                  : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                              "
                            >
                              {{ sub.label }}
                            </RouterLink>
                          </li>
                        </ul>
                      </template>
                      <RouterLink
                        v-else
                        :to="{ path: child.path, query: { tab: child.tab } }"
                        :tabindex="openGroups[item.name] ? 0 : -1"
                        class="block rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors"
                        :class="
                          isChildActive(item, child)
                            ? 'bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300'
                            : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                        "
                      >
                        {{ child.label }}
                      </RouterLink>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </nav>

        <div class="space-y-2 border-t border-slate-200 p-4 dark:border-slate-800">
          <RouterLink
            to="/"
            class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          >
            <Globe class="h-3.5 w-3.5 text-[#008037]" aria-hidden="true" />
            <span>Portal Layanan Utama</span>
          </RouterLink>
          <RouterLink
            :to="{ name: 'profile' }"
            class="block rounded-lg bg-slate-50 px-3 py-2 transition-colors hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800"
          >
            <p class="truncate text-xs font-semibold text-slate-900 dark:text-slate-100">{{ auth.user?.name ?? 'Petugas' }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth.user?.role ?? 'Admin' }}</p>
          </RouterLink>
        </div>
      </aside>

      <!-- Mobile Drawer -->
      <div
        v-if="mobileNavOpen"
        class="fixed inset-0 z-40 flex lg:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Menu Navigasi"
      >
        <div class="fixed inset-0 bg-slate-900/50" @click="mobileNavOpen = false" />
        <aside class="relative z-10 flex w-72 flex-col overflow-y-auto bg-white p-4 dark:bg-slate-900">
          <div class="mb-4 flex items-center justify-between">
            <span class="text-sm font-semibold">Iopri Library Back Office</span>
            <button
              type="button"
              aria-label="Tutup menu"
              class="rounded-lg p-1.5 hover:bg-slate-100 dark:hover:bg-slate-800"
              @click="mobileNavOpen = false"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
          <nav aria-label="Navigasi Mobile" class="space-y-0.5">
            <div v-for="item in navItems" :key="item.name">
              <RouterLink
                v-if="!item.children"
                :to="item.to"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium"
                :class="
                  route.name === item.name
                    ? 'bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-300'
                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800'
                "
                @click="mobileNavOpen = false"
              >
                <component :is="item.icon" class="h-4 w-4" aria-hidden="true" />
                <span>{{ item.label }}</span>
              </RouterLink>
              <div v-else>
                <button
                  type="button"
                  class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200"
                  @click="toggleGroup(item.name)"
                >
                  <span class="flex items-center gap-3">
                    <component :is="item.icon" class="h-4 w-4" aria-hidden="true" />
                    <span>{{ item.label }}</span>
                  </span>
                  <ChevronRight class="h-4 w-4 transition-transform" :class="openGroups[item.name] ? 'rotate-90' : ''" />
                </button>
                <div
                  class="accordion-panel"
                  :class="openGroups[item.name] ? 'is-open' : ''"
                  :aria-hidden="!openGroups[item.name]"
                >
                  <div class="accordion-inner">
                    <ul class="ml-7 space-y-0.5 border-l border-slate-200 pl-3 dark:border-slate-800">
                      <li v-for="child in item.children" :key="child.tab">
                        <template v-if="child.children && child.children.length > 0">
                          <button
                            type="button"
                            class="flex w-full items-center justify-between rounded-md px-2 py-1.5 text-xs"
                            :class="isChildActive(item, child) ? 'font-semibold text-[#008037]' : 'text-slate-500'"
                            @click="toggleSubGroup(`${item.name}:${child.tab}`)"
                          >
                            <span>{{ child.label }}</span>
                            <ChevronRight class="h-3 w-3 transition-transform" :class="openSubGroups[`${item.name}:${child.tab}`] ? 'rotate-90' : ''" />
                          </button>
                          <ul v-show="openSubGroups[`${item.name}:${child.tab}`]" class="ml-3 space-y-0.5 border-l border-slate-200 pl-2.5 dark:border-slate-800">
                            <li v-for="sub in child.children" :key="`${sub.tab}-${sub.report}`">
                              <RouterLink
                                :to="{ path: sub.path, query: { tab: sub.tab, report: sub.report } }"
                                class="block rounded-md px-2 py-1 text-[11px]"
                                :class="isChildActive(item, sub) ? 'font-semibold text-[#008037]' : 'text-slate-500'"
                                @click="mobileNavOpen = false"
                              >
                                {{ sub.label }}
                              </RouterLink>
                            </li>
                          </ul>
                        </template>
                        <RouterLink
                          v-else
                          :to="{ path: child.path, query: { tab: child.tab } }"
                          :tabindex="openGroups[item.name] ? 0 : -1"
                          class="block rounded-md px-2 py-1.5 text-xs"
                          :class="isChildActive(item, child) ? 'font-semibold text-[#008037]' : 'text-slate-500'"
                          @click="mobileNavOpen = false"
                        >
                          {{ child.label }}
                        </RouterLink>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </nav>
        </aside>
      </div>

      <!-- Main Column -->
      <div class="flex min-w-0 flex-1 flex-col">
        <header
          class="flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 dark:border-slate-800 dark:bg-slate-900 sm:px-6"
        >
          <div class="flex items-center gap-3">
            <button
              type="button"
              aria-label="Buka menu navigasi"
              class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
              @click="mobileNavOpen = true"
            >
              <Menu class="h-5 w-5" />
            </button>
          </div>

          <div class="flex items-center gap-2.5">
            <!-- Branch Indicator Badge (PPKS Medan / Puslit Marihat) -->
            <span
              class="hidden items-center gap-1.5 rounded-full border border-[#B3DFC5] bg-[#E6F4EC] px-2.5 py-1 text-[11px] font-semibold text-[#005223] dark:border-emerald-800/60 dark:bg-emerald-500/15 dark:text-emerald-300 sm:inline-flex"
              :title="
                auth.user?.branch_code === 'marihat'
                  ? 'Akses penuh Marihat • Baca saja data Medan'
                  : 'Akses penuh PPKS Medan & Puslit Marihat'
              "
            >
              <span class="h-1.5 w-1.5 rounded-full bg-[#008037] dark:bg-emerald-400" aria-hidden="true" />
              {{ auth.user?.branch_label || (auth.user?.branch_code === 'marihat' ? 'Puslit Marihat' : 'PPKS Medan') }}
            </span>

            <!-- Admin Due / Overdue Loan Notification Bell -->
            <LoanDueNotificationBell />

            <!-- Theme Toggle -->
            <button
              type="button"
              :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
              :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
              class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
              @click="toggleDarkMode"
            >
              <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
              <Moon v-else class="h-4 w-4" aria-hidden="true" />
            </button>

            <!-- User Profile Menu -->
            <div class="relative">
              <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-left transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:bg-slate-800"
                @click="profileMenuOpen = !profileMenuOpen"
              >
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#008037] text-[11px] font-bold text-white">
                  {{ userInitials }}
                </span>
                <span class="hidden sm:block">
                  <span class="block max-w-32 truncate text-xs font-semibold leading-tight text-slate-800 dark:text-slate-100">
                    {{ auth.user?.name ?? 'Petugas' }}
                  </span>
                  <span class="block text-[10px] leading-tight text-slate-500 dark:text-slate-400">
                    {{ auth.user?.role ?? 'Admin' }}
                  </span>
                </span>
                <ChevronDown class="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
              </button>

              <div
                v-if="profileMenuOpen"
                class="fixed inset-0 z-30"
                @click="profileMenuOpen = false"
              />

              <div
                v-if="profileMenuOpen"
                class="absolute right-0 z-40 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-900"
              >
                <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
                  <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">{{ auth.user?.name ?? 'Petugas' }}</p>
                  <p class="truncate text-[11px] text-slate-500">{{ auth.user?.email ?? '-' }}</p>
                </div>
                <button
                  type="button"
                  class="mt-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                  @click="goToProfile('password')"
                >
                  <KeyRound class="h-3.5 w-3.5 text-slate-500" />
                  Profil &amp; Ganti Password
                </button>
                <button
                  type="button"
                  class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                  @click="goToProfile('logs')"
                >
                  <Activity class="h-3.5 w-3.5 text-slate-500" />
                  Log Aktivitas Saya
                </button>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800" />
                <button
                  type="button"
                  class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                  @click="handleLogout"
                >
                  <LogOut class="h-3.5 w-3.5" />
                  Keluar
                </button>
              </div>
            </div>
          </div>
        </header>

        <main id="main-content" class="flex-1 p-4 sm:p-5 lg:px-6 lg:py-5">
          <RouterView v-slot="{ Component }">
            <Transition name="page-fade" mode="out-in">
              <component :is="Component" />
            </Transition>
          </RouterView>
        </main>

        <footer
          class="border-t border-slate-200 bg-white px-4 py-3 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400 sm:px-6"
        >
          Hak Cipta &copy; 2017 - {{ currentYear }}
          <a
            href="http://inlislite.perpusnas.go.id"
            target="_blank"
            rel="noopener noreferrer"
            class="font-medium text-[#008037] hover:underline dark:text-emerald-400"
          >
            Perpustakaan Nasional Republik Indonesia
          </a>
        </footer>
      </div>
    </div>
  </div>
</template>

<style scoped>
.accordion-panel {
  display: grid;
  grid-template-rows: 0fr;
  opacity: 0;
  transition: grid-template-rows 0.18s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease;
}

.accordion-panel.is-open {
  grid-template-rows: 1fr;
  opacity: 1;
}

.accordion-inner {
  overflow: hidden;
  min-height: 0;
}

.page-fade-enter-active,
.page-fade-leave-active {
  transition: opacity 0.14s ease, transform 0.14s ease;
}

.page-fade-enter-from,
.page-fade-leave-to {
  opacity: 0;
  transform: translateY(4px);
}

@media (prefers-reduced-motion: reduce) {
  .accordion-panel,
  .page-fade-enter-active,
  .page-fade-leave-active {
    transition: none;
  }
  .page-fade-enter-from,
  .page-fade-leave-to {
    transform: none;
  }
}
</style>
