<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { CalendarPlus, Search } from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const queryClient = useQueryClient()
const toast = useToast()

const page = ref(1)
const perPage = ref(10)
const search = ref('')
const extendMonths = ref(12)

const renewalsQuery = useQuery({
  queryKey: computed(() => ['member-renewals', page.value, perPage.value, search.value]),
  queryFn: () => memberService.listRenewals({ page: page.value, per_page: perPage.value, search: search.value.trim() || undefined }),
})

const extendMutation = useMutation({
  mutationFn: (id: number) => memberService.extend(id, extendMonths.value),
  onSuccess: (res) => {
    toast.success('Masa berlaku diperpanjang', `${res.data.fullname} berlaku hingga ${res.data.end_date}.`)
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
    queryClient.invalidateQueries({ queryKey: ['members'] })
  },
})

function formatRupiah(amount: number): string {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount)
}
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div class="relative w-full sm:w-72">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari Member Number atau Nama..."
          class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
          @input="page = 1"
        />
      </div>

      <div class="flex items-center gap-2 text-xs">
        <span class="font-medium text-slate-600 dark:text-slate-300">Durasi Perpanjangan:</span>
        <select
          v-model.number="extendMonths"
          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
        >
          <option :value="6">6 Bulan</option>
          <option :value="12">12 Bulan</option>
          <option :value="24">24 Bulan</option>
        </select>
      </div>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">Member Number</th>
              <th class="px-4 py-3 font-medium">Nama Lengkap</th>
              <th class="px-4 py-3 font-medium">Tanggal Berakhir</th>
              <th class="px-4 py-3 text-right font-medium">Biaya</th>
              <th class="px-4 py-3 font-medium">Lunas</th>
              <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="renewalsQuery.isLoading.value">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">Memuat daftar perpanjangan...</td>
            </tr>
            <tr v-else-if="(renewalsQuery.data.value?.data ?? []).length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data perpanjangan.</td>
            </tr>
            <tr v-for="m in renewalsQuery.data.value?.data ?? []" :key="m.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-4 py-3 font-mono font-semibold text-slate-900 dark:text-white">{{ m.member_no }}</td>
              <td class="px-4 py-3 font-medium">{{ m.fullname }}</td>
              <td class="px-4 py-3 font-mono text-slate-800 dark:text-slate-200">{{ m.end_date ?? '-' }}</td>
              <td class="px-4 py-3 text-right font-mono tabular-nums">{{ formatRupiah(m.fee ?? 0) }}</td>
              <td class="px-4 py-3">
                <StatusBadge :variant="m.is_paid ? 'success' : 'neutral'" :label="m.is_paid ? 'Lunas' : 'Belum'" />
              </td>
              <td class="px-4 py-3 text-right">
                <button
                  type="button"
                  :disabled="extendMutation.isPending.value"
                  class="inline-flex items-center gap-1 rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
                  @click="extendMutation.mutate(m.id)"
                >
                  <CalendarPlus class="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Perpanjang +{{ extendMonths }} Bln</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="renewalsQuery.data.value"
        :page="page"
        :per-page="perPage"
        :total="renewalsQuery.data.value.meta.total"
        :total-pages="renewalsQuery.data.value.meta.total_pages"
        show-per-page
        @update:page="page = $event"
        @update:per-page="perPage = $event; page = 1"
      />
    </section>
  </div>
</template>
