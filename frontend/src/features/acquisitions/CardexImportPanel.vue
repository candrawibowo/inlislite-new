<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Download, Upload, FileSpreadsheet, Loader2 } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const props = withDefaults(
  defineProps<{
    mode?: 'cardex' | 'binding' | 'import' | 'all'
  }>(),
  { mode: 'all' },
)

const queryClient = useQueryClient()
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const excelErrors = ref<string[]>([])
const selectedExcelFile = ref<File | null>(null)
const excelInputRef = ref<HTMLInputElement | null>(null)

const cardexQuery = useQuery({ queryKey: ['acquisition-cardex'], queryFn: () => task2Service.listCardex() })
const cardexItems = computed(() => cardexQuery.data.value?.data ?? [])
const cardexPager = useClientPagination(cardexItems, 10)

const cardexForm = ref({ serial_title: '', issn: '', volume: '', issue_number: '' })
const createCardexMutation = useMutation({
  mutationFn: () => task2Service.createCardex(cardexForm.value),
  onSuccess: (res) => {
    cardexForm.value = { serial_title: '', issn: '', volume: '', issue_number: '' }
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
})

const bindMutation = useMutation({
  mutationFn: (id: number) => task2Service.bindCardex(id),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
})

const csvText = ref('title,author,call_number\n')
const importMutation = useMutation({
  mutationFn: () => task2Service.importCollectionsCsv(csvText.value),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
})

function onExcelFileSelected(event: Event) {
  const input = event.target as HTMLInputElement
  selectedExcelFile.value = input.files?.[0] ?? null
}

const importExcelMutation = useMutation({
  mutationFn: () => {
    if (!selectedExcelFile.value) throw new Error('Pilih file Excel terlebih dahulu.')
    return task2Service.importCollectionsExcel(selectedExcelFile.value)
  },
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    excelErrors.value = res.data.errors ?? []
    selectedExcelFile.value = null
    if (excelInputRef.value) excelInputRef.value.value = ''
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengimpor file Excel.',
    }
  },
})

async function downloadTemplate() {
  try {
    await task2Service.downloadCollectionExcelTemplate()
  } catch (err) {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengunduh template Excel.',
    }
  }
}
</script>

<template>
  <div class="space-y-6">
    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- Import Excel Resmi Format INLISLite v3 AACR -->
    <section
      v-if="props.mode === 'import' || props.mode === 'all'"
      class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="flex items-center gap-2 text-base font-semibold">
            <FileSpreadsheet class="h-4 w-4 text-[#2563EB]" />
            Import Koleksi dari Excel (.xlsx / .xls)
          </h2>
          <p class="mt-0.5 text-xs text-slate-500">
            Menggunakan format resmi INLISLite v3 (<code>sample_data_koleksi_AACR.xlsx</code>), maksimal 200 baris per upload.
          </p>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="downloadTemplate"
        >
          <Download class="h-3.5 w-3.5" />
          Unduh Template Excel (AACR)
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <input
          ref="excelInputRef"
          type="file"
          accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
          class="block flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1 file:text-xs file:font-medium file:text-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          @change="onExcelFileSelected"
        />
        <button
          type="button"
          :disabled="!selectedExcelFile || importExcelMutation.isPending.value"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-medium text-white hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-50"
          @click="importExcelMutation.mutate()"
        >
          <Loader2 v-if="importExcelMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
          <Upload v-else class="h-3.5 w-3.5" />
          Proses Import Excel
        </button>
      </div>

      <ul v-if="excelErrors.length > 0" class="space-y-1 rounded-lg bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/30 dark:text-amber-300">
        <li v-for="(err, idx) in excelErrors" :key="idx">{{ err }}</li>
      </ul>
    </section>

    <section
      v-if="props.mode === 'cardex' || props.mode === 'binding' || props.mode === 'all'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <h2 class="text-base font-semibold">
        {{ props.mode === 'binding' ? 'Jilid Koleksi (Terbitan Berkala)' : 'Kardeks Terbitan Berkala' }}
      </h2>
      <form
        v-if="props.mode !== 'binding'"
        class="grid gap-2 sm:grid-cols-12"
        @submit.prevent="createCardexMutation.mutate()"
      >
        <input v-model="cardexForm.serial_title" required placeholder="Judul Terbitan Berkala" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-4" />
        <input v-model="cardexForm.issn" placeholder="ISSN" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <input v-model="cardexForm.volume" placeholder="Volume" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <input v-model="cardexForm.issue_number" placeholder="Nomor Edisi" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700 sm:col-span-2">Catat</button>
      </form>

      <div tabindex="0" role="region" aria-label="Tabel Kardeks" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2">Judul &amp; ISSN</th>
              <th scope="col" class="px-3 py-2">Vol / No</th>
              <th scope="col" class="px-3 py-2">Status Jilid</th>
              <th scope="col" class="px-3 py-2 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in cardexPager.paginatedItems.value" :key="c.id">
              <td class="px-3 py-2">
                <p class="font-medium">{{ c.serial_title }}</p>
                <p class="font-mono text-[11px] text-slate-500">ISSN: {{ c.issn ?? '-' }}</p>
              </td>
              <td class="px-3 py-2">{{ c.volume ?? '-' }} / {{ c.issue_number ?? '-' }}</td>
              <td class="px-3 py-2">
                <StatusBadge :variant="c.is_bound ? 'success' : 'warning'" :label="c.is_bound ? `Jilid (${c.binding_code})` : 'Lepasan'" />
              </td>
              <td class="px-3 py-2 text-right">
                <button
                  v-if="!c.is_bound"
                  type="button"
                  class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-indigo-700"
                  @click="bindMutation.mutate(c.id)"
                >
                  Proses Jilid
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="cardexPager.page.value"
        :per-page="cardexPager.perPage"
        :total="cardexPager.total.value"
        :total-pages="cardexPager.totalPages.value"
        @update:page="cardexPager.page.value = $event"
      />
    </section>

    <section
      v-if="props.mode === 'import' || props.mode === 'all'"
      class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <h2 class="text-base font-semibold">Import Massal Koleksi (CSV)</h2>
      <p class="text-xs text-slate-500">Format: <code>title,author,call_number</code> — otomatis membuat draft katalog + barcode.</p>
      <textarea v-model="csvText" rows="4" placeholder="Tempel data CSV (title,author,call_number)..." class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
      <button type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-medium text-white hover:bg-emerald-700" @click="importMutation.mutate()">
        Import Koleksi CSV
      </button>
    </section>
  </div>
</template>
