<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Gift, Loader2, Plus } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const feedback = ref('')

const donationsQuery = useQuery({
  queryKey: ['member-donations'],
  queryFn: () => task2Service.listDonations(),
})

const items = computed(() => donationsQuery.data.value?.data ?? [])
const pager = useClientPagination(items, 10)

const form = ref({
  donor_name: '',
  item_title: '',
  quantity: 1,
})

const addMutation = useMutation({
  mutationFn: () => task2Service.createDonation(form.value),
  onSuccess: (res) => {
    form.value = { donor_name: '', item_title: '', quantity: 1 }
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['member-donations'] })
  },
})
</script>

<template>
  <div class="space-y-5">
    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200"
    >
      {{ feedback }}
    </div>

    <!-- Form Tambah Sumbangan -->
    <form
      class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900"
      @submit.prevent="addMutation.mutate()"
    >
      <div class="flex flex-wrap items-center gap-2.5">
        <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
          <Gift class="h-4 w-4 text-[#2563EB]" aria-hidden="true" />
          <span>Entri Sumbangan:</span>
        </div>
        <input
          v-model="form.donor_name"
          required
          placeholder="Nama Penyumbang / Anggota..."
          class="min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
        />
        <input
          v-model="form.item_title"
          required
          placeholder="Judul Koleksi Sumbangan..."
          class="min-w-[220px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
        />
        <input
          v-model.number="form.quantity"
          type="number"
          min="1"
          max="500"
          class="w-20 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950"
        />
        <button
          type="submit"
          :disabled="addMutation.isPending.value"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
        >
          <Loader2 v-if="addMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
          <Plus v-else class="h-3.5 w-3.5" />
          <span>Simpan Sumbangan</span>
        </button>
      </div>
    </form>

    <!-- Tabel Daftar Sumbangan -->
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">Tanggal</th>
              <th class="px-4 py-3 font-medium">Nama Penyumbang</th>
              <th class="px-4 py-3 font-medium">Judul Koleksi</th>
              <th class="px-4 py-3 text-right font-medium">Jumlah</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="donationsQuery.isLoading.value">
              <td colspan="4" class="px-4 py-8 text-center text-slate-500">Memuat daftar sumbangan...</td>
            </tr>
            <tr v-else-if="pager.paginatedItems.value.length === 0">
              <td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada data sumbangan anggota.</td>
            </tr>
            <tr v-for="d in pager.paginatedItems.value" :key="d.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-500">{{ d.donated_at }}</td>
              <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ d.donor_name }}</td>
              <td class="px-4 py-3">{{ d.item_title }}</td>
              <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ d.quantity }} eks</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="pager.page.value"
        :per-page="pager.perPage.value"
        :total="pager.total.value"
        :total-pages="pager.totalPages.value"
        show-per-page
        @update:page="pager.page.value = $event"
        @update:per-page="pager.perPage.value = $event"
      />
    </section>
  </div>
</template>
