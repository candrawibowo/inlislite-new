<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Copy, FileUp, Globe, Loader2, Search } from 'lucide-vue-next'
import {
  DEFAULT_WORKSHEET_LABEL,
  WORKSHEET_OPTIONS,
  resolveWorksheetOption,
} from '@/constants/worksheets'
import { catalogService } from '@/services/catalogService'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()

const worksheetName = ref<string>(DEFAULT_WORKSHEET_LABEL)
const sourceType = ref<'file' | 'internal' | 'external'>('external')
const fileFormat = ref<'MARC21MRC' | 'MARC21XML' | 'DUBLINXML' | 'MODSXML'>('MARC21MRC')
const marcText = ref('')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const externalSource = ref<'openlibrary' | 'google_books' | 'loc_sru'>('openlibrary')
const externalQueryText = ref('')
const externalSearchTrigger = ref('')

const search = ref('')
const page = ref(1)

const catalogsQuery = useQuery({
  queryKey: computed(() => ['copy-catalog-list', page.value, search.value]),
  queryFn: () => catalogService.list({ page: page.value, search: search.value.trim() || undefined }),
  enabled: computed(() => sourceType.value === 'internal'),
})

const importMarcMutation = useMutation({
  mutationFn: () => task2Service.importMarc(marcText.value),
  onSuccess: (res) => {
    marcText.value = ''
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menyalin rekod MARC.' }
  },
})

const copyCatalogMutation = useMutation({
  mutationFn: (id: number) => task2Service.copyCatalog(id),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: `${res.message} (${res.data.bibid})` }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menyalin katalog.' }
  },
})

const externalSearchQuery = useQuery({
  queryKey: computed(() => ['external-catalog-search', externalSource.value, externalSearchTrigger.value]),
  queryFn: () => task2Service.searchExternalCatalogs(externalSource.value, externalSearchTrigger.value),
  enabled: computed(() => sourceType.value === 'external' && externalSearchTrigger.value.trim().length > 0),
})

const copyExternalMutation = useMutation({
  mutationFn: (item: Parameters<typeof task2Service.copyExternalCatalog>[0]) => {
    const worksheet = resolveWorksheetOption(worksheetName.value)
    return task2Service.copyExternalCatalog({
      ...item,
      worksheet_id: worksheet.id,
      worksheet_name: worksheet.label,
    })
  },
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: `${res.message} (${res.data.bibid})` }
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menyalin katalog eksternal.' }
  },
})

function submitExternalSearch(): void {
  const q = externalQueryText.value.trim()
  if (!q) return
  feedback.value = null
  externalSearchTrigger.value = q
}

function onRecordFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    marcText.value = String(reader.result ?? '')
  }
  reader.readAsText(file)
}
</script>

