<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import { isAccessibleFileUrl } from '@/utils/fileUrl'
import {
  ArrowLeft,
  Download,
  ExternalLink,
  Quote,
  RefreshCw,
} from 'lucide-vue-next'
import {
  fetchPublicArticleDetail,
  type PublicArticleDetail,
} from '@/services/publicArticleService'
import { ApiClientError } from '@/services/apiClient'
import defaultThumb from '@/assets/book-cover-thumb-2.webp'

const route = useRoute()
const loading = ref(true)
const errorMsg = ref('')
const article = ref<PublicArticleDetail | null>(null)
const activeTab = ref<'digital' | 'marc'>('digital')
const showCiteModal = ref(false)

const apaCitation = computed(() => {
  if (!article.value) return ''
  const author = article.value.author || 'Anonim'
  const year = article.value.publish_year ? `(${article.value.publish_year})` : '(t.t.)'
  const title = article.value.title
  const pub = article.value.catalog?.publisher || 'Perpustakaan Pusat Penelitian Kelapa Sawit'
  return `${author}. ${year}. ${title}. ${pub}.`
})

async function loadDetail() {
  loading.value = true
  errorMsg.value = ''
  const id = Number(route.params.id)
  if (!id || Number.isNaN(id)) {
    errorMsg.value = 'ID artikel tidak valid.'
    loading.value = false
    return
  }

  try {
    const res = await fetchPublicArticleDetail(id)
    article.value = res.data
  } catch (err) {
    errorMsg.value =
      err instanceof ApiClientError ? err.message : 'Data artikel tidak ditemukan.'
  } finally {
    loading.value = false
  }
}

