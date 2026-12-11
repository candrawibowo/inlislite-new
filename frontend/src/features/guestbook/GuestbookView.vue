<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { UserCheck, Users, Loader2, Download } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const guestsQuery = useQuery({
  queryKey: ['member-guests'],
  queryFn: () => task2Service.listGuests(),
})

const guestItems = computed(() => guestsQuery.data.value?.data ?? [])
const guestPager = useClientPagination(guestItems, 10)

const form = ref({
  member_no: '',
  visitor_name: '',
  purpose: 'Membaca / Riset',
  location: 'Ruang Layanan Utama',
})
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const stats = computed(() => {
  const list = guestsQuery.data.value?.data ?? []
  const memberCount = list.filter((g) => g.visitor_type === 'ANGGOTA').length
  return {
    total: list.length,
    members: memberCount,
    nonMembers: list.length - memberCount,
  }
})

const addMutation = useMutation({
  mutationFn: () =>
    task2Service.createGuest({
      member_no: form.value.member_no.trim() || undefined,
      visitor_name: form.value.visitor_name.trim() || undefined,
      purpose: form.value.purpose.trim() || undefined,
      location: form.value.location.trim() || undefined,
    }),
  onSuccess: (res) => {
    form.value.member_no = ''
    form.value.visitor_name = ''
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['member-guests'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal mencatat kunjungan.',
    }
  },
})
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-xl font-semibold tracking-tight">Buku Tamu</h1>
      <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
        Pencatatan kunjungan harian anggota (scan kartu) dan pengunjung non-anggota.
      </p>
    </div>

    <!-- Summary Strip -->
    <div class="grid gap-4 sm:grid-cols-3">
      <div class="rounded-xl border border-[#2563EB] bg-[#2563EB] p-4 text-white">
        <p class="text-[13px] text-blue-100">Total Kunjungan Tercatat</p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.total }}</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <p class="flex items-center gap-1.5 text-[13px] text-slate-500 dark:text-slate-400">
          <UserCheck class="h-4 w-4 text-[#2563EB]" />
          Pengunjung Anggota
        </p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.members }}</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <p class="flex items-center gap-1.5 text-[13px] text-slate-500 dark:text-slate-400">
          <Users class="h-4 w-4 text-slate-500" />
          Pengunjung Non-Anggota
        </p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.nonMembers }}</p>
      </div>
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

    <!-- Quick Check-in Form -->
    <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <h2 class="mb-3 text-sm font-semibold">Catat Kunjungan Baru</h2>
      <form class="grid gap-3 sm:grid-cols-12" @submit.prevent="addMutation.mutate()">
        <input
          v-model="form.member_no"
          placeholder="Scan No. Anggota (jika anggota)"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-3"
        />
        <input
          v-model="form.visitor_name"
          placeholder="Nama Pengunjung (jika non-anggota)"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-3"
        />
        <input
          v-model="form.purpose"
          placeholder="Tujuan Kunjungan"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-2"
        />
        <input
          v-model="form.location"
          placeholder="Lokasi Ruang"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-950 sm:col-span-2"
        />
        <button
          type="submit"
          :disabled="addMutation.isPending.value"
          class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-[13px] font-medium text-white hover:bg-[#1D4ED8] sm:col-span-2"
        >
          <Loader2 v-if="addMutation.isPending.value" class="h-4 w-4 animate-spin" />
          Catat
        </button>
      </form>
    </section>

    <!-- Visitors Table -->
    <section class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
        <h2 class="text-sm font-semibold">Daftar Kunjungan Terbaru</h2>
        <div class="flex items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="task2Service.exportGuests('xlsx')"
          >
            <Download class="h-3.5 w-3.5" />
            Export Excel
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="task2Service.exportGuests('csv')"
          >
            <Download class="h-3.5 w-3.5" />
            Export CSV
          </button>
        </div>
      </div>
      <div tabindex="0" role="region" aria-label="Daftar Buku Tamu" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">Waktu</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Nama / No. Anggota</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Jenis</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Tujuan &amp; Lokasi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="g in guestPager.paginatedItems.value" :key="g.id">
              <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs tabular-nums">{{ g.visited_at }}</td>
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ g.visitor_name }}</p>
                <p v-if="g.member_no" class="font-mono text-xs text-slate-500">{{ g.member_no }}</p>
              </td>
              <td class="px-4 py-2.5">
                <StatusBadge :variant="g.visitor_type === 'ANGGOTA' ? 'primary' : 'neutral'" :label="g.visitor_type" />
              </td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ g.purpose }} • {{ g.location }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="guestPager.page.value"
        :per-page="guestPager.perPage"
        :total="guestPager.total.value"
        :total-pages="guestPager.totalPages.value"
        @update:page="guestPager.page.value = $event"
      />
    </section>
  </div>
</template>