<template>
  <div class="space-y-5">
    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border px-4 py-2.5 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- Form Sumber Salin Katalog (sesuai katalog-salin/_form.php INLISLite 3) -->
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Jenis Bahan</label>
        <select
          v-model="worksheetName"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
        >
          <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="ws.label">
            {{ ws.label }}
          </option>
        </select>
      </div>

      <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Sumber</label>
        <select
          v-model="sourceType"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
        >
          <option value="external">Katalog Eksternal (ISBN / SRU MARCXML)</option>
          <option value="file">File Record (MARC21 / XML)</option>
          <option value="internal">Salin dari Katalog Tersedia</option>
        </select>
      </div>

      <!-- MODE 3: KATALOG EKSTERNAL (ISBN / SRU) -->
      <template v-if="sourceType === 'external'">
        <div class="space-y-4 border-t border-slate-100 pt-4 dark:border-slate-800">
          <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Server Sumber</label>
            <select
              v-model="externalSource"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
            >
              <option value="openlibrary">OpenLibrary (ISBN &amp; Judul)</option>
              <option value="google_books">Google Books (ISBN &amp; Judul)</option>
              <option value="loc_sru">Library of Congress (SRU MARCXML)</option>
            </select>
          </div>

          <form class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12" @submit.prevent="submitExternalSearch">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">ISBN / Kata Kunci</label>
            <div class="flex gap-2 sm:col-span-9">
              <div class="relative flex-1">
                <Globe class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="externalQueryText"
                  type="search"
                  placeholder="Masukkan ISBN (cth: 9786020332956) atau judul buku..."
                  class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                />
              </div>
              <button
                type="submit"
                :disabled="!externalQueryText.trim() || externalSearchQuery.isFetching.value"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
              >
                <Loader2 v-if="externalSearchQuery.isFetching.value" class="h-3.5 w-3.5 animate-spin" />
                <Search v-else class="h-3.5 w-3.5" />
                Cari Eksternal
              </button>
            </div>
          </form>

          <div
            v-if="externalSearchQuery.isError.value"
            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            {{ externalSearchQuery.error.value instanceof ApiClientError ? externalSearchQuery.error.value.message : 'Gagal mengambil data katalog eksternal.' }}
          </div>

          <div v-else-if="externalSearchQuery.data.value" class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
                <tr>
                  <th class="px-3 py-2.5">Judul &amp; ISBN</th>
                  <th class="px-3 py-2.5">Pengarang</th>
                  <th class="px-3 py-2.5">Penerbit / Tahun</th>
                  <th class="px-3 py-2.5">Sumber</th>
                  <th class="px-3 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-if="externalSearchQuery.data.value.data.items.length === 0">
                  <td colspan="5" class="px-3 py-6 text-center text-slate-500">
                    Tidak ditemukan rekod untuk kata kunci tersebut.
                  </td>
                </tr>
                <tr v-for="(item, idx) in externalSearchQuery.data.value.data.items" :key="idx">
                  <td class="px-3 py-2.5">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ item.title }}</p>
                    <p class="font-mono text-[11px] text-slate-500">
                      {{ item.isbn ? `ISBN: ${item.isbn}` : '-' }}
                      <span v-if="item.dewey_no"> • UDC: {{ item.dewey_no }}</span>
                    </p>
                  </td>
                  <td class="px-3 py-2.5">{{ item.author ?? '-' }}</td>
                  <td class="px-3 py-2.5">{{ item.publisher ?? '-' }} ({{ item.publish_year ?? '-' }})</td>
                  <td class="px-3 py-2.5 text-[11px] text-slate-500">{{ item.source }}</td>
                  <td class="px-3 py-2.5 text-right">
                    <button
                      type="button"
                      :disabled="copyExternalMutation.isPending.value"
                      class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
                      @click="copyExternalMutation.mutate(item)"
                    >
                      <Copy class="h-3.5 w-3.5" />
                      Salin ke Katalog
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>

      <!-- MODE 1: FILE RECORD -->
      <template v-else-if="sourceType === 'file'">
        <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Format File</label>
          <select
            v-model="fileFormat"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
          >
            <option value="MARC21MRC">MARC 21 (MRC / Text)</option>
            <option value="MARC21XML">MARC 21 (XML)</option>
            <option value="DUBLINXML">DUBLIN (XML)</option>
            <option value="MODSXML">MODS (XML)</option>
          </select>
        </div>

        <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-12">
          <label class="pt-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Pilih File Record</label>
          <div class="space-y-3 sm:col-span-9">
            <input
              type="file"
              accept=".mrc,.txt,.xml"
              class="text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-300 dark:file:bg-slate-800 dark:file:text-slate-200"
              @change="onRecordFileChange"
            />
            <textarea
              v-model="marcText"
              rows="6"
              placeholder="Atau tempel langsung isi tag MARC21 di sini (cth: 245 10 $a Judul Buku)..."
              class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
            <button
              type="button"
              :disabled="!marcText.trim() || importMarcMutation.isPending.value"
              class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
              @click="importMarcMutation.mutate()"
            >
              <Loader2 v-if="importMarcMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
              <FileUp v-else class="h-3.5 w-3.5" />
              Salin &amp; Simpan sebagai Katalog Baru
            </button>
          </div>
        </div>
      </template>

      <!-- MODE 2: SALIN DARI KATALOG TERSEDIA -->
      <template v-else>
        <div class="border-t border-slate-100 pt-4 dark:border-slate-800">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
              Cari Katalog Sumber untuk Disalin
            </p>
            <div class="relative w-full sm:w-72">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
              <input
                v-model="search"
                type="search"
                placeholder="Cari judul, pengarang, ISBN..."
                class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                @input="page = 1"
              />
            </div>
          </div>

          <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
                <tr>
                  <th class="px-3 py-2.5">BIBID &amp; Judul</th>
                  <th class="px-3 py-2.5">Pengarang</th>
                  <th class="px-3 py-2.5">Penerbit / Tahun</th>
                  <th class="px-3 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-for="c in catalogsQuery.data.value?.data ?? []" :key="c.id">
                  <td class="px-3 py-2.5">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ c.title }}</p>
                    <p class="font-mono text-[11px] text-slate-500">{{ c.bibid }}</p>
                  </td>
                  <td class="px-3 py-2.5">{{ c.author ?? '-' }}</td>
                  <td class="px-3 py-2.5">{{ c.publisher ?? '-' }} ({{ c.publish_year ?? '-' }})</td>
                  <td class="px-3 py-2.5 text-right">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
                      @click="copyCatalogMutation.mutate(c.id)"
                    >
                      <Copy class="h-3.5 w-3.5" />
                      Salin Katalog
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <PaginationBar
            v-if="catalogsQuery.data.value"
            :page="page"
            :per-page="catalogsQuery.data.value.meta.per_page"
            :total="catalogsQuery.data.value.meta.total"
            :total-pages="catalogsQuery.data.value.meta.total_pages"
            @update:page="page = $event"
          />
        </div>
      </template>
    </section>
  </div>
</template>
 