<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { ExternalLink, FileText, Loader2, Plus, Search, Trash2, Upload, X } from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { autoCompressUpload, formatCompressionSummary } from '@/utils/fileCompress'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const toast = useToast()

const search = ref('')
const page = ref(1)
const confirmDeleteId = ref<number | null>(null)

const filesQuery = useQuery({
  queryKey: computed(() => ['catalog-digital-files', page.value, search.value]),
  queryFn: () => catalogService.listDigitalFiles({ page: page.value, search: search.value.trim() || undefined }),
})

// --- Modal Tambah Konten Digital ---
const showAddModal = ref(false)
const addMode = ref<'upload' | 'url'>('upload')
const catalogSearch = ref('')
const selectedCatalog = ref<{ id: number; bibid: string | null; title: string } | null>(null)
const uploadFile = ref<File | null>(null)
const fileInputRef = ref<HTMLInputElement | null>(null)
const urlForm = ref({
  file_name: '',
  file_url: '',
  file_type: 'PDF',
  is_publish: true,
})
const modalError = ref('')
const isSubmitting = ref(false)

const catalogOptionsQuery = useQuery({
  queryKey: computed(() => ['catalog-digital-picker', catalogSearch.value]),
  queryFn: () => catalogService.list({ page: 1, search: catalogSearch.value.trim() || undefined }),
  enabled: computed(() => showAddModal.value),
})

function openAddModal() {
  modalError.value = ''
  selectedCatalog.value = null
  catalogSearch.value = ''
  uploadFile.value = null
  addMode.value = 'upload'
  urlForm.value = { file_name: '', file_url: '', file_type: 'PDF', is_publish: true }
  if (fileInputRef.value) fileInputRef.value.value = ''
  showAddModal.value = true
}

function closeAddModal() {
  if (isSubmitting.value) return
  showAddModal.value = false
}

function handleFileChange(event: Event) {
  const input = event.target as HTMLInputElement
  uploadFile.value = input.files?.[0] ?? null
}

