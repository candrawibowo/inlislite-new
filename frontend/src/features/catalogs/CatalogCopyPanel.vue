<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Copy, FileUp, Loader2, Search } from 'lucide-vue-next'
import { catalogService } from '@/services/catalogService'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()

const worksheetName = ref('Monograf')
const sourceType = ref<'file' | 'internal'>('file')
const fileFormat = ref<'MARC21MRC' | 'MARC21XML' | 'DUBLINXML' | 'MODSXML'>('MARC21MRC')
const marcText = ref('')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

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
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
        >
          <option value="Monograf">Monograf</option>
          <option value="Terbitan Berkala">Terbitan Berkala</option>
          <option value="Bahan Grafis">Bahan Grafis</option>
          <option value="Rekaman Video">Rekaman Video</option>
          <option value="Sumber Elektronik">Sumber Elektronik</option>
        </select>
      </div>

      <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Sumber</label>
        <select
          v-model="sourceType"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
        >
          <option value="file">File Record (MARC21 / XML)</option>
          <option value="internal">Salin dari Katalog Tersedia</option>
        </select>
      </div>

      <!-- MODE 1: FILE RECORD -->
      <template v-if="sourceType === 'file'">
        <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
          <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 sm:col-span-3">Format File</label>
          <select
            v-model="fileFormat"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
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
              class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
            />
            <button
              type="button"
              :disabled="!marcText.trim() || importMarcMutation.isPending.value"
              class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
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
                class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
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
                      class="inline-flex items-center gap-1 rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]"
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
