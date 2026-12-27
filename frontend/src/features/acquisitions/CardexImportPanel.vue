<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Download, Upload, FileSpreadsheet, Loader2, Search, Trash2, Unlink, BookOpenCheck } from 'lucide-vue-next'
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

const search = ref('')
const boundFilter = ref('')
const confirmAction = ref<{ id: number; type: 'unbind' | 'delete' } | null>(null)

const cardexQuery = useQuery({
  queryKey: computed(() => ['acquisition-cardex', { search: search.value, bound: boundFilter.value }]),
  queryFn: () => task2Service.listCardex({ search: search.value || undefined, bound: boundFilter.value || undefined }),
})
const cardexItems = computed(() => cardexQuery.data.value?.data ?? [])
const cardexPager = useClientPagination(cardexItems, 10)

const cardexForm = ref({ serial_title: '', issn: '', volume: '', issue_number: '', publish_date: '' })
const createCardexMutation = useMutation({
  mutationFn: () =>
    task2Service.createCardex({
      serial_title: cardexForm.value.serial_title,
      issn: cardexForm.value.issn || undefined,
      volume: cardexForm.value.volume || undefined,
      issue_number: cardexForm.value.issue_number || undefined,
      publish_date: cardexForm.value.publish_date || undefined,
    }),
  onSuccess: (res) => {
    cardexForm.value = { serial_title: '', issn: '', volume: '', issue_number: '', publish_date: '' }
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mencatat edisi kardeks.',
    }
  },
})

const bindMutation = useMutation({
  mutationFn: (id: number) => task2Service.bindCardex(id),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memproses jilid koleksi.',
    }
  },
})

