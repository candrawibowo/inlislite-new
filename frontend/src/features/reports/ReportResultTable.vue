<script setup lang="ts">
import PaginationBar from '@/components/PaginationBar.vue'

defineProps<{
  title: string
  periodLabel: string
  showKop: boolean
  mode: 'frequency' | 'detail'
  columns: Array<{ key: string; label: string; align?: 'left' | 'right' | 'center' }>
  rows: Array<Record<string, string | number>>
  totals?: Record<string, number>
  meta: { current_page: number; per_page: number; total: number; last_page: number }
  isLoading: boolean
}>()

const emit = defineEmits<{
  (e: 'page-change', page: number): void
}>()
</script>

<template>
  <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 print:border-0 print:p-0">
    <!-- Kop Surat Resmi (tampil jika checkbox Kop dicentang) -->
    <div v-if="showKop" class="mb-5 border-b-2 border-slate-900 pb-3 text-center dark:border-slate-300">
      <p class="text-xs font-semibold uppercase tracking-widest text-slate-600 dark:text-slate-400">
        Perpustakaan Pusat Penelitian Kelapa Sawit (IOPRI Library)
      </p>
      <p class="text-[11px] text-slate-500 dark:text-slate-400">
        Jl. Brigjend Katamso No. 51 Medan 20158 • INLISLite Integrated Library System
      </p>
    </div>

    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
      <div>
        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ title }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">Periode: {{ periodLabel }}</p>
      </div>
      <span class="rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300 print:hidden">
        Mode: {{ mode === 'frequency' ? 'Frekuensi / Rekap' : 'Detail Data' }} • {{ meta.total }} baris
      </span>
    </div>

    <div v-if="isLoading" class="py-10 text-center text-xs text-slate-500">
      Memuat data laporan...
    </div>

    <div v-else-if="rows.length === 0" class="rounded-lg border border-dashed border-slate-200 py-10 text-center text-xs text-slate-500 dark:border-slate-700">
      Tidak ada data yang sesuai dengan kriteria dan periode yang dipilih.
    </div>

    <div v-else class="overflow-x-auto">
      <table class="min-w-full border-collapse text-left text-xs">
        <thead>
          <tr class="border-y border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
            <th
              v-for="col in columns"
              :key="col.key"
              class="whitespace-nowrap px-3 py-2.5 font-semibold"
              :class="col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left'"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <tr v-for="(row, idx) in rows" :key="idx" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
            <td
              v-for="col in columns"
              :key="col.key"
              class="px-3 py-2 text-slate-700 dark:text-slate-300"
              :class="[
                col.align === 'right' ? 'text-right tabular-nums' : col.align === 'center' ? 'text-center' : 'text-left',
                col.key === 'no' ? 'w-12 text-slate-400' : '',
              ]"
            >
              {{ row[col.key] ?? '-' }}
            </td>
          </tr>
        </tbody>
        <tfoot v-if="totals && Object.keys(totals).length > 0">
          <tr class="border-t-2 border-slate-300 bg-slate-50 font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <td
              v-for="(col, cIdx) in columns"
              :key="col.key"
              class="px-3 py-2.5"
              :class="col.align === 'right' ? 'text-right tabular-nums' : 'text-left'"
            >
              <template v-if="cIdx === 0">Total</template>
              <template v-else-if="totals[col.key] !== undefined">
                {{ typeof totals[col.key] === 'number' ? totals[col.key]!.toLocaleString('id-ID') : totals[col.key] }}
              </template>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>

    <div v-if="meta.total > 0" class="mt-4 print:hidden">
      <PaginationBar
        :page="meta.current_page"
        :total-pages="meta.last_page"
        :total="meta.total"
        :per-page="meta.per_page"
        @update:page="emit('page-change', $event)"
      />
    </div>
  </section>
</template>
