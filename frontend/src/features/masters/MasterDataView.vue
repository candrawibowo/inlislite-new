<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Database, Trash2, Plus, HardDriveDownload, RefreshCw } from 'lucide-vue-next'
import { parity100Service } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'

const queryClient = useQueryClient()
const activeCategory = ref('holidays')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const categoryLabels: Record<string, string> = {
  holidays: 'Hari Libur',
  locations: 'Lokasi & Ruang',
  partners: 'Rekanan / Supplier',
  currencies: 'Mata Uang',
  collection_sources: 'Sumber Koleksi',
  collection_categories: 'Kategori & Media',
  loan_rules: 'Aturan Pinjam',
  fine_types: 'Jenis Denda',
  member_types: 'Jenis Anggota',
  academic_units: 'Fakultas / Jurusan / Kelas',
  demographics: 'Demografi & Identitas',
  opening_hours: 'Jam Buka & Weekend',
  deposit_regions: 'Wilayah Deposit',
}

const mastersQuery = useQuery({
  queryKey: computed(() => ['masters', activeCategory.value]),
  queryFn: () => parity100Service.listMasters(activeCategory.value),
})

const backupsQuery = useQuery({
  queryKey: ['admin-backups'],
  queryFn: () => parity100Service.listBackups(),
})

const form = ref({ code: '', name: '', note: '' })
const createMutation = useMutation({
  mutationFn: () =>
    parity100Service.createMaster(activeCategory.value, {
      code: form.value.code.trim(),
      name: form.value.name.trim(),
      meta: form.value.note.trim() ? { note: form.value.note.trim() } : {},
    }),
  onSuccess: (res) => {
    form.value = { code: '', name: '', note: '' }
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['masters', activeCategory.value] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menambah master.' }
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: number) => parity100Service.deleteMaster(activeCategory.value, id),
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Master referensi dihapus.' }
    queryClient.invalidateQueries({ queryKey: ['masters', activeCategory.value] })
  },
})

const backupMutation = useMutation({
  mutationFn: () => parity100Service.createBackup(),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['admin-backups'] })
  },
})

const reindexMutation = useMutation({
  mutationFn: () => parity100Service.triggerReindex(),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
  },
})
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Master Data Referensi &amp; Utilitas</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Mengonsolidasikan seluruh tabel referensi (Hari Libur, Lokasi, Rekanan, Akademik, Aturan Pinjam) + Backup &amp; Reindex.
        </p>
      </div>
      <div class="flex gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900"
          @click="reindexMutation.mutate()"
        >
          <RefreshCw class="h-3.5 w-3.5" />
          Reindex OPAC
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 py-2 text-xs font-medium text-white hover:bg-[#006B2E]"
          @click="backupMutation.mutate()"
        >
          <HardDriveDownload class="h-3.5 w-3.5" />
          Buat Snapshot Backup
        </button>
      </div>
    </div>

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

    <div class="grid gap-6 lg:grid-cols-12">
      <!-- Category Sidebar -->
      <aside class="space-y-1 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900 lg:col-span-3">
        <p class="mb-2 flex items-center gap-1.5 px-2 text-xs font-semibold uppercase text-slate-500">
          <Database class="h-3.5 w-3.5" />
          13 Kategori Referensi
        </p>
        <button
          v-for="(label, key) in categoryLabels"
          :key="key"
          type="button"
          class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium transition"
          :class="
            activeCategory === key
              ? 'bg-[#E6F4EC] text-[#006B2E] dark:bg-emerald-500/15 dark:text-emerald-300'
              : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
          "
          @click="activeCategory = key"
        >
          <span>{{ label }}</span>
        </button>
      </aside>

      <!-- Master CRUD Table -->
      <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-9">
        <h2 class="text-base font-semibold">{{ categoryLabels[activeCategory] }}</h2>

        <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="createMutation.mutate()">
          <input v-model="form.code" required placeholder="Kode (cth: LOC-03)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
          <input v-model="form.name" required placeholder="Nama / Deskripsi *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-4" />
          <input v-model="form.note" placeholder="Keterangan / Meta (opsional)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
          <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E] sm:col-span-2">
            <Plus class="h-3.5 w-3.5" />
            Tambah
          </button>
        </form>

        <div tabindex="0" role="region" aria-label="Tabel Master Referensi" class="table-region">
          <table class="text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
              <tr>
                <th scope="col" class="px-3 py-2">Kode</th>
                <th scope="col" class="px-3 py-2">Nama</th>
                <th scope="col" class="px-3 py-2">Metadata</th>
                <th scope="col" class="px-3 py-2 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="item in mastersQuery.data.value?.data.items ?? []" :key="item.id">
                <td class="whitespace-nowrap px-3 py-2 font-mono font-semibold">{{ item.code }}</td>
                <td class="px-3 py-2 font-medium">{{ item.name }}</td>
                <td class="px-3 py-2 font-mono text-[11px] text-slate-500">{{ JSON.stringify(item.meta) }}</td>
                <td class="px-3 py-2 text-right">
                  <button type="button" aria-label="Hapus master" class="rounded p-1 text-slate-400 hover:text-rose-600" @click="deleteMutation.mutate(item.id)">
                    <Trash2 class="h-3.5 w-3.5" />
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="(backupsQuery.data.value?.data ?? []).length > 0" class="border-t border-slate-200 pt-4 dark:border-slate-800">
          <h3 class="mb-2 text-xs font-semibold uppercase text-slate-500">Snapshot Backup Terbaru</h3>
          <ul class="space-y-1 text-xs">
            <li v-for="b in backupsQuery.data.value?.data.slice(0, 5)" :key="b.name" class="flex justify-between rounded bg-slate-50 px-3 py-1.5 font-mono dark:bg-slate-800/50">
              <span>{{ b.name }}</span>
              <span class="text-slate-500">{{ b.size_kb }} KB • {{ b.created_at }}</span>
            </li>
          </ul>
        </div>
      </section>
    </div>
  </div>
</template>
