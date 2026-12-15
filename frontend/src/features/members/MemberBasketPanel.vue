<script setup lang="ts">
import { ref } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { CalendarPlus, Printer, ShieldCheck, ShieldOff, Trash2 } from 'lucide-vue-next'
import { useMemberBasket } from '@/composables/useMemberBasket'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { useToast } from '@/composables/useToast'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'

const queryClient = useQueryClient()
const toast = useToast()
const { basketList, removeFromBasket, clearBasket } = useMemberBasket()
const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)

const batchMutation = useMutation({
  mutationFn: (action: 'activate' | 'suspend' | 'extend') =>
    memberService.batchAction({
      action,
      member_ids: basketList.value.map((m) => m.id),
      extend_months: 12,
    }),
  onSuccess: (res) => {
    toast.success('Aksi massal selesai', res.message)
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
  },
})

async function printCard(id: number): Promise<void> {
  const res = await adminMediaService.getMemberCardPrint(id)
  printDialog.value?.open('member-card', 'Cetak Kartu Anggota', res.data)
}
</script>

<template>
  <div class="space-y-4">
    <!-- Toolbar Aksi Massal Keranjang Anggota -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div class="text-xs text-slate-600 dark:text-slate-300">
        Terdapat <strong class="text-slate-900 dark:text-white">{{ basketList.length }}</strong> anggota di keranjang.
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="basketList.length === 0 || batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
          @click="batchMutation.mutate('activate')"
        >
          <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Aktivasi Massal</span>
        </button>

        <button
          type="button"
          :disabled="basketList.length === 0 || batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
          @click="batchMutation.mutate('extend')"
        >
          <CalendarPlus class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Perpanjang +12 Bln</span>
        </button>

        <button
          type="button"
          :disabled="basketList.length === 0 || batchMutation.isPending.value"
          class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-50 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-300"
          @click="batchMutation.mutate('suspend')"
        >
          <ShieldOff class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Suspend Massal</span>
        </button>

        <button
          type="button"
          :disabled="basketList.length === 0"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:text-slate-200"
          @click="clearBasket"
        >
          <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
          <span>Kosongkan</span>
        </button>
      </div>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th class="px-4 py-3 font-medium">No. Anggota</th>
              <th class="px-4 py-3 font-medium">Nama Lengkap</th>
              <th class="px-4 py-3 font-medium">No. Identitas</th>
              <th class="px-4 py-3 font-medium">Berlaku Hingga</th>
              <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-if="basketList.length === 0">
              <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                Keranjang anggota kosong. Tambahkan anggota dari menu Daftar Anggota.
              </td>
            </tr>
            <tr v-for="m in basketList" :key="m.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
              <td class="px-4 py-3 font-mono font-semibold text-slate-900 dark:text-white">{{ m.member_no }}</td>
              <td class="px-4 py-3 font-medium">{{ m.fullname }}</td>
              <td class="px-4 py-3 font-mono text-slate-500">{{ m.identity_no ?? '-' }}</td>
              <td class="px-4 py-3 font-mono">{{ m.end_date ?? '-' }}</td>
              <td class="px-4 py-3 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200"
                    @click="printCard(m.id)"
                  >
                    <Printer class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Kartu</span>
                  </button>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400"
                    @click="removeFromBasket(m.id)"
                  >
                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Keluarkan</span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
