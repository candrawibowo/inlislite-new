<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Truck, CheckCircle, History, MessageSquare, Send } from 'lucide-vue-next'
import { parity100Service } from '@/services/parity100Service'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const activeTab = ref<'transfers' | 'history' | 'sms'>('transfers')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

// --- TRANSFERS ---
const transfersQuery = useQuery({ queryKey: ['transfers'], queryFn: () => parity100Service.listTransfers() })
const transferForm = ref({
  barcode: '',
  from_location: 'Ruang Layanan Utama Lt. 1',
  to_location: 'Ruang Referensi & Deposit Lt. 2',
  notes: '',
})

const createTransferMutation = useMutation({
  mutationFn: () => parity100Service.createTransfer(transferForm.value),
  onSuccess: (res) => {
    transferForm.value.barcode = ''
    transferForm.value.notes = ''
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['transfers'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal membuat mutasi.' }
  },
})

const receiveMutation = useMutation({
  mutationFn: (id: number) => parity100Service.receiveTransfer(id),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['transfers'] })
  },
})

// --- SEARCH HISTORIES (OPAC & LKD) ---
const channelFilter = ref('')
const historiesQuery = useQuery({
  queryKey: computed(() => ['search-histories', channelFilter.value]),
  queryFn: () => parity100Service.listSearchHistories(channelFilter.value || undefined),
})

// --- SMS GATEWAY ---
const smsQuery = useQuery({ queryKey: ['sms-logs'], queryFn: () => parity100Service.listSmsLogs() })
const smsForm = ref({ recipient_phone: '', member_no: '', message: '' })

const sendSmsMutation = useMutation({
  mutationFn: () => parity100Service.sendSms(smsForm.value),
  onSuccess: (res) => {
    smsForm.value = { recipient_phone: '', member_no: '', message: '' }
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['sms-logs'] })
  },
})

const queueOverdueMutation = useMutation({
  mutationFn: () => parity100Service.queueOverdueSms(),
  onSuccess: (res) => {
    feedback.value = { type: 'success', message: res.message }
    queryClient.invalidateQueries({ queryKey: ['sms-logs'] })
  },
})

