<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { Download, Printer } from 'lucide-vue-next'
import { supportService } from '@/services/supportService'

const domain = ref<string>('circulation')
const dateFrom = ref('')
const dateTo = ref('')

const reportDomains = [
  { key: 'circulation', label: 'Sirkulasi' },
  { key: 'members', label: 'Anggota' },
  { key: 'catalogs', label: 'Katalog' },
  { key: 'collections', label: 'Koleksi' },
  { key: 'articles', label: 'Artikel' },
  { key: 'read_on_location', label: 'Baca Ditempat' },
  { key: 'guests', label: 'Buku Tamu' },
  { key: 'opac', label: 'OPAC Ready' },
  { key: 'violations', label: 'Pelanggaran' },
  { key: 'sms', label: 'SMS Gateway' },
]

const reportQuery = useQuery({
  queryKey: computed(() => ['reports', domain.value, dateFrom.value, dateTo.value]),
  queryFn: () => supportService.getReport(domain.value, dateFrom.value || undefined, dateTo.value || undefined),
})

function printReport() {
  window.print()
}

function exportCsv() {
  const rows = reportQuery.data.value?.data.rows ?? []
  if (rows.length === 0) return
  const headers = Object.keys(rows[0]!)
  const csvLines = [
    headers.join(','),
    ...rows.map((row) => headers.map((h) => `"${String(row[h] ?? '').replace(/"/g, '""')}"`).join(',')),
  ]
  const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `laporan-${domain.value}.csv`
  link.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-xl font-semibold tracking-tight">Laporan</h1>
      <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
        Rekap data operasional lintas modul dengan filter rentang tanggal, cetak, dan ekspor CSV.
      </p>
    </div>

    <template v-if="reportQuery.data.value">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
          <p class="text-[13px] text-slate-500">Total Anggota (Aktif)</p>
          <p class="mt-1 text-2xl font-semibold tabular-nums">
            {{ reportQuery.data.value.data.summary.members.total }}
            <span class="text-xs font-normal text-emerald-600">({{ reportQuery.data.value.data.summary.members.active }} aktif)</span>
          </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
          <p class="text-[13px] text-slate-500">Katalog Siap Layan / Total</p>
          <p class="mt-1 text-2xl font-semibold tabular-nums">
            {{ reportQuery.data.value.data.summary.catalogs.ready_opac }} / {{ reportQuery.data.value.data.summary.catalogs.total }}
          </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
          <p class="text-[13px] text-slate-500">Total Transaksi Sirkulasi</p>
          <p class="mt-1 text-2xl font-semibold tabular-nums">{{ reportQuery.data.value.data.summary.circulation.total_loans }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
          <p class="text-[13px] text-slate-500">Baca Ditempat</p>
          <p class="mt-1 text-2xl font-semibold tabular-nums">
            {{ reportQuery.data.value.data.summary.services.read_on_location_total }}
          </p>
        </div>
      </div>

      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 space-y-3">
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="d in reportDomains"
              :key="d.key"
              type="button"
              class="rounded-lg px-3 py-1.5 text-xs font-medium"
              :class="domain === d.key ? 'bg-[#2563EB] text-white' : 'border border-slate-200 dark:border-slate-700'"
              @click="domain = d.key"
            >
              {{ d.label }}
            </button>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <label>Dari:</label>
              <input v-model="dateFrom" type="date" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 dark:border-slate-700 dark:bg-slate-950" />
              <label>Sampai:</label>
              <input v-model="dateTo" type="date" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 dark:border-slate-700 dark:bg-slate-950" />
            </div>
            <div class="flex gap-2">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                @click="printReport"
              >
                <Printer class="h-3.5 w-3.5" />
                Cetak
              </button>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-[#1D4ED8]"
                @click="exportCsv"
              >
                <Download class="h-3.5 w-3.5" />
                Export CSV
              </button>
            </div>
          </div>
        </div>

        <div
          v-if="reportQuery.data.value.data.rows.length === 0"
          class="p-6 text-center text-xs text-slate-500"
        >
          Tidak ada data pada domain dan rentang tanggal ini.
        </div>

        <div
          v-else
          tabindex="0"
          role="region"
          aria-label="Data Laporan"
          class="table-region"
        >
          <table class="text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
              <tr>
                <th v-for="col in Object.keys(reportQuery.data.value.data.rows[0]!)" :key="col" scope="col" class="px-3 py-2.5">
                  {{ col }}
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="(row, idx) in reportQuery.data.value.data.rows" :key="idx">
                <td v-for="(val, key) in row" :key="key" class="whitespace-nowrap px-3 py-2">
                  {{ val ?? '-' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
