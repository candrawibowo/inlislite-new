<script setup lang="ts">
import { ref } from 'vue'
import StatusBadge from '@/components/StatusBadge.vue'
import type { MemberEligibility } from '@/types/api'

defineProps<{
  eligibility: MemberEligibility
}>()

const activeTab = ref<'detail' | 'locations' | 'categories' | 'history'>('detail')
</script>

<template>
  <div class="space-y-4">
    <!-- 4 Tab Informasi Anggota INLISLite 3 -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap border-b border-slate-200 bg-slate-50/70 px-3 pt-2 dark:border-slate-800 dark:bg-slate-800/40">
        <button
          type="button"
          class="border-b-2 px-3 py-2 text-xs font-semibold transition"
          :class="activeTab === 'detail' ? 'border-[#2563EB] text-[#2563EB]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'"
          @click="activeTab = 'detail'"
        >
          Detail Anggota
        </button>
        <button
          type="button"
          class="border-b-2 px-3 py-2 text-xs font-semibold transition"
          :class="activeTab === 'locations' ? 'border-[#2563EB] text-[#2563EB]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'"
          @click="activeTab = 'locations'"
        >
          Lokasi Anggota
        </button>
        <button
          type="button"
          class="border-b-2 px-3 py-2 text-xs font-semibold transition"
          :class="activeTab === 'categories' ? 'border-[#2563EB] text-[#2563EB]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'"
          @click="activeTab = 'categories'"
        >
          Kategori Koleksi
        </button>
        <button
          type="button"
          class="border-b-2 px-3 py-2 text-xs font-semibold transition"
          :class="activeTab === 'history' ? 'border-[#2563EB] text-[#2563EB]' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'"
          @click="activeTab = 'history'"
        >
          Histori Peminjaman
        </button>
      </div>

      <!-- Tab 1: Detail Anggota -->
      <div v-show="activeTab === 'detail'" class="p-4 text-xs">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
          <div><dt class="text-slate-400">No. Anggota</dt><dd class="font-mono font-semibold">{{ eligibility.member.member_no }}</dd></div>
          <div><dt class="text-slate-400">Nama Lengkap</dt><dd class="font-semibold">{{ eligibility.member.fullname }}</dd></div>
          <div><dt class="text-slate-400">No. Identitas</dt><dd class="font-mono">{{ eligibility.member.identity_no || '-' }}</dd></div>
          <div>
            <dt class="text-slate-400">Jenis Anggota</dt>
            <dd>
              {{ eligibility.member.jenis_anggota_label || 'Umum' }}
              <span v-if="eligibility.member.loan_duration_days" class="ml-1 text-[11px] text-slate-500">
                (batas pinjam {{ eligibility.member.loan_duration_days }} hari)
              </span>
            </dd>
          </div>
          <div><dt class="text-slate-400">Telepon / Email</dt><dd>{{ eligibility.member.phone || '-' }} • {{ eligibility.member.email || '-' }}</dd></div>
          <div><dt class="text-slate-400">Masa Berlaku Anggota</dt><dd class="font-mono">{{ eligibility.member.end_date || '-' }}</dd></div>
          <div>
            <dt class="text-slate-400">Sisa Kuota Pinjam</dt>
            <dd class="font-semibold text-[#2563EB]">{{ eligibility.member.remaining_quota }} / {{ eligibility.member.max_quota }} koleksi</dd>
          </div>
          <div>
            <dt class="text-slate-400">Status</dt>
            <dd><StatusBadge :variant="eligibility.eligible ? 'success' : 'danger'" :label="eligibility.member.status_label" /></dd>
          </div>
        </dl>
      </div>

      <!-- Tab 2: Lokasi Anggota -->
      <div v-show="activeTab === 'locations'" class="p-4">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-3 py-2">#</th>
              <th class="px-3 py-2">Code</th>
              <th class="px-3 py-2">Name</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(loc, idx) in eligibility.member.loan_locations ?? []" :key="loc">
              <td class="px-3 py-2">{{ idx + 1 }}</td>
              <td class="px-3 py-2 font-mono">LOC-0{{ idx + 1 }}</td>
              <td class="px-3 py-2">{{ loc }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Tab 3: Kategori Koleksi -->
      <div v-show="activeTab === 'categories'" class="p-4">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-3 py-2">#</th>
              <th class="px-3 py-2">Code</th>
              <th class="px-3 py-2">Name</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="(cat, idx) in eligibility.member.loan_collection_types ?? []" :key="cat">
              <td class="px-3 py-2">{{ idx + 1 }}</td>
              <td class="px-3 py-2 font-mono">CAT-0{{ idx + 1 }}</td>
              <td class="px-3 py-2">{{ cat }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Tab 4: Histori Peminjaman (10 Terakhir) -->
      <div v-show="activeTab === 'history'" class="overflow-x-auto p-4">
        <p class="mb-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
          Daftar Koleksi Pernah di Pinjam (10 Terakhir)
        </p>
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-3 py-2">#</th>
              <th class="px-3 py-2">Nomor Barcode</th>
              <th class="px-3 py-2">Judul</th>
              <th class="px-3 py-2">Kelas</th>
              <th class="px-3 py-2">Tgl. Pinjam</th>
              <th class="px-3 py-2">Tgl. Dikembalikan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="!eligibility.loan_history || eligibility.loan_history.length === 0">
              <td colspan="6" class="px-3 py-4 text-center text-slate-500">Belum ada histori pengembalian.</td>
            </tr>
            <tr v-for="(h, idx) in eligibility.loan_history ?? []" :key="h.id">
              <td class="px-3 py-2">{{ idx + 1 }}</td>
              <td class="px-3 py-2 font-mono">{{ h.barcode ?? '-' }}</td>
              <td class="px-3 py-2">{{ h.title ?? '-' }}</td>
              <td class="px-3 py-2 font-mono">{{ h.call_number ?? '-' }}</td>
              <td class="px-3 py-2 font-mono">{{ h.loan_date ?? '-' }}</td>
              <td class="px-3 py-2 font-mono">{{ h.actual_return ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Tabel Koleksi Yang Masih Dipinjam -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold uppercase tracking-wide text-slate-700 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-200">
        Koleksi Yang Masih Dipinjam ({{ eligibility.active_loans.length }})
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50/70 uppercase text-slate-500 dark:bg-slate-800/40">
            <tr>
              <th class="px-3 py-2">#</th>
              <th class="px-3 py-2">No. Transaksi</th>
              <th class="px-3 py-2">Nomor Barcode</th>
              <th class="px-3 py-2">Judul</th>
              <th class="px-3 py-2">Pengarang</th>
              <th class="px-3 py-2">Penerbit</th>
              <th class="px-3 py-2">Tgl. Pinjam</th>
              <th class="px-3 py-2">Jatuh Tempo</th>
              <th class="px-3 py-2">Terlambat</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="eligibility.active_loans.length === 0">
              <td colspan="9" class="px-3 py-4 text-center text-slate-500">Tidak ada koleksi yang sedang dipinjam.</td>
            </tr>
            <tr v-for="(loan, idx) in eligibility.active_loans" :key="loan.loan_item_id">
              <td class="px-3 py-2">{{ idx + 1 }}</td>
              <td class="px-3 py-2 font-mono">{{ loan.loan_id }}</td>
              <td class="px-3 py-2 font-mono">{{ loan.barcode ?? '-' }}</td>
              <td class="px-3 py-2 font-medium">{{ loan.title ?? '-' }}</td>
              <td class="px-3 py-2">{{ loan.author ?? '-' }}</td>
              <td class="px-3 py-2">{{ loan.publisher ?? '-' }}</td>
              <td class="px-3 py-2 font-mono">{{ loan.loan_date ?? '-' }}</td>
              <td class="px-3 py-2 font-mono">{{ loan.due_date ?? '-' }}</td>
              <td class="px-3 py-2 tabular-nums">
                <span :class="(loan.late_days ?? 0) > 0 ? 'font-semibold text-rose-600' : 'text-slate-500'">
                  {{ loan.late_days ?? 0 }} hari
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
