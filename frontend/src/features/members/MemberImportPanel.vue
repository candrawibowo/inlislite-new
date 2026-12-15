<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Download, FileSpreadsheet, Loader2, Upload } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import { memberService } from '@/services/memberService'
import { ApiClientError } from '@/services/apiClient'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const selectedExcel = ref<File | null>(null)
const excelInputRef = ref<HTMLInputElement | null>(null)

const page = ref(1)
const perPage = ref(10)

const membersQuery = useQuery({
  queryKey: computed(() => ['members-import-preview', page.value, perPage.value]),
  queryFn: () => memberService.list({ page: page.value, per_page: perPage.value }),
})

const importExcelMutation = useMutation({
  mutationFn: () => {
    if (!selectedExcel.value) throw new Error('Pilih file Excel (.xlsx) terlebih dahulu.')
    return task2Service.importMembersExcel(selectedExcel.value)
  },
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    selectedExcel.value = null
    if (excelInputRef.value) excelInputRef.value.value = ''
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['members-import-preview'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal import data Excel.' }
  },
})

function onExcelSelected(e: Event): void {
  const input = e.target as HTMLInputElement
  selectedExcel.value = input.files?.[0] ?? null
}
</script>

<template>
  <div class="space-y-5">
    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border px-4 py-3 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- Import Excel (Format INLISLite 3) -->
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
        <div class="flex items-center gap-2">
          <FileSpreadsheet class="h-4 w-4 text-emerald-600" aria-hidden="true" />
          <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Import Data Anggota dari Excel</h2>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="task2Service.downloadMemberExcelTemplate()"
        >
          <Download class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Unduh Template</span>
        </button>
      </div>

      <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
        Unduh file contoh Excel terlebih dahulu, isi data anggota sesuai kolom yang tersedia di dalamnya, lalu pilih file tersebut dan klik tombol proses di bawah ini.
      </p>

      <div class="flex flex-wrap items-center gap-3">
        <input
          ref="excelInputRef"
          type="file"
          accept=".xlsx,.xls"
          class="flex-1 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-300 dark:file:bg-slate-800 dark:file:text-slate-200"
          @change="onExcelSelected"
        />

        <button
          type="button"
          :disabled="!selectedExcel || importExcelMutation.isPending.value"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
          @click="importExcelMutation.mutate()"
        >
          <Loader2 v-if="importExcelMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
          <Upload v-else class="h-3.5 w-3.5" />
          <span>Proses Import Excel</span>
        </button>
      </div>
    </section>

    <!-- Data Table Ringkas: Member Number & Nama Lengkap -->
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">Member Number</th>
              <th class="px-4 py-3 font-medium">Nama Lengkap</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="membersQuery.isLoading.value">
              <td colspan="2" class="px-4 py-8 text-center text-slate-500">Memuat data anggota...</td>
            </tr>
            <tr v-else-if="(membersQuery.data.value?.data ?? []).length === 0">
              <td colspan="2" class="px-4 py-8 text-center text-slate-500">Belum ada data anggota.</td>
            </tr>
            <tr v-for="m in membersQuery.data.value?.data ?? []" :key="m.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-4 py-3 font-mono font-semibold text-slate-900 dark:text-white">{{ m.member_no }}</td>
              <td class="px-4 py-3 font-medium">{{ m.fullname }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="membersQuery.data.value"
        :page="page"
        :per-page="perPage"
        :total="membersQuery.data.value.meta.total"
        :total-pages="membersQuery.data.value.meta.total_pages"
        show-per-page
        @update:page="page = $event"
        @update:per-page="perPage = $event; page = 1"
      />
    </section>
  </div>
</template>