const transferItems = computed(() => transfersQuery.data.value?.data ?? [])
const historyItems = computed(() => historiesQuery.data.value?.data ?? [])
const smsItems = computed(() => smsQuery.data.value?.data ?? [])
const transferPager = useClientPagination(transferItems, 10)
const historyPager = useClientPagination(historyItems, 10)
const smsPager = useClientPagination(smsItems, 10)
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Mutasi Koleksi, History OPAC/LKD &amp; SMS Gateway</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Pengiriman &amp; penerimaan koleksi terpadu, riwayat pencarian OPAC/LKD, serta pusat notifikasi SMS jatuh tempo.
      </p>
    </div>

    <div role="tablist" class="inline-flex rounded-xl bg-slate-200/70 p-1 dark:bg-slate-800">
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'transfers'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'transfers' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'transfers'"
      >
        <Truck class="h-4 w-4" />
        Mutasi Kirim/Terima
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'history'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'history' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'history'"
      >
        <History class="h-4 w-4" />
        History OPAC &amp; LKD
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'sms'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'sms' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'sms'"
      >
        <MessageSquare class="h-4 w-4" />
        SMS Gateway
      </button>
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

    <!-- TAB 1: TRANSFERS -->
    <section v-if="activeTab === 'transfers'" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="createTransferMutation.mutate()">
        <input v-model="transferForm.barcode" required placeholder="Scan Barcode (cth: B0001)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
        <input v-model="transferForm.from_location" required placeholder="Dari Lokasi" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
        <input v-model="transferForm.to_location" required placeholder="Tujuan Lokasi" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-4" />
        <button type="submit" class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E] sm:col-span-2">Kirim Koleksi</button>
      </form>

      <div tabindex="0" role="region" aria-label="Daftar Mutasi Koleksi" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2">Kode &amp; Koleksi</th>
              <th scope="col" class="px-3 py-2">Rute Lokasi</th>
              <th scope="col" class="px-3 py-2">Status</th>
              <th scope="col" class="px-3 py-2 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="t in transferPager.paginatedItems.value" :key="t.id">
              <td class="px-3 py-2">
                <p class="font-medium">{{ t.title }} (<code>{{ t.barcode }}</code>)</p>
                <p class="font-mono text-[11px] text-slate-500">{{ t.transfer_code }} • {{ t.sent_at }}</p>
              </td>
              <td class="px-3 py-2">{{ t.from_location }} → {{ t.to_location }}</td>
              <td class="px-3 py-2">
                <StatusBadge :variant="t.status === 'RECEIVED' ? 'success' : 'warning'" :label="t.status" />
              </td>
              <td class="px-3 py-2 text-right">
                <button
                  v-if="t.status === 'IN_TRANSIT'"
                  type="button"
                  class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700"
                  @click="receiveMutation.mutate(t.id)"
                >
                  <CheckCircle class="h-3.5 w-3.5" />
                  Konfirmasi Terima
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="transferPager.page.value"
        :per-page="transferPager.perPage"
        :total="transferPager.total.value"
        :total-pages="transferPager.totalPages.value"
        @update:page="transferPager.page.value = $event"
      />
    </section>

    <!-- TAB 2: OPAC & LKD SEARCH HISTORIES -->
    <section v-else-if="activeTab === 'history'" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <div class="flex gap-2">
        <button
          v-for="ch in ['', 'OPAC', 'LKD', 'ARTICLE']"
          :key="ch"
          type="button"
          class="rounded-lg px-3 py-1 text-xs font-medium"
          :class="channelFilter === ch ? 'bg-[#008037] text-white' : 'border border-slate-200 dark:border-slate-700'"
          @click="channelFilter = ch"
        >
          {{ ch || 'Semua Channel' }}
        </button>
      </div>
      <div tabindex="0" role="region" aria-label="Riwayat Pencarian OPAC dan LKD" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2">Waktu</th>
              <th scope="col" class="px-3 py-2">Channel / Mode</th>
              <th scope="col" class="px-3 py-2">Kata Kunci</th>
              <th scope="col" class="px-3 py-2">Hasil</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="h in historyPager.paginatedItems.value" :key="h.id">
              <td class="px-3 py-2 font-mono">{{ h.searched_at }}</td>
              <td class="px-3 py-2">
                <StatusBadge variant="primary" :label="`${h.channel} • ${h.mode}`" />
              </td>
              <td class="px-3 py-2 font-medium">{{ h.query_text }}</td>
              <td class="px-3 py-2">{{ h.result_count }} judul</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="historyPager.page.value"
        :per-page="historyPager.perPage"
        :total="historyPager.total.value"
        :total-pages="historyPager.totalPages.value"
        @update:page="historyPager.page.value = $event"
      />
    </section>

    <!-- TAB 3: SMS GATEWAY -->
    <section v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold">Notifikasi &amp; Log SMS Gateway</h2>
        <button
          type="button"
          class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-amber-700"
          @click="queueOverdueMutation.mutate()"
        >
          Antrekan Pengingat Jatuh Tempo Otomatis
        </button>
      </div>

      <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="sendSmsMutation.mutate()">
        <input v-model="smsForm.recipient_phone" required placeholder="No. HP (cth: 08123456789)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
        <input v-model="smsForm.message" required placeholder="Isi pesan SMS..." class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-7" />
        <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E] sm:col-span-2">
          <Send class="h-3.5 w-3.5" />
          Kirim
        </button>
      </form>

      <ul class="space-y-1.5 text-xs">
        <li v-for="s in smsPager.paginatedItems.value" :key="s.id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
          <div>
            <p class="font-medium">{{ s.recipient_phone }} • {{ s.category }}</p>
            <p class="text-slate-600 dark:text-slate-300">{{ s.message }}</p>
          </div>
          <StatusBadge :variant="s.status === 'SENT' ? 'success' : 'warning'" :label="s.status" />
        </li>
      </ul>
      <PaginationBar
        :page="smsPager.page.value"
        :per-page="smsPager.perPage"
        :total="smsPager.total.value"
        :total-pages="smsPager.totalPages.value"
        @update:page="smsPager.page.value = $event"
      />
    </section>
  </div>
</template>
