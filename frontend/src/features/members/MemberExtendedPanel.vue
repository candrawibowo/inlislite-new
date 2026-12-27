<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { task2Service } from '@/services/task2Service'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const feedback = ref('')

const guestsQuery = useQuery({ queryKey: ['member-guests'], queryFn: () => task2Service.listGuests() })
const donationsQuery = useQuery({ queryKey: ['member-donations'], queryFn: () => task2Service.listDonations() })
const guestItems = computed(() => guestsQuery.data.value?.data ?? [])
const donationItems = computed(() => donationsQuery.data.value?.data ?? [])
const guestPager = useClientPagination(guestItems, 6)
const donationPager = useClientPagination(donationItems, 6)

const guestForm = ref({ member_no: '', visitor_name: '', purpose: 'Membaca / Riset' })
const addGuestMutation = useMutation({
  mutationFn: () =>
    task2Service.createGuest({
      member_no: guestForm.value.member_no.trim() || undefined,
      visitor_name: guestForm.value.visitor_name.trim() || undefined,
      purpose: guestForm.value.purpose.trim() || undefined,
    }),
  onSuccess: (res) => {
    guestForm.value = { member_no: '', visitor_name: '', purpose: 'Membaca / Riset' }
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['member-guests'] })
  },
})

const donationForm = ref({ donor_name: '', item_title: '', quantity: 1 })
const addDonationMutation = useMutation({
  mutationFn: () => task2Service.createDonation(donationForm.value),
  onSuccess: (res) => {
    donationForm.value = { donor_name: '', item_title: '', quantity: 1 }
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['member-donations'] })
  },
})

const csvText = ref('fullname,identity_no,email,phone\n')
const importMutation = useMutation({
  mutationFn: () => task2Service.importMembersCsv(csvText.value),
  onSuccess: (res) => {
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['members'] })
  },
})

const selectedMemberExcel = ref<File | null>(null)
const memberExcelInputRef = ref<HTMLInputElement | null>(null)
const importMemberExcelMutation = useMutation({
  mutationFn: () => {
    if (!selectedMemberExcel.value) throw new Error('Pilih file Excel terlebih dahulu.')
    return task2Service.importMembersExcel(selectedMemberExcel.value)
  },
  onSuccess: (res) => {
    feedback.value = res.message
    selectedMemberExcel.value = null
    if (memberExcelInputRef.value) memberExcelInputRef.value.value = ''
    queryClient.invalidateQueries({ queryKey: ['members'] })
  },
})

function onMemberExcelSelected(e: Event) {
  const input = e.target as HTMLInputElement
  selectedMemberExcel.value = input.files?.[0] ?? null
}
</script>

<template>
  <div class="space-y-6">
    <div v-if="feedback" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
      {{ feedback }}
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- Daftar Pengunjung -->
      <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-base font-semibold">Buku Tamu / Daftar Pengunjung</h2>
        <form class="grid gap-2 sm:grid-cols-3" @submit.prevent="addGuestMutation.mutate()">
          <input v-model="guestForm.member_no" placeholder="No. Anggota (opsional)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950" />
          <input v-model="guestForm.visitor_name" placeholder="Nama Pengunjung" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950" />
          <button type="submit" class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E]">Catat Kunjungan</button>
        </form>
        <ul class="space-y-1.5 text-xs">
          <li v-for="g in guestPager.paginatedItems.value" :key="g.id" class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
            <div>
              <p class="font-medium">{{ g.visitor_name }}</p>
              <p class="text-slate-500">{{ g.purpose }} • {{ g.visited_at }}</p>
            </div>
            <StatusBadge :variant="g.visitor_type === 'ANGGOTA' ? 'primary' : 'neutral'" :label="g.visitor_type" />
          </li>
        </ul>
        <PaginationBar
          :page="guestPager.page.value"
          :per-page="guestPager.perPage"
          :total="guestPager.total.value"
          :total-pages="guestPager.totalPages.value"
          @update:page="guestPager.page.value = $event"
        />
      </section>

      <!-- Sumbangan Anggota -->
      <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-base font-semibold">Sumbangan Anggota &amp; Koleksi</h2>
        <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="addDonationMutation.mutate()">
          <input v-model="donationForm.donor_name" required placeholder="Nama Penyumbang" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-4" />
          <input v-model="donationForm.item_title" required placeholder="Judul Koleksi" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-5" />
          <button type="submit" class="rounded-lg bg-[#008037] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E] sm:col-span-3">Simpan</button>
        </form>
        <ul class="space-y-1.5 text-xs">
          <li v-for="d in donationPager.paginatedItems.value" :key="d.id" class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
            <div>
              <p class="font-medium">{{ d.item_title }} ({{ d.quantity }} eks)</p>
              <p class="text-slate-500">Oleh: {{ d.donor_name }} • {{ d.donated_at }}</p>
            </div>
          </li>
        </ul>
        <PaginationBar
          :page="donationPager.page.value"
          :per-page="donationPager.perPage"
          :total="donationPager.total.value"
          :total-pages="donationPager.totalPages.value"
          @update:page="donationPager.page.value = $event"
        />
      </section>
    </div>

    <!-- Import Excel Resmi Format INLISLite v3 & Export Anggota -->
    <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-semibold">Import &amp; Export Anggota (Excel Format INLISLite v3)</h2>
          <p class="text-xs text-slate-500">
            Format kolom resmi: <code>NO ANGGOTA</code>, <code>NAMA</code>, <code>NO. IDENTITAS</code>, <code>NO. HP</code>, <code>EMAIL</code>, <code>TANGGAL PENDAFTARAN</code>, <code>TANGGAL AKHIR BERLAKU</code>.
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
            @click="task2Service.downloadMemberExcelTemplate()"
          >
            Unduh Template Excel
          </button>
          <button
            type="button"
            class="rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-3 py-1.5 text-xs font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:border-blue-900/50 dark:bg-blue-950/40 dark:text-emerald-300"
            @click="task2Service.exportMembers()"
          >
            Export Excel Anggota
          </button>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <input
          ref="memberExcelInputRef"
          type="file"
          accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
          class="text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-300 dark:file:bg-slate-800 dark:file:text-slate-200"
          @change="onMemberExcelSelected"
        />
        <button
          type="button"
          :disabled="!selectedMemberExcel || importMemberExcelMutation.isPending.value"
          class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          @click="importMemberExcelMutation.mutate()"
        >
          {{ importMemberExcelMutation.isPending.value ? 'Mengimpor...' : 'Proses Import Excel' }}
        </button>
      </div>
    </section>

    <!-- Import CSV Massal -->
    <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <h2 class="text-base font-semibold">Import Massal Anggota (CSV)</h2>
      <p class="text-xs text-slate-500">Format: <code>fullname,identity_no,email,phone</code> (satu baris per anggota).</p>
      <textarea v-model="csvText" rows="4" class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs dark:border-slate-700 dark:bg-slate-950" />
      <button type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-medium text-white hover:bg-emerald-700" @click="importMutation.mutate()">
        Jalankan Import CSV
      </button>
    </section>
  </div>
</template>
