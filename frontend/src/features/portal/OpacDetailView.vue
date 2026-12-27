<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import {
  ArrowLeft,
  Bookmark,
  BookOpen,
  Check,
  Copy,
  Download,
  ExternalLink,
  FileCode2,
  FileText,
  Layers,
  MapPin,
  Moon,
  Quote,
  Sun,
  TrendingUp,
  X,
} from 'lucide-vue-next'
import { publicOpacService } from '@/services/publicOpacService'
import { useOpacTampung } from '@/composables/useOpacTampung'
import { useToast } from '@/composables/useToast'
import { isAccessibleFileUrl } from '@/utils/fileUrl'
import { getOpacBookCover } from '@/utils/opacCover'
import StatusBadge from '@/components/StatusBadge.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()

function goBack(): void {
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/opac')
  }
}
const { isInTampung, toggleTampung } = useOpacTampung()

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

const catalogId = computed(() => Number(route.params.id))

const detailQuery = useQuery({
  queryKey: computed(() => ['public-opac-detail', catalogId.value]),
  queryFn: () => publicOpacService.get(catalogId.value),
  enabled: computed(() => Number.isFinite(catalogId.value) && catalogId.value > 0),
})

const detail = computed(() => detailQuery.data.value?.data ?? null)

type DetailTab = 'eksemplar' | 'digital' | 'marc' | 'unduh'
const activeTab = ref<DetailTab>('eksemplar')

const showCiteModal = ref(false)
const copiedStyle = ref<string | null>(null)

const fullTitle = computed(() => {
  if (!detail.value) return ''
  const parts = [detail.value.title]
  if (detail.value.sub_title) parts.push(`: ${detail.value.sub_title}`)
  if (detail.value.responsibility_statement) parts.push(` / ${detail.value.responsibility_statement}`)
  return parts.join('')
})

const publicationLine = computed(() => {
  if (!detail.value) return '-'
  const placePub = [detail.value.publish_location, detail.value.publisher].filter(Boolean).join(' : ')
  const withYear = [placePub, detail.value.publish_year].filter(Boolean).join(', ')
  return withYear || '-'
})

const citations = computed(() => {
  if (!detail.value) return []
  const author = detail.value.author || 'Anonim'
  const year = detail.value.publish_year || 't.t.'
  const title = detail.value.title
  const pub = detail.value.publisher || '-'
  const loc = detail.value.publish_location || '-'
  return [
    { key: 'APA', text: `${author}. (${year}). ${title}. ${loc}: ${pub}.` },
    { key: 'MLA', text: `${author}. ${title}. ${pub}, ${year}.` },
    { key: 'Chicago', text: `${author}. ${title}. ${loc}: ${pub}, ${year}.` },
  ]
})

async function copyCitation(key: string, text: string): Promise<void> {
  try {
    await navigator.clipboard.writeText(text)
    copiedStyle.value = key
    toast.success('Kutipan disalin', `Format ${key} disalin ke clipboard.`)
    window.setTimeout(() => {
      if (copiedStyle.value === key) copiedStyle.value = null
    }, 2000)
  } catch {
    toast.error('Gagal menyalin', 'Browser tidak mengizinkan akses clipboard.')
  }
}

function downloadBlob(filename: string, content: string, mime: string): void {
  const blob = new Blob([content], { type: mime })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}

