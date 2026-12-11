<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Loader2 } from 'lucide-vue-next'
import { supportService } from '@/services/supportService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const barcode = ref('')
const mode = ref<'in' | 'out'>('in')
const memberNo = ref('')
const location = ref('Ruang Baca Umum')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const readQuery = useQuery({
  queryKey: ['read-on-location'],
  queryFn: () => supportService.listReadOnLocation(),
})
const readItems = computed(() => readQuery.data.value?.data ?? [])
const readPager = useClientPagination(readItems, 10)

const scanMutation = useMutation({
  mutationFn: () =>
    supportService.scanReadOnLocation({
      barcode: barcode.value.trim(),
      mode: mode.value,
      member_no: memberNo.value.trim() || undefined,
      location: location.value.trim() || undefined,
    }),
  onSuccess: (res) => {
    barcode.value = ''
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['read-on-location'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memproses scan baca di tempat.',
    }
  },
})
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-xl font-semibold tracking-tight">Baca Ditempat</h1>
      <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
        Pencatatan cepat eksemplar yang dibaca pemustaka di area perpustakaan dan pengembaliannya ke rak.
      </p>
    </div>

    <div
      v-if="feedback"
      role="status"
      class="rounded-lg border px-4 py-2.5 text-[13px]"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <form class="grid gap-3 sm:grid-cols-12" @submit.prevent="scanMutation.mutate()">
        <select
          v-model="mode"
          aria-label="Mode Scan"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] dark:border-slate-700 dark:bg-slate-950 sm:col-span-3"
        >
          <option value="in">Catat Koleksi Dibaca</option>
          <option value="out">Pengembalian ke Rak</option>
        </select>
        <input
          v-model="barcode"
          required
          placeholder="Scan Barcode Koleksi (cth: B0001)"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-4"
        />
        <input
          v-model="memberNo"
          placeholder="No. Anggota (opsional)"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-3"
        />
        <button
          type="submit"
          :disabled="scanMutation.isPending.value"
          class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-[13px] font-medium text-white hover:bg-[#1D4ED8] sm:col-span-2"
        >
          <Loader2 v-if="scanMutation.isPending.value" class="h-4 w-4 animate-spin" />
          Proses
        </button>
      </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
        <h2 class="text-sm font-semibold">Riwayat Koleksi Baca Ditempat</h2>
      </div>
      <div tabindex="0" role="region" aria-label="Riwayat Baca Ditempat" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">Barcode &amp; Judul</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Anggota</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Waktu Baca</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="item in readPager.paginatedItems.value" :key="item.id">
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ item.title }}</p>
                <p class="font-mono text-xs text-slate-500">{{ item.barcode }}</p>
              </td>
              <td class="px-4 py-2.5">{{ item.member_no ?? 'Pengunjung Umum' }}</td>
              <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs">{{ item.read_at }}</td>
              <td class="px-4 py-2.5">
                <StatusBadge :variant="item.is_active ? 'primary' : 'success'" :label="item.is_active ? 'Sedang Dibaca' : 'Dikembalikan'" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="readPager.page.value"
        :per-page="readPager.perPage"
        :total="readPager.total.value"
        :total-pages="readPager.totalPages.value"
        @update:page="readPager.page.value = $event"
      />
    </section>
  </div>
</template>