const unbindMutation = useMutation({
  mutationFn: (id: number) => task2Service.unbindCardex(id),
  onSuccess: (res) => {
    confirmAction.value = null
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
  onError: (err) => {
    confirmAction.value = null
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal melepas jilid koleksi.',
    }
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => task2Service.deleteCardex(id),
  onSuccess: (res) => {
    confirmAction.value = null
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['acquisition-cardex'] })
  },
  onError: (err) => {
    confirmAction.value = null
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal menghapus data jilid/kardeks.',
    }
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
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mengimpor CSV.',
    }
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
      class="flex items-center justify-between rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      <span>{{ feedback.message }}</span>
      <button type="button" class="text-xs underline" @click="feedback = null">Tutup</button>
    </div>

    <!-- Import Excel Resmi Format INLISLite v3 AACR -->
    <section
      v-if="props.mode === 'import' || props.mode === 'all'"
      class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="flex items-center gap-2 text-base font-semibold">
            <FileSpreadsheet class="h-4 w-4 text-[#008037]" />
            Import Koleksi dari Excel (.xlsx / .xls)
          </h2>
          <p class="mt-0.5 text-xs text-slate-500">
            Menggunakan format template Excel resmi, maksimal 200 baris per unggah.
          </p>
        </div>
        <button
          type="button"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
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
          class="block flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#E6F4EC] file:px-3 file:py-1 file:text-xs file:font-medium file:text-[#008037] dark:border-slate-700 dark:bg-slate-950"
          @change="onExcelFileSelected"
        />
        <button
          type="button"
          :disabled="!selectedExcelFile || importExcelMutation.isPending.value"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-medium text-white hover:bg-[#006B2E] disabled:cursor-not-allowed disabled:opacity-50"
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

    <!-- JILID KOLEKSI (Header & Aksi disesuaikan dengan INLISLite 3 koleksi-jilid/index) -->
    <section
      v-if="props.mode === 'binding'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-base font-semibold">Jilid Koleksi</h2>
          <p class="text-xs text-slate-500">Daftar jilid terbitan berkala beserta aksi proses, lepas jilid, dan hapus.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
            <input
              v-model="search"
              type="search"
              placeholder="Cari ID Jilid, judul, ISSN..."
              aria-label="Cari jilid koleksi"
              class="h-9 rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
          <select
            v-model="boundFilter"
            aria-label="Filter status jilid"
            class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
          >
            <option value="">Semua Status</option>
            <option value="1">Sudah Jilid</option>
            <option value="0">Lepasan</option>
          </select>
        </div>
      </div>

      <div tabindex="0" role="region" aria-label="Tabel Jilid Koleksi" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2.5">#</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">ID Jilid</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">Tahun Jilid</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5">Nomor Panggil Jilid</th>
              <th scope="col" class="px-3 py-2.5">Data Bibliografis</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Eksemplar</th>
              <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(c, idx) in cardexPager.paginatedItems.value" :key="c.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-3 py-2.5 tabular-nums text-slate-500">
                {{ (cardexPager.page.value - 1) * cardexPager.perPage.value + idx + 1 }}
              </td>
              <td class="whitespace-nowrap px-3 py-2.5">
                <StatusBadge v-if="c.is_bound && c.binding_code" variant="success" :label="c.binding_code" />
                <StatusBadge v-else variant="warning" label="Lepasan" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ c.binding_year ?? '-' }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px]">{{ c.binding_call_number ?? '-' }}</td>
              <td class="min-w-56 px-3 py-2.5">
                <p class="font-medium text-slate-900 dark:text-slate-100">{{ c.serial_title }}</p>
                <p class="text-[11px] text-slate-500">
                  ISSN: <span class="font-mono">{{ c.issn ?? '-' }}</span> • Vol. {{ c.volume ?? '-' }} / No. {{ c.issue_number ?? '-' }} • Terbit: {{ c.publish_date ?? '-' }}
                </p>
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ c.copies_count ?? 1 }}</td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <div v-if="confirmAction?.id === c.id" class="inline-flex items-center gap-1.5">
                  <span class="text-[11px] font-medium text-rose-600">
                    {{ confirmAction.type === 'unbind' ? 'Lepas jilid?' : 'Hapus data?' }}
                  </span>
                  <button
                    type="button"
                    class="rounded-md bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
                    @click="confirmAction.type === 'unbind' ? unbindMutation.mutate(c.id) : deleteMutation.mutate(c.id)"
                  >
                    Ya
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                    @click="confirmAction = null"
                  >
                    Batal
                  </button>
                </div>
                <div v-else class="inline-flex items-center gap-1.5">
                  <button
                    v-if="!c.is_bound"
                    type="button"
                    :disabled="bindMutation.isPending.value"
                    class="inline-flex items-center gap-1 rounded-lg bg-[#008037] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#006B2E] disabled:opacity-60"
                    @click="bindMutation.mutate(c.id)"
                  >
                    <BookOpenCheck class="h-3 w-3" />
                    Proses Jilid
                  </button>
                  <button
                    v-else
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-amber-300 px-2.5 py-1 text-[11px] font-semibold text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-300"
                    @click="confirmAction = { id: c.id, type: 'unbind' }"
                  >
                    <Unlink class="h-3 w-3" />
                    Lepas Jilid
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                    @click="confirmAction = { id: c.id, type: 'delete' }"
                  >
                    <Trash2 class="h-3 w-3" />
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!cardexQuery.isLoading.value && cardexPager.paginatedItems.value.length === 0">
              <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                Belum ada data jilid koleksi.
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

    <!-- KARDEKS TERBITAN BERKALA -->
    <section
      v-if="props.mode === 'cardex' || props.mode === 'all'"
      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
      <h2 class="text-base font-semibold">Kardeks Terbitan Berkala</h2>
      <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="createCardexMutation.mutate()">
        <input v-model="cardexForm.serial_title" required placeholder="Judul Terbitan Berkala *" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
        <input v-model="cardexForm.issn" placeholder="ISSN" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <input v-model="cardexForm.volume" placeholder="Volume" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <input v-model="cardexForm.issue_number" placeholder="No. Edisi" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-1" />
        <input v-model="cardexForm.publish_date" type="date" aria-label="Tanggal Terbit Edisi" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <button type="submit" :disabled="createCardexMutation.isPending.value" class="h-9 rounded-lg bg-[#008037] px-3 text-xs font-medium text-white hover:bg-[#006B2E] disabled:opacity-60 sm:col-span-2">
          {{ createCardexMutation.isPending.value ? 'Menyimpan...' : 'Catat' }}
        </button>
      </form>

      <div tabindex="0" role="region" aria-label="Tabel Kardeks" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2.5">Judul &amp; ISSN</th>
              <th scope="col" class="px-3 py-2.5">Vol / No</th>
              <th scope="col" class="px-3 py-2.5">Tgl Terbit</th>
              <th scope="col" class="px-3 py-2.5">Status Jilid</th>
              <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in cardexPager.paginatedItems.value" :key="c.id">
              <td class="px-3 py-2.5">
                <p class="font-medium">{{ c.serial_title }}</p>
                <p class="font-mono text-[11px] text-slate-500">ISSN: {{ c.issn ?? '-' }}</p>
              </td>
              <td class="px-3 py-2.5">{{ c.volume ?? '-' }} / {{ c.issue_number ?? '-' }}</td>
              <td class="px-3 py-2.5 tabular-nums">{{ c.publish_date ?? '-' }}</td>
              <td class="px-3 py-2.5">
                <StatusBadge :variant="c.is_bound ? 'success' : 'warning'" :label="c.is_bound ? `Jilid (${c.binding_code})` : 'Lepasan'" />
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 text-right">
                <div v-if="confirmAction?.id === c.id" class="inline-flex items-center gap-1.5">
                  <span class="text-[11px] font-medium text-rose-600">
                    {{ confirmAction.type === 'unbind' ? 'Lepas jilid?' : 'Hapus?' }}
                  </span>
                  <button
                    type="button"
                    class="rounded-md bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
                    @click="confirmAction.type === 'unbind' ? unbindMutation.mutate(c.id) : deleteMutation.mutate(c.id)"
                  >
                    Ya
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                    @click="confirmAction = null"
                  >
                    Batal
                  </button>
                </div>
                <div v-else class="inline-flex items-center gap-1.5">
                  <button
                    v-if="!c.is_bound"
                    type="button"
                    class="rounded-lg bg-indigo-600 px-2.5 py-1 text-[11px] font-medium text-white hover:bg-indigo-700"
                    @click="bindMutation.mutate(c.id)"
                  >
                    Proses Jilid
                  </button>
                  <button
                    v-else
                    type="button"
                    class="rounded-lg border border-amber-300 px-2.5 py-1 text-[11px] font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-300"
                    @click="confirmAction = { id: c.id, type: 'unbind' }"
                  >
                    Lepas Jilid
                  </button>
                  <button
                    type="button"
                    class="rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                    @click="confirmAction = { id: c.id, type: 'delete' }"
                  >
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!cardexQuery.isLoading.value && cardexPager.paginatedItems.value.length === 0">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                Belum ada data kardeks terbitan berkala.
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
      <button type="button" class="h-9 rounded-lg bg-emerald-600 px-4 text-xs font-medium text-white hover:bg-emerald-700" @click="importMutation.mutate()">
        Import Koleksi CSV
      </button>
    </section>
  </div>
</template>
