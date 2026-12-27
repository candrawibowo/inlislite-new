<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { ChevronDown, Edit3, FileText, Loader2, Plus, Search, Trash2, Upload, X } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import { catalogService } from '@/services/catalogService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { autoCompressUpload, formatCompressionSummary } from '@/utils/fileCompress'
import { useToast } from '@/composables/useToast'
import PaginationBar from '@/components/PaginationBar.vue'

interface ArticleRow {
  id: number
  catalog_id?: number | null
  catalog_title?: string | null
  catalog_bibid?: string | null
  title: string
  author?: string | null
  subject?: string | null
  pages?: string | null
  publish_year?: string | null
  abstract?: string | null
}

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const page = ref(1)
const perPage = ref(10)
const confirmDeleteId = ref<number | null>(null)

const articlesQuery = useQuery({
  queryKey: computed(() => ['catalog-articles', page.value, perPage.value, search.value]),
  queryFn: () =>
    task2Service.listArticles({
      page: page.value,
      per_page: perPage.value,
      search: search.value.trim() || undefined,
    }),
})

// --- Modal Tambah / Edit Artikel ---
const showAddMenu = ref(false)
const showModal = ref(false)
const articleEntryType = ref<'lepas' | 'serial'>('lepas')
const editingId = ref<number | null>(null)
const modalError = ref('')
const catalogSearch = ref('')
const selectedCatalog = ref<{ id: number; bibid: string | null; title: string } | null>(null)

// --- Modal Tambah Konten Digital Artikel ---
const showDigitalModal = ref(false)
const digitalError = ref('')
const selectedDigitalArticle = ref<ArticleRow | null>(null)
const digitalFile = ref<File | null>(null)
const digitalFileInputRef = ref<HTMLInputElement | null>(null)
const isUploadingDigital = ref(false)

function openDigitalArticleModal() {
  digitalError.value = ''
  selectedDigitalArticle.value = null
  digitalFile.value = null
  if (digitalFileInputRef.value) digitalFileInputRef.value.value = ''
  showDigitalModal.value = true
}

function closeDigitalArticleModal() {
  if (isUploadingDigital.value) return
  showDigitalModal.value = false
}

function onDigitalFileChange(event: Event) {
  const input = event.target as HTMLInputElement
  digitalFile.value = input.files?.[0] ?? null
}