async function handleSubmitAdd() {
  modalError.value = ''
  if (!selectedCatalog.value) {
    modalError.value = 'Pilih katalog tujuan terlebih dahulu.'
    return
  }

  isSubmitting.value = true
  try {
    if (addMode.value === 'upload') {
      if (!uploadFile.value) {
        modalError.value = 'Pilih file konten digital terlebih dahulu.'
        return
      }
      const processed = await autoCompressUpload(uploadFile.value, 'digital')
      await adminMediaService.uploadCatalogDigitalFile(selectedCatalog.value.id, processed.file)
      const summary = formatCompressionSummary(processed)
      toast.success('Konten digital berhasil diunggah', summary || `"${uploadFile.value.name}" tersimpan.`)
    } else {
      const name = urlForm.value.file_name.trim()
      const url = urlForm.value.file_url.trim()
      if (!name) {
        modalError.value = 'Nama file wajib diisi.'
        return
      }
      if (!/^https?:\/\//i.test(url)) {
        modalError.value = 'URL file harus diawali dengan http:// atau https://.'
        return
      }
      await catalogService.addDigitalAsset(selectedCatalog.value.id, {
        file_name: name,
        file_url: url,
        file_type: urlForm.value.file_type,
        is_publish: urlForm.value.is_publish,
      })
      toast.success('Tautan konten digital ditambahkan', `"${name}" berhasil ditautkan ke katalog.`)
    }

    showAddModal.value = false
    queryClient.invalidateQueries({ queryKey: ['catalog-digital-files'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  } catch (err) {
    modalError.value = err instanceof ApiClientError ? err.message : 'Gagal menyimpan konten digital.'
  } finally {
    isSubmitting.value = false
  }
}

const deleteMutation = useMutation({
  mutationFn: (id: number) => catalogService.deleteDigitalFile(id),
  onSuccess: (res) => {
    confirmDeleteId.value = null
    toast.success('Konten digital dihapus', res.message)
    queryClient.invalidateQueries({ queryKey: ['catalog-digital-files'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    confirmDeleteId.value = null
    toast.error('Gagal menghapus konten digital', err instanceof ApiClientError ? err.message : 'Terjadi kesalahan.')
  },
})

function isSafeUrl(raw: string | null | undefined): boolean {
  if (!raw) return false
  return /^https?:\/\//i.test(raw) || raw.startsWith('/')
}

function formatSize(bytes: number): string {
  if (!bytes) return '0 B'
  if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
  if (bytes >= 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${bytes} B`
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="relative w-full max-w-md">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari nama file, BIBID, atau judul katalog..."
          aria-label="Cari konten digital"
          class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>

      <button
        type="button"
        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006B2E]"
        @click="openAddModal"
      >
        <Plus class="h-3.5 w-3.5" />
        Tambah Konten Digital
      </button>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div v-if="filesQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
        Memuat daftar konten digital...
      </div>
      <div v-else-if="filesQuery.isError.value" class="p-8 text-center text-xs text-rose-600 dark:text-rose-400">
        <p class="font-semibold">Gagal memuat daftar konten digital.</p>
        <button
          type="button"
          class="mt-2 rounded-lg border border-rose-200 px-3 py-1.5 font-semibold hover:bg-rose-50 dark:border-rose-900"
          @click="filesQuery.refetch()"
        >
          Coba Lagi
        </button>
      </div>
      <div v-else-if="(filesQuery.data.value?.data.length ?? 0) === 0" class="p-10 text-center text-sm text-slate-500">
        Belum ada file konten digital yang diunggah.
      </div>
      <div v-else tabindex="0" role="region" aria-label="Daftar Konten Digital" class="table-region">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
            <tr>
              <th scope="col" class="w-12 px-3 py-3 font-medium">#</th>
              <th scope="col" class="px-4 py-3 font-medium">Nama File</th>
              <th scope="col" class="px-4 py-3 font-medium">Judul Katalog &amp; BIBID</th>
              <th scope="col" class="px-4 py-3 font-medium">Format / Ukuran</th>
              <th scope="col" class="px-4 py-3 font-medium">Tanggal Unggah</th>
              <th scope="col" class="px-4 py-3 font-medium">Status</th>
              <th scope="col" class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(f, idx) in filesQuery.data.value?.data ?? []" :key="f.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ ((filesQuery.data.value?.meta.page ?? 1) - 1) * (filesQuery.data.value?.meta.per_page ?? 10) + idx + 1 }}
              </td>
              <td class="px-4 py-2.5">
                <div class="flex items-center gap-2">
                  <FileText class="h-4 w-4 shrink-0 text-[#008037]" />
                  <span class="font-mono font-semibold text-slate-900 dark:text-white">{{ f.file_name }}</span>
                </div>
              </td>
              <td class="px-4 py-2.5">
                <p class="font-medium text-slate-900 dark:text-white">{{ f.catalog_title }}</p>
                <p class="font-mono text-[11px] text-slate-500">{{ f.bibid ?? '-' }}</p>
              </td>
              <td class="whitespace-nowrap px-4 py-2.5">
                <span class="font-mono font-semibold">{{ f.file_type }}</span> • {{ formatSize(f.file_size) }}
              </td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono text-slate-500">{{ f.created_at ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5">
                <StatusBadge :variant="f.is_publish ? 'success' : 'neutral'" :label="f.is_publish ? 'Publik (OPAC)' : 'Internal'" />
              </td>
              <td class="whitespace-nowrap px-4 py-2.5 text-right">
                <div v-if="confirmDeleteId === f.id" class="inline-flex items-center gap-1.5">
                  <span class="text-[11px] font-medium text-rose-600 dark:text-rose-400">Hapus?</span>
                  <button
                    type="button"
                    :disabled="deleteMutation.isPending.value"
                    class="rounded-md bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                    @click="deleteMutation.mutate(f.id)"
                  >
                    Ya
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                    @click="confirmDeleteId = null"
                  >
                    Batal
                  </button>
                </div>
                <div v-else class="inline-flex items-center justify-end gap-1.5">
                  <a
                    v-if="isSafeUrl(f.file_url)"
                    :href="f.file_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-7 items-center gap-1 rounded-md border border-slate-200 px-2 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                  >
                    <ExternalLink class="h-3 w-3" />
                    Buka
                  </a>
                  <button
                    type="button"
                    aria-label="Hapus konten digital"
                    class="inline-flex h-7 items-center gap-1 rounded-md border border-slate-200 px-2 text-[11px] font-medium text-rose-600 hover:border-rose-200 hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400 dark:hover:bg-rose-950/40"
                    @click="confirmDeleteId = f.id"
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
      <PaginationBar
        v-if="filesQuery.data.value"
        :page="page"
        :per-page="filesQuery.data.value.meta.per_page"
        :total="filesQuery.data.value.meta.total"
        :total-pages="filesQuery.data.value.meta.total_pages"
        @update:page="page = $event"
      />
    </section>

    <!-- MODAL: TAMBAH KONTEN DIGITAL -->
    <div
      v-if="showAddModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="add-digital-title"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="closeAddModal"
    >
      <form
        class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
        @submit.prevent="handleSubmitAdd"
      >
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
          <div>
            <h2 id="add-digital-title" class="text-sm font-bold text-slate-900 dark:text-white">
              Tambah Konten Digital
            </h2>
            <p class="text-xs text-slate-500">Unggah file dokumen (PDF/EPUB/dll) atau tautkan URL eksternal ke katalog.</p>
          </div>
          <button
            type="button"
            aria-label="Tutup modal"
            class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="closeAddModal"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto p-5">
          <div
            v-if="modalError"
            role="alert"
            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            {{ modalError }}
          </div>

          <!-- Pilih Katalog Tujuan -->
          <div class="space-y-2">
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Katalog Tujuan *</label>
            <div
              v-if="selectedCatalog"
              class="flex items-center justify-between rounded-lg border border-[#B3DFC5] bg-[#E6F4EC]/70 px-3 py-2 text-xs dark:border-blue-900/50 dark:bg-blue-950/30"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ selectedCatalog.title }}</p>
                <p class="font-mono text-[11px] text-[#006B2E] dark:text-emerald-300">{{ selectedCatalog.bibid ?? '-' }}</p>
              </div>
              <button type="button" class="ml-3 shrink-0 text-xs font-semibold text-rose-600 hover:underline" @click="selectedCatalog = null">
                Ganti
              </button>
            </div>
            <div v-else class="space-y-2">
              <div class="relative">
                <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="catalogSearch"
                  type="search"
                  placeholder="Cari judul atau BIBID katalog..."
                  class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
                />
              </div>
              <div class="max-h-40 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                <div v-if="catalogOptionsQuery.isLoading.value" class="p-3 text-center text-xs text-slate-500">
                  Mencari katalog...
                </div>
                <div v-else-if="(catalogOptionsQuery.data.value?.data.length ?? 0) === 0" class="p-3 text-center text-xs text-slate-500">
                  Katalog tidak ditemukan.
                </div>
                <button
                  v-for="cat in catalogOptionsQuery.data.value?.data ?? []"
                  v-else
                  :key="cat.id"
                  type="button"
                  class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-800"
                  @click="selectedCatalog = { id: cat.id, bibid: cat.bibid, title: cat.title }"
                >
                  <span class="min-w-0 truncate">
                    <span class="font-medium text-slate-900 dark:text-white">{{ cat.title }}</span>
                    <span class="ml-2 font-mono text-[11px] text-slate-500">{{ cat.bibid }}</span>
                  </span>
                  <span class="shrink-0 font-semibold text-[#008037]">Pilih</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Switch Mode -->
          <div class="grid grid-cols-2 gap-1.5 rounded-lg bg-slate-100 p-1 dark:bg-slate-800">
            <button
              type="button"
              class="rounded-md py-1.5 text-xs font-semibold transition-colors"
              :class="addMode === 'upload' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
              @click="addMode = 'upload'"
            >
              Upload File
            </button>
            <button
              type="button"
              class="rounded-md py-1.5 text-xs font-semibold transition-colors"
              :class="addMode === 'url' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
              @click="addMode = 'url'"
            >
              Tautan URL
            </button>
          </div>

          <div v-if="addMode === 'upload'" class="space-y-2">
            <label for="digital_file_input" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
              Pilih File (PDF otomatis dikompresi tanpa merusak kualitas)
            </label>
            <input
              id="digital_file_input"
              ref="fileInputRef"
              type="file"
              accept=".pdf,.epub,.mp3,.mp4,.doc,.docx,.ppt,.pptx"
              class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#E6F4EC] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @change="handleFileChange"
            />
          </div>

          <div v-else class="space-y-3">
            <div>
              <label for="url_file_name" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Nama File *</label>
              <input
                id="url_file_name"
                v-model="urlForm.file_name"
                type="text"
                placeholder="cth: Laporan Tahunan 2026.pdf"
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
            <div>
              <label for="url_file_link" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">URL Konten Digital *</label>
              <input
                id="url_file_link"
                v-model="urlForm.file_url"
                type="url"
                placeholder="https://..."
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <label for="url_file_type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Format</label>
                <select
                  id="url_file_type"
                  v-model="urlForm.file_type"
                  class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                >
                  <option value="PDF">PDF</option>
                  <option value="EPUB">EPUB</option>
                  <option value="AUDIO">Audio</option>
                  <option value="VIDEO">Video</option>
                  <option value="LINK">Tautan</option>
                </select>
              </div>
              <label class="mt-5 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                <input v-model="urlForm.is_publish" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#008037]" />
                Publik (Tampil di OPAC)
              </label>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-800">
          <button
            type="button"
            :disabled="isSubmitting"
            class="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="closeAddModal"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="isSubmitting"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
          >
            <Loader2 v-if="isSubmitting" class="h-3.5 w-3.5 animate-spin" />
            <Upload v-else-if="addMode === 'upload'" class="h-3.5 w-3.5" />
            <Plus v-else class="h-3.5 w-3.5" />
            {{ isSubmitting ? 'Menyimpan...' : addMode === 'upload' ? 'Unggah File' : 'Simpan Tautan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