onMounted(loadDetail)
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div>
            <p class="text-sm font-semibold leading-tight">Detail Artikel</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <RouterLink
            to="/artikel"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Daftar Artikel
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
      <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#008037]" aria-hidden="true" />
        <p class="mt-3">Memuat detail artikel...</p>
      </div>

      <div
        v-else-if="errorMsg"
        role="alert"
        class="rounded-2xl border border-rose-200 bg-rose-50 p-8 text-center dark:border-rose-500/30 dark:bg-rose-500/10"
      >
        <p class="text-sm font-semibold text-rose-700 dark:text-rose-300">{{ errorMsg }}</p>
        <RouterLink
          to="/artikel"
          class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#008037] px-4 py-2 text-xs font-semibold text-white"
        >
          <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
          Kembali ke Indeks Artikel
        </RouterLink>
      </div>

      <div v-else-if="article" class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-800">
            <h1 class="text-lg font-bold leading-snug">{{ article.title }}</h1>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="showCiteModal = true"
            >
              <Quote class="h-3.5 w-3.5 text-[#008037]" aria-hidden="true" />
              Cite This
            </button>
          </div>

          <div class="mt-5 grid gap-6 sm:grid-cols-[140px_1fr]">
            <img
              :src="article.catalog?.cover_url || defaultThumb"
              :alt="article.title"
              class="h-48 w-36 rounded-xl border border-slate-200 object-cover dark:border-slate-700"
            />
            <dl class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Katalog Induk</dt>
                <dd class="col-span-2">
                  <RouterLink
                    v-if="article.catalog"
                    :to="`/opac/${article.catalog.id}`"
                    class="inline-flex items-center gap-1 font-semibold text-[#008037] hover:underline"
                  >
                    {{ article.catalog.title }}
                    <ExternalLink class="h-3 w-3" aria-hidden="true" />
                  </RouterLink>
                  <span v-else>-</span>
                </dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Pengarang</dt>
                <dd class="col-span-2">{{ article.author || '-' }}</dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Subjek</dt>
                <dd class="col-span-2">{{ article.subject || '-' }}</dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Halaman</dt>
                <dd class="col-span-2">{{ article.pages || '-' }}</dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Tahun Terbit</dt>
                <dd class="col-span-2">{{ article.publish_year || '-' }}</dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Penerbitan</dt>
                <dd class="col-span-2">
                  {{ article.catalog?.publish_location || '' }}
                  {{ article.catalog?.publisher || '-' }}
                </dd>
              </div>
              <div class="grid grid-cols-3 gap-2 py-2">
                <dt class="font-semibold text-slate-500">Abstrak</dt>
                <dd class="col-span-2 leading-relaxed">{{ article.abstract || '-' }}</dd>
              </div>
            </dl>
          </div>
        </section>

        <!-- Tabs: Konten Digital & MARC -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
          <div class="flex border-b border-slate-200 px-4 pt-3 dark:border-slate-800">
            <button
              type="button"
              class="border-b-2 px-4 py-2.5 text-xs font-semibold"
              :class="activeTab === 'digital' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500'"
              @click="activeTab = 'digital'"
            >
              Konten Digital ({{ article.digital_files.length }})
            </button>
            <button
              type="button"
              class="border-b-2 px-4 py-2.5 text-xs font-semibold"
              :class="activeTab === 'marc' ? 'border-[#008037] text-[#008037]' : 'border-transparent text-slate-500'"
              @click="activeTab = 'marc'"
            >
              MARC Katalog Induk
            </button>
          </div>

          <div v-if="activeTab === 'digital'" class="overflow-x-auto p-5">
            <table class="w-full text-left text-xs">
              <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                <tr>
                  <th class="px-3 py-2 font-semibold">No</th>
                  <th class="px-3 py-2 font-semibold">Nama File</th>
                  <th class="px-3 py-2 font-semibold">Format</th>
                  <th class="px-3 py-2 font-semibold">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-if="article.digital_files.length === 0">
                  <td colspan="4" class="px-3 py-6 text-center text-slate-500">Tidak ada konten digital.</td>
                </tr>
                <tr v-for="(f, idx) in article.digital_files" :key="f.id">
                  <td class="px-3 py-2">{{ idx + 1 }}</td>
                  <td class="px-3 py-2 font-medium">{{ f.file_name }}</td>
                  <td class="px-3 py-2 font-mono">{{ f.file_type || '-' }}</td>
                  <td class="px-3 py-2">
                    <a
                      v-if="isAccessibleFileUrl(f.file_url)"
                      :href="f.file_url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#006B2E]"
                    >
                      <Download class="h-3 w-3" aria-hidden="true" />
                      Baca / Unduh
                    </a>
                    <span
                      v-else
                      class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400"
                    >
                      Belum tersedia
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-else class="overflow-x-auto p-5">
            <table class="w-full text-left text-xs">
              <thead class="border-b border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-800 dark:bg-slate-800/50">
                <tr>
                  <th class="px-3 py-2 font-semibold">Tag</th>
                  <th class="px-3 py-2 font-semibold">Ind1</th>
                  <th class="px-3 py-2 font-semibold">Ind2</th>
                  <th class="px-3 py-2 font-semibold">Isi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-if="!article.catalog?.marc_tags?.length">
                  <td colspan="4" class="px-3 py-6 text-center text-slate-500">Metadata MARC tidak tersedia.</td>
                </tr>
                <tr v-for="(t, idx) in article.catalog?.marc_tags ?? []" :key="idx">
                  <td class="px-3 py-2 font-mono font-semibold">{{ t.tag }}</td>
                  <td class="px-3 py-2 font-mono">{{ t.ind1 || '#' }}</td>
                  <td class="px-3 py-2 font-mono">{{ t.ind2 || '#' }}</td>
                  <td class="px-3 py-2 font-mono">{{ t.value }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>

    <!-- Cite Modal -->
    <div
      v-if="showCiteModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
      @click.self="showCiteModal = false"
    >
      <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-slate-900">
        <h2 class="text-sm font-semibold">APA Citation</h2>
        <p class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed dark:border-slate-700 dark:bg-slate-800">
          {{ apaCitation }}
        </p>
        <div class="mt-4 flex justify-end">
          <button
            type="button"
            class="rounded-xl bg-[#008037] px-4 py-2 text-xs font-semibold text-white"
            @click="showCiteModal = false"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