function exportRecord(format: 'marc' | 'json' | 'txt'): void {
  if (!detail.value) return
  const d = detail.value
  if (format === 'json') {
    downloadBlob(`${d.bibid}-record.json`, JSON.stringify(d, null, 2), 'application/json')
    toast.success('Record diunduh', `${d.bibid}-record.json berhasil diunduh.`)
    return
  }
  if (format === 'marc') {
    const lines = d.marc_tags.map((t) => `=${t.tag}  ${t.ind1 || '\\'}${t.ind2 || '\\'}${t.value}`)
    downloadBlob(`${d.bibid}-marc.txt`, lines.join('\n'), 'text/plain;charset=utf-8')
    toast.success('MARC Record diunduh', `${d.bibid}-marc.txt berhasil diunduh.`)
    return
  }
  const summary = [
    `BIBID: ${d.bibid}`,
    `Jenis Bahan: ${d.jenis_bahan}`,
    `Judul: ${fullTitle.value}`,
    `Pengarang: ${d.author ?? '-'}`,
    `Edisi: ${d.edition ?? '-'}`,
    `Penerbitan: ${publicationLine.value}`,
    `ISBN: ${d.isbn ?? '-'}`,
    `Bahasa: ${d.language}`,
    `Bentuk Karya: ${d.literary_form}`,
    `Target Pembaca: ${d.target_audience}`,
    `No. Panggil: ${d.call_number ?? '-'}`,
  ].join('\n')
  downloadBlob(`${d.bibid}-katalog.txt`, summary, 'text/plain;charset=utf-8')
  toast.success('Katalog diunduh', `${d.bibid}-katalog.txt berhasil diunduh.`)
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Fixed / Sticky Header dengan Judul Koleksi + Tombol Kembali -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex min-h-14 max-w-6xl items-center justify-between gap-3 px-4 py-2 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
          <button
            type="button"
            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="goBack"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            <span>Kembali</span>
          </button>

          <div class="hidden h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#008037] text-white sm:flex">
            <BookOpen class="h-3.5 w-3.5" aria-hidden="true" />
          </div>

          <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-slate-900 dark:text-white">
              {{ detail?.title ?? 'Detail Katalog OPAC' }}
            </h1>
            <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
              {{ detail ? `${detail.jenis_bahan} • ${detail.bibid}` : 'Iopri Library OPAC' }}
            </p>
          </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
            :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
            @click="toggleTheme"
          >
            <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
            <Moon v-else class="h-4 w-4" aria-hidden="true" />
          </button>

          <RouterLink
            to="/opac"
            class="hidden items-center gap-1.5 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#006B2E] sm:inline-flex"
          >
            Daftar OPAC
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
      <div v-if="detailQuery.isLoading.value" class="space-y-4">
        <div class="h-48 animate-pulse rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900" />
        <div class="h-40 animate-pulse rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900" />
      </div>

      <div
        v-else-if="detailQuery.isError.value || !detail"
        class="rounded-2xl border border-rose-200 bg-rose-50 p-8 text-center text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
      >
        Katalog tidak ditemukan atau tidak tersedia di OPAC.
      </div>

      <template v-else>
        <!-- Card Utama Detail Bibliografis -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 sm:p-6">
          <!-- Baris Tombol Aksi: Cite This, Tampung, Export Record -->
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="showCiteModal = true"
              >
                <Quote class="h-3.5 w-3.5 text-[#008037]" />
                Cite This
              </button>

              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition"
                :class="
                  isInTampung(detail.id)
                    ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                    : 'bg-[#008037] text-white hover:bg-[#006B2E]'
                "
                @click="
                  toggleTampung({
                    id: detail.id,
                    bibid: detail.bibid,
                    title: detail.title,
                    author: detail.author,
                    call_number: detail.call_number,
                  })
                "
              >
                <Bookmark class="h-3.5 w-3.5" />
                {{ isInTampung(detail.id) ? 'Tersimpan di Tampung' : 'Tampung' }}
              </button>

              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="exportRecord('marc')"
              >
                <Download class="h-3.5 w-3.5 text-[#008037]" />
                Export Record
              </button>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold tabular-nums text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
              <TrendingUp class="h-3.5 w-3.5 text-[#008037]" />
              Dipinjam {{ detail.loans_count }}×
            </span>
          </div>

          <!-- Isi Informasi Sesuai INLISLite 3 -->
          <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Cover / Thumbnail Konsisten dengan Halaman Awal OPAC -->
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900 lg:col-span-3">
              <div class="relative aspect-[3/4] w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                <img
                  :src="getOpacBookCover(detail.id, detail.cover_url)"
                  :alt="detail.title"
                  class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent" />
                <span class="absolute left-3 top-3 rounded-full bg-[#008037] px-2.5 py-0.5 text-[10px] font-semibold uppercase text-white">
                  {{ detail.jenis_bahan }}
                </span>
                <div class="absolute bottom-3 left-3 right-3 text-white">
                  <p class="font-mono text-xs font-bold">
                    {{ detail.call_number || detail.dewey_no || 'Umum' }}
                  </p>
                  <p class="font-mono text-[10px] text-slate-200">{{ detail.bibid }}</p>
                </div>
              </div>
            </div>

            <!-- Tabel Metadata -->
            <dl class="divide-y divide-slate-100 text-xs dark:divide-slate-800 lg:col-span-9">
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Jenis Bahan</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.jenis_bahan }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Judul</dt>
                <dd class="text-sm font-semibold text-slate-900 dark:text-white sm:col-span-9">{{ fullTitle }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Pengarang</dt>
                <dd class="sm:col-span-9">
                  <RouterLink
                    v-if="detail.author"
                    :to="{ path: '/opac', query: { search: detail.author, field: 'author' } }"
                    class="font-semibold text-[#008037] hover:underline dark:text-emerald-400"
                  >
                    {{ detail.author }}
                  </RouterLink>
                  <span v-else>-</span>
                </dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Edisi</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.edition ?? '-' }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Penerbitan</dt>
                <dd class="font-medium sm:col-span-9">{{ publicationLine }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">ISBN</dt>
                <dd class="font-mono font-medium sm:col-span-9">{{ detail.isbn || detail.issn || '-' }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Bahasa</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.language }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Bentuk Karya</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.literary_form }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Target Pembaca</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.target_audience }}</dd>
              </div>
              <div v-if="detail.subject" class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Subjek</dt>
                <dd class="font-medium sm:col-span-9">{{ detail.subject }}</dd>
              </div>
              <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-12">
                <dt class="font-semibold text-slate-500 sm:col-span-3">Lokasi Buku</dt>
                <dd class="flex flex-wrap items-center gap-1.5 sm:col-span-9">
                  <span
                    v-for="loc in detail.available_branches?.length ? detail.available_branches : [detail.branch_label ?? 'PPKS Medan']"
                    :key="loc"
                    class="inline-flex items-center gap-1 rounded-full border border-[#B3DFC5] bg-[#E6F4EC] px-2.5 py-0.5 text-[11px] font-semibold text-[#005223] dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                  >
                    <MapPin class="h-3 w-3" aria-hidden="true" />
                    {{ loc }}
                  </span>
                </dd>
              </div>
            </dl>
          </div>
        </section>

        <!-- Menu Tambahan (Tab: Eksemplar, Konten Digital, MARC, Unduh Katalog) -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
          <div class="flex flex-wrap border-b border-slate-200 bg-slate-50 px-4 dark:border-slate-800 dark:bg-slate-800/60">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 border-b-2 px-4 py-3 text-xs font-semibold transition"
              :class="activeTab === 'eksemplar' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500 hover:text-slate-800'"
              @click="activeTab = 'eksemplar'"
            >
              <MapPin class="h-3.5 w-3.5" />
              Eksemplar ({{ detail.collections.length }})
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 border-b-2 px-4 py-3 text-xs font-semibold transition"
              :class="activeTab === 'digital' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500 hover:text-slate-800'"
              @click="activeTab = 'digital'"
            >
              <FileText class="h-3.5 w-3.5" />
              Konten Digital ({{ detail.digital_files.length + (detail.online_location ? 1 : 0) }})
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 border-b-2 px-4 py-3 text-xs font-semibold transition"
              :class="activeTab === 'marc' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500 hover:text-slate-800'"
              @click="activeTab = 'marc'"
            >
              <FileCode2 class="h-3.5 w-3.5" />
              MARC
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 border-b-2 px-4 py-3 text-xs font-semibold transition"
              :class="activeTab === 'unduh' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500 hover:text-slate-800'"
              @click="activeTab = 'unduh'"
            >
              <Download class="h-3.5 w-3.5" />
              Unduh Katalog
            </button>
          </div>

          <div class="p-5">
            <!-- TAB 1: EKSEMPLAR -->
            <div v-if="activeTab === 'eksemplar'" tabindex="0" role="region" aria-label="Tabel Eksemplar" class="table-region">
              <table class="text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
                  <tr>
                    <th scope="col" class="px-3 py-2.5">No Barcode</th>
                    <th scope="col" class="px-3 py-2.5">No. Panggil</th>
                    <th scope="col" class="px-3 py-2.5">Bentuk Fisik</th>
                    <th scope="col" class="px-3 py-2.5">Lokasi Perpustakaan</th>
                    <th scope="col" class="px-3 py-2.5">Lokasi Ruang</th>
                    <th scope="col" class="px-3 py-2.5">Akses</th>
                    <th scope="col" class="px-3 py-2.5">Ketersediaan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                  <tr v-for="col in detail.collections" :key="col.id">
                    <td class="px-3 py-2.5 font-mono font-semibold">{{ col.barcode }}</td>
                    <td class="px-3 py-2.5 font-mono">{{ col.call_number ?? detail.call_number ?? '-' }}</td>
                    <td class="px-3 py-2.5">{{ col.media_name ?? '-' }}</td>
                    <td class="px-3 py-2.5">
                      <span class="inline-flex items-center gap-1 font-semibold text-[#005223] dark:text-emerald-300">
                        <MapPin class="h-3 w-3 shrink-0" aria-hidden="true" />
                        {{ col.branch_label || col.location_library_name || 'PPKS Medan' }}
                      </span>
                      <p v-if="col.location_library_name && col.location_library_name !== col.branch_label" class="text-[11px] text-slate-500">
                        {{ col.location_library_name }}
                      </p>
                    </td>
                    <td class="px-3 py-2.5">{{ col.location_name ?? '-' }}</td>
                    <td class="px-3 py-2.5">{{ col.rule_name ?? '-' }}</td>
                    <td class="px-3 py-2.5">
                      <StatusBadge :variant="col.status_id === 1 ? 'success' : 'warning'" :label="col.status_label" />
                    </td>
                  </tr>
                  <tr v-if="detail.collections.length === 0">
                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada eksemplar fisik terdaftar.</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- TAB 2: KONTEN DIGITAL -->
            <div v-else-if="activeTab === 'digital'" class="space-y-3">
              <div
                v-if="detail.online_location"
                class="flex items-center justify-between rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/50 px-4 py-3 text-xs dark:border-blue-900/50 dark:bg-blue-950/30"
              >
                <span>Lokasi Koleksi Daring: <strong class="font-mono">{{ detail.online_location }}</strong></span>
                <a :href="detail.online_location" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-[#008037] hover:underline">
                  Buka Tautan <ExternalLink class="h-3.5 w-3.5" />
                </a>
              </div>

              <div v-if="detail.digital_files.length > 0" class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                <div v-for="file in detail.digital_files" :key="file.id" class="flex items-center justify-between px-4 py-3 text-xs">
                  <div>
                    <p class="font-semibold">{{ file.file_name }}</p>
                    <p class="text-[11px] text-slate-500">{{ file.file_type }} • {{ Math.round(file.file_size / 1024) }} KB</p>
                  </div>
                  <a
                    v-if="isAccessibleFileUrl(file.file_url)"
                    :href="file.file_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 font-semibold text-white hover:bg-[#006B2E]"
                  >
                    <ExternalLink class="h-3.5 w-3.5" />
                    Buka File
                  </a>
                  <span
                    v-else
                    class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400"
                  >
                    Belum tersedia
                  </span>
                </div>
              </div>

              <p v-if="!detail.online_location && detail.digital_files.length === 0" class="py-6 text-center text-xs text-slate-400">
                Belum ada konten digital publik untuk katalog ini.
              </p>
            </div>

            <!-- TAB 3: MARC -->
            <div v-else-if="activeTab === 'marc'" tabindex="0" role="region" aria-label="Tabel MARC" class="table-region">
              <table class="text-left font-mono text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
                  <tr>
                    <th scope="col" class="px-3 py-2">Tag</th>
                    <th scope="col" class="px-3 py-2">Ind 1</th>
                    <th scope="col" class="px-3 py-2">Ind 2</th>
                    <th scope="col" class="px-3 py-2">Isi Ruas</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                  <tr v-for="(tag, idx) in detail.marc_tags" :key="idx">
                    <td class="px-3 py-2 font-bold text-[#008037]">{{ tag.tag }}</td>
                    <td class="px-3 py-2">{{ tag.ind1 || '#' }}</td>
                    <td class="px-3 py-2">{{ tag.ind2 || '#' }}</td>
                    <td class="px-3 py-2">{{ tag.value }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- TAB 4: UNDUH KATALOG -->
            <div v-else class="flex flex-wrap items-center gap-3">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E]"
                @click="exportRecord('txt')"
              >
                <Download class="h-3.5 w-3.5" />
                Unduh Ringkasan Katalog (.txt)
              </button>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="exportRecord('marc')"
              >
                <FileCode2 class="h-3.5 w-3.5" />
                Unduh Record MARC21 (.txt)
              </button>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                @click="exportRecord('json')"
              >
                <Download class="h-3.5 w-3.5" />
                Unduh Data JSON (.json)
              </button>
            </div>
          </div>
        </section>

        <!-- Karya Terkait -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
          <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
            <Layers class="h-4 w-4 text-[#008037]" />
            Karya Terkait
          </h2>

          <div v-if="detail.related_works.length === 0" class="py-4 text-xs text-slate-400">
            Belum ada karya terkait untuk subjek atau pengarang ini.
          </div>

          <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <RouterLink
              v-for="rel in detail.related_works"
              :key="rel.id"
              :to="`/opac/${rel.id}`"
              class="rounded-xl border border-slate-200 p-3.5 transition hover:border-[#008037] hover:bg-[#E6F4EC]/30 dark:border-slate-800 dark:hover:border-[#008037]/60 dark:hover:bg-slate-800/50"
            >
              <p class="line-clamp-2 text-xs font-semibold text-slate-900 dark:text-white">{{ rel.title }}</p>
              <p class="mt-1 truncate text-[11px] text-slate-500">{{ rel.author ?? '-' }} • {{ rel.publish_year ?? '-' }}</p>
              <p class="mt-1 font-mono text-[11px] text-[#008037]">{{ rel.call_number || rel.dewey_no || rel.bibid }}</p>
            </RouterLink>
          </div>
        </section>
      </template>
    </main>

    <!-- Modal Cite This -->
    <div
      v-if="showCiteModal && detail"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
      @click.self="showCiteModal = false"
    >
      <div class="w-full max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
          <h3 class="text-sm font-bold">Cite This (Kutipan Bibliografi)</h3>
          <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" @click="showCiteModal = false">
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="space-y-3">
          <div v-for="c in citations" :key="c.key" class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
            <div class="mb-1 flex items-center justify-between">
              <span class="text-[11px] font-bold uppercase text-[#008037]">{{ c.key }}</span>
              <button
                type="button"
                class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-200 dark:text-slate-300"
                @click="copyCitation(c.key, c.text)"
              >
                <Check v-if="copiedStyle === c.key" class="h-3 w-3 text-emerald-600" />
                <Copy v-else class="h-3 w-3" />
                {{ copiedStyle === c.key ? 'Tersalin' : 'Salin' }}
              </button>
            </div>
            <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-300">{{ c.text }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
