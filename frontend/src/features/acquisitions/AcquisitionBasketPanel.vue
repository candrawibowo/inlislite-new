<script setup lang="ts">
import { computed } from 'vue'
import { ShoppingBasket, Trash2 } from 'lucide-vue-next'
import StatusBadge from '@/components/StatusBadge.vue'
import type { CollectionInventoryItem } from '@/types/api'

const props = defineProps<{
  items: CollectionInventoryItem[]
}>()

const emit = defineEmits<{
  remove: [id: number]
  clear: []
}>()

const count = computed(() => props.items.length)
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="flex items-center gap-2 text-base font-bold">
          <ShoppingBasket class="h-4 w-4 text-[#2563EB]" />
          Keranjang Koleksi ({{ count }})
        </h2>
        <p class="text-xs text-slate-500">Kumpulan eksemplar terpilih dari Daftar Koleksi untuk tindak lanjut cetak atau mutasi.</p>
      </div>
      <button
        v-if="count > 0"
        type="button"
        class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
        @click="emit('clear')"
      >
        <Trash2 class="h-3.5 w-3.5" />
        Kosongkan Keranjang
      </button>
    </div>

    <div tabindex="0" role="region" aria-label="Tabel Keranjang Koleksi" class="table-region">
      <table class="text-left text-xs">
        <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
          <tr>
            <th scope="col" class="px-3 py-2.5">No Barcode</th>
            <th scope="col" class="px-3 py-2.5">Nomor Induk</th>
            <th scope="col" class="px-3 py-2.5">Data Bibliografis</th>
            <th scope="col" class="px-3 py-2.5">Lokasi Ruang</th>
            <th scope="col" class="px-3 py-2.5">Ketersediaan</th>
            <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <tr v-for="item in props.items" :key="item.id">
            <td class="px-3 py-2.5 font-mono font-semibold text-[#2563EB]">
              <RouterLink :to="`/backoffice/acquisitions/collections/${item.id}`" class="hover:underline">{{ item.barcode }}</RouterLink>
            </td>
            <td class="px-3 py-2.5 font-mono">{{ item.no_induk }}</td>
            <td class="px-3 py-2.5">
              <p class="font-medium">{{ item.title }}</p>
              <p class="text-[11px] text-slate-500">{{ item.author ?? '-' }}</p>
            </td>
            <td class="px-3 py-2.5">{{ item.location_name ?? '-' }}</td>
            <td class="px-3 py-2.5">
              <StatusBadge :variant="item.status_id === 1 ? 'success' : 'warning'" :label="item.status_label" />
            </td>
            <td class="px-3 py-2.5 text-right">
              <button
                type="button"
                class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                @click="emit('remove', item.id)"
              >
                Keluarkan
              </button>
            </td>
          </tr>
          <tr v-if="count === 0">
            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
              Keranjang Koleksi masih kosong. Tambahkan koleksi dari menu Daftar Koleksi.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