async function handleSubmitDigitalArticle() {
  digitalError.value = ''
  if (!selectedDigitalArticle.value) {
    digitalError.value = 'Pilih artikel terlebih dahulu.'
    return
  }
  if (!selectedDigitalArticle.value.catalog_id) {
    digitalError.value = 'Artikel ini belum terhubung ke Katalog Induk. Silakan Edit artikel terlebih dahulu untuk memilih Katalog Induk.'
    return
  }
  if (!digitalFile.value) {
    digitalError.value = 'Pilih file konten digital terlebih dahulu.'
    return
  }

  isUploadingDigital.value = true
  try {
    const processed = await autoCompressUpload(digitalFile.value, 'digital')
    await adminMediaService.uploadCatalogDigitalFile(selectedDigitalArticle.value.catalog_id, processed.file)
    toast.success(
      'Konten digital artikel diunggah',
      formatCompressionSummary(processed) || `"${digitalFile.value.name}" berhasil disimpan.`,
    )
    showDigitalModal.value = false
    queryClient.invalidateQueries({ queryKey: ['catalog-digital-files'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  } catch (err) {
    digitalError.value = err instanceof ApiClientError ? err.message : 'Gagal mengunggah konten digital artikel.'
  } finally {
    isUploadingDigital.value = false
  }
}

const form = reactive({
  title: '',
  author: '',
  subject: '',
  pages: '',
  publish_year: String(new Date().getFullYear()),
  abstract: '',
})

const catalogOptionsQuery = useQuery({
  queryKey: computed(() => ['article-catalog-picker', catalogSearch.value]),
  queryFn: () => catalogService.list({ page: 1, search: catalogSearch.value.trim() || undefined }),
  enabled: computed(() => showModal.value),
})

function openCreateModal(type: 'lepas' | 'serial' = 'lepas') {
  articleEntryType.value = type
  editingId.value = null
  modalError.value = ''
  selectedCatalog.value = null
  catalogSearch.value = ''
  form.title = ''
  form.author = ''
  form.subject = ''
  form.pages = ''
  form.publish_year = String(new Date().getFullYear())
  form.abstract = ''
  showModal.value = true
}

function openEditModal(article: ArticleRow) {
  articleEntryType.value = article.catalog_id ? 'serial' : 'lepas'
  editingId.value = article.id
  modalError.value = ''
  catalogSearch.value = ''
  selectedCatalog.value = article.catalog_id
    ? { id: article.catalog_id, bibid: article.catalog_bibid ?? null, title: article.catalog_title ?? `Katalog #${article.catalog_id}` }
    : null
  form.title = article.title
  form.author = article.author ?? ''
  form.subject = article.subject ?? ''
  form.pages = article.pages ?? ''
  form.publish_year = article.publish_year ?? ''
  form.abstract = article.abstract ?? ''
  showModal.value = true
}

function closeModal() {
  if (saveMutation.isPending.value) return
  showModal.value = false
}

const saveMutation = useMutation({
  mutationFn: () => {
    const payload = {
      catalog_id: selectedCatalog.value?.id ?? null,
      title: form.title.trim(),
      author: form.author.trim() || undefined,
      subject: form.subject.trim() || undefined,
      pages: form.pages.trim() || undefined,
      publish_year: form.publish_year.trim() || undefined,
      abstract: form.abstract.trim() || undefined,
    }
    return editingId.value
      ? task2Service.updateArticle(editingId.value, payload)
      : task2Service.createArticle(payload)
  },
  onSuccess: (res) => {
    showModal.value = false
    toast.success(editingId.value ? 'Artikel diperbarui' : 'Artikel ditambahkan', res.message)
    queryClient.invalidateQueries({ queryKey: ['catalog-articles'] })
  },
  onError: (err) => {
    modalError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan data artikel.'
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => task2Service.deleteArticle(id),
  onSuccess: (res) => {
    confirmDeleteId.value = null
    toast.success('Artikel dihapus', res.message)
    queryClient.invalidateQueries({ queryKey: ['catalog-articles'] })
  },
  onError: (err) => {
    confirmDeleteId.value = null
    toast.error('Gagal menghapus artikel', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})
</script>

<template>
  <div class="space-y-4">
    <!-- Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="relative w-full max-w-md">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari judul artikel, penulis, subjek, atau katalog induk..."
          aria-label="Cari artikel"
          class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>

      <!-- Single Primary Dropdown Button -->
      <div class="relative">
        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006B2E]"
          @click.stop="showAddMenu = !showAddMenu"
        >
          <Plus class="h-3.5 w-3.5" />
          <span>Tambah Artikel</span>
          <ChevronDown class="h-3.5 w-3.5 opacity-80 transition-transform" :class="showAddMenu ? 'rotate-180' : ''" />
        </button>

        <div v-if="showAddMenu" class="fixed inset-0 z-20" @click="showAddMenu = false" />

        <div
          v-if="showAddMenu"
          role="menu"
          class="absolute right-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-900"
        >
          <button
            type="button"
            role="menuitem"
            class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left transition-colors hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="showAddMenu = false; openCreateModal('lepas')"
          >
            <FileText class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" />
            <span>
              <span class="block text-xs font-semibold text-slate-800 dark:text-slate-100">Tambah Artikel Lepas</span>
              <span class="block text-[11px] text-slate-500">Artikel mandiri non-serial</span>
            </span>
          </button>
          <button
            type="button"
            role="menuitem"
            class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left transition-colors hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="showAddMenu = false; openCreateModal('serial')"
          >
            <Plus class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" />
            <span>
              <span class="block text-xs font-semibold text-slate-800 dark:text-slate-100">Tambah Artikel Terbitan Berkala</span>
              <span class="block text-[11px] text-slate-500">Terhubung ke katalog serial</span>
            </span>
          </button>
          <button
            type="button"
            role="menuitem"
            class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2 text-left transition-colors hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="showAddMenu = false; openDigitalArticleModal()"
          >
            <Upload class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" />
            <span>
              <span class="block text-xs font-semibold text-slate-800 dark:text-slate-100">Tambah Konten Digital Artikel</span>
              <span class="block text-[11px] text-slate-500">Unggah PDF / file untuk artikel</span>
            </span>
          </button>
        </div>
      </div>
    </div>

    <!-- Table -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="articlesQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
        Memuat daftar artikel...
      </div>
      <div v-else-if="articlesQuery.isError.value" class="p-8 text-center text-xs text-rose-600 dark:text-rose-400">
        <p class="font-semibold">Gagal memuat daftar artikel.</p>
        <button
          type="button"
          class="mt-2 rounded-lg border border-rose-200 px-3 py-1.5 font-semibold hover:bg-rose-50 dark:border-rose-900"
          @click="articlesQuery.refetch()"
        >
          Coba Lagi
        </button>
      </div>
      <div v-else tabindex="0" role="region" aria-label="Tabel Daftar Artikel" class="table-region">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="w-10 px-3 py-2.5 font-medium">#</th>
              <th scope="col" class="px-3 py-2.5 font-medium">Judul</th>
              <th scope="col" class="px-3 py-2.5 font-medium">Kreator / Penulis</th>
              <th scope="col" class="px-3 py-2.5 font-medium">Subjek</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 font-medium">Halaman</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 font-medium">Tahun</th>
              <th scope="col" class="px-3 py-2.5 font-medium">Judul Katalog</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-center font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="(articlesQuery.data.value?.data.length ?? 0) === 0">
              <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                Belum ada artikel yang tercatat.
              </td>
            </tr>
            <tr
              v-for="(a, idx) in (articlesQuery.data.value?.data ?? [])"
              v-else
              :key="a.id"
              class="align-middle hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
            >
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ ((page - 1) * perPage) + idx + 1 }}
              </td>
              <td class="max-w-[280px] px-3 py-2.5">
                <button
                  type="button"
                  class="text-left font-semibold leading-snug text-slate-900 hover:text-[#008037] hover:underline dark:text-white dark:hover:text-blue-400"
                  @click="openEditModal(a)"
                >
                  {{ a.title }}
                </button>
                <p v-if="a.abstract" class="mt-0.5 line-clamp-1 text-[11px] text-slate-500">{{ a.abstract }}</p>
              </td>
              <td class="px-3 py-2.5 text-slate-700 dark:text-slate-300">{{ a.author || '-' }}</td>
              <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ a.subject || '-' }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-slate-600 dark:text-slate-300">{{ a.pages || '-' }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">{{ a.publish_year || '-' }}</td>
              <td class="max-w-[220px] px-3 py-2.5">
                <template v-if="a.catalog_title">
                  <p class="truncate font-medium text-slate-800 dark:text-slate-200">{{ a.catalog_title }}</p>
                  <p class="font-mono text-[10px] text-[#008037]">{{ a.catalog_bibid }}</p>
                </template>
                <span v-else class="text-slate-400">-</span>
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-center">
                <div v-if="confirmDeleteId === a.id" class="inline-flex items-center gap-1">
                  <button
                    type="button"
                    :disabled="deleteMutation.isPending.value"
                    class="rounded-full bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                    @click="deleteMutation.mutate(a.id)"
                  >
                    Ya
                  </button>
                  <button
                    type="button"
                    class="rounded-full border border-slate-300 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300"
                    @click="confirmDeleteId = null"
                  >
                    Batal
                  </button>
                </div>
                <div v-else class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    class="inline-flex h-7 items-center gap-1 rounded-full border border-[#B3DFC5] bg-[#E6F4EC] px-2.5 text-[11px] font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:border-blue-900/60 dark:bg-blue-950/40 dark:text-emerald-300"
                    @click="openEditModal(a)"
                  >
                    <Edit3 class="h-3 w-3" />
                    Edit
                  </button>
                  <button
                    type="button"
                    aria-label="Hapus artikel"
                    class="inline-flex h-7 items-center gap-1 rounded-full border border-slate-200 px-2.5 text-[11px] font-medium text-rose-600 hover:border-rose-200 hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400"
                    @click="confirmDeleteId = a.id"
                  >
                    <Trash2 class="h-3 w-3" />
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div
        v-if="articlesQuery.data.value"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 dark:border-slate-800"
      >
        <label class="inline-flex items-center gap-2 text-xs text-slate-500">
          <span>Tampilkan:</span>
          <select
            v-model.number="perPage"
            class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            @change="page = 1"
          >
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>
        </label>
        <PaginationBar
          :page="page"
          :per-page="articlesQuery.data.value.meta.per_page"
          :total="articlesQuery.data.value.meta.total"
          :total-pages="articlesQuery.data.value.meta.total_pages"
          @update:page="page = $event"
        />
      </div>
    </section>

    <!-- MODAL: TAMBAH / EDIT ARTIKEL -->
    <div
      v-if="showModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="article-modal-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="closeModal"
    >
      <form
        class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
        @submit.prevent="saveMutation.mutate()"
      >
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
          <h2 id="article-modal-title" class="text-sm font-bold text-slate-900 dark:text-white">
            {{
              editingId
                ? 'Edit Artikel'
                : articleEntryType === 'serial'
                  ? 'Tambah Artikel Terbitan Berkala'
                  : 'Tambah Artikel Lepas'
            }}
          </h2>
          <button type="button" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" @click="closeModal">
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex-1 space-y-3.5 overflow-y-auto p-5">
          <div
            v-if="modalError"
            role="alert"
            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            {{ modalError }}
          </div>

          <div>
            <label for="art_title" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Judul Artikel *</label>
            <input id="art_title" v-model="form.title" type="text" required class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label for="art_author" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Kreator / Penulis</label>
              <input id="art_author" v-model="form.author" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="art_subject" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Subjek</label>
              <input id="art_subject" v-model="form.subject" type="text" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="art_pages" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Halaman</label>
              <input id="art_pages" v-model="form.pages" type="text" placeholder="cth: 10-22" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label for="art_year" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Tahun Terbit</label>
              <input id="art_year" v-model="form.publish_year" type="text" placeholder="2026" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>

          <!-- Katalog Induk (Opsional) -->
          <div class="space-y-2">
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Judul Katalog Induk (Opsional)</label>
            <div
              v-if="selectedCatalog"
              class="flex items-center justify-between rounded-lg border border-[#B3DFC5] bg-[#E6F4EC]/70 px-3 py-2 text-xs dark:border-blue-900/50 dark:bg-blue-950/30"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ selectedCatalog.title }}</p>
                <p class="font-mono text-[11px] text-[#006B2E] dark:text-emerald-300">{{ selectedCatalog.bibid ?? '-' }}</p>
              </div>
              <button type="button" class="ml-3 shrink-0 text-xs font-semibold text-rose-600 hover:underline" @click="selectedCatalog = null">
                Lepas
              </button>
            </div>
            <div v-else class="space-y-1.5">
              <input
                v-model="catalogSearch"
                type="search"
                placeholder="Cari judul atau BIBID katalog induk..."
                class="h-8 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
              <div class="max-h-32 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                <div v-if="catalogOptionsQuery.isLoading.value" class="p-2 text-center text-[11px] text-slate-500">Mencari...</div>
                <div v-else-if="(catalogOptionsQuery.data.value?.data.length ?? 0) === 0" class="p-2 text-center text-[11px] text-slate-500">Tidak ditemukan.</div>
                <button
                  v-for="cat in catalogOptionsQuery.data.value?.data ?? []"
                  v-else
                  :key="cat.id"
                  type="button"
                  class="flex w-full items-center justify-between gap-2 px-3 py-1.5 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                  @click="selectedCatalog = { id: cat.id, bibid: cat.bibid, title: cat.title }"
                >
                  <span class="min-w-0 truncate">{{ cat.title }} <span class="font-mono text-[10px] text-slate-500">({{ cat.bibid }})</span></span>
                  <span class="shrink-0 font-semibold text-[#008037]">Pilih</span>
                </button>
              </div>
            </div>
          </div>

          <div>
            <label for="art_abstract" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Abstrak / Ringkasan</label>
            <textarea id="art_abstract" v-model="form.abstract" rows="3" class="w-full rounded-lg border border-slate-300 bg-white p-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800" />
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-800">
          <button type="button" :disabled="saveMutation.isPending.value" class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" @click="closeModal">
            Batal
          </button>
          <button type="submit" :disabled="saveMutation.isPending.value || !form.title.trim()" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60">
            <Loader2 v-if="saveMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
            {{ saveMutation.isPending.value ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </div>
    <!-- MODAL: TAMBAH KONTEN DIGITAL ARTIKEL -->
    <div
      v-if="showDigitalModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="digital-article-modal-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="closeDigitalArticleModal"
    >
      <form
        class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
        @submit.prevent="handleSubmitDigitalArticle"
      >
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
          <div>
            <h2 id="digital-article-modal-title" class="text-sm font-bold text-slate-900 dark:text-white">
              Tambah Konten Digital Artikel
            </h2>
            <p class="text-xs text-slate-500">Unggah file dokumen (PDF otomatis dikompresi) untuk artikel terpilih.</p>
          </div>
          <button type="button" aria-label="Tutup" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" @click="closeDigitalArticleModal">
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto p-5">
          <div
            v-if="digitalError"
            role="alert"
            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            {{ digitalError }}
          </div>

          <div>
            <label for="digital_article_select" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Pilih Artikel *</label>
            <select
              id="digital_article_select"
              v-model="selectedDigitalArticle"
              class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option :value="null">-- Pilih artikel --</option>
              <option
                v-for="art in (articlesQuery.data.value?.data ?? [])"
                :key="art.id"
                :value="art"
              >
                {{ art.title }}{{ art.catalog_bibid ? ` (${art.catalog_bibid})` : ' (Belum terhubung katalog)' }}
              </option>
            </select>
          </div>

          <div>
            <label for="digital_article_file" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">File Konten Digital *</label>
            <input
              id="digital_article_file"
              ref="digitalFileInputRef"
              type="file"
              accept=".pdf,.epub,.mp3,.mp4,.doc,.docx,.ppt,.pptx"
              class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#E6F4EC] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @change="onDigitalFileChange"
            />
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-800">
          <button type="button" :disabled="isUploadingDigital" class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" @click="closeDigitalArticleModal">
            Batal
          </button>
          <button type="submit" :disabled="isUploadingDigital" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60">
            <Loader2 v-if="isUploadingDigital" class="h-3.5 w-3.5 animate-spin" />
            <Upload v-else class="h-3.5 w-3.5" />
            {{ isUploadingDigital ? 'Mengunggah...' : 'Unggah Konten Digital' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
