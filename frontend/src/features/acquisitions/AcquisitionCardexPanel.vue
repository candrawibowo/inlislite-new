<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { ChevronDown, ChevronRight, Newspaper, Search } from 'lucide-vue-next'
import { task2Service } from '@/services/task2Service'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'

const search = ref('')
const page = ref(1)
const perPage = ref(10)

const expandedCatalogs = ref<Record<number, boolean>>({})
const expandedEditions = ref<Record<string, boolean>>({})

const treeQuery = useQuery({
  queryKey: computed(() => ['acquisition-cardex-tree', { page: page.value, per_page: perPage.value, search: search.value }]),
  queryFn: () =>
    task2Service.listCardexTree({
      page: page.value,
      per_page: perPage.value,
      search: search.value.trim() || undefined,
    }),
})

const catalogs = computed(() => treeQuery.data.value?.data ?? [])
const meta = computed(
  () => treeQuery.data.value?.meta ?? { page: 1, per_page: perPage.value, total: 0, total_pages: 1 },
)

function toggleCatalog(catalogId: number) {
  expandedCatalogs.value[catalogId] = !expandedCatalogs.value[catalogId]
}

function editionKey(catalogId: number, editionName: string): string {
  return `${catalogId}::${editionName}`
}

function toggleEdition(catalogId: number, editionName: string) {
  const key = editionKey(catalogId, editionName)
  expandedEditions.value[key] = !expandedEditions.value[key]
}

function formatPrice(currency: string, price: number | null): string {
  if (price === null || price === undefined) return '-'
  return `${currency} ${Number(price).toLocaleString('id-ID')}`
}
</script>

<template>
  <div class="space-y-4">
    <!-- Toolbar -->
    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
      <div class="relative w-full sm:max-w-lg sm:flex-1">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="search"
          type="search"
          placeholder="Cari BIBID, judul, pengarang, penerbit, ISSN, barcode, atau edisi serial..."
          aria-label="Cari kardeks terbitan berkala"
          class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
          @input="page = 1"
        />
      </div>
    </div>

    <!-- 3-Level Nested Table (Sesuai INLISLite 3 kardeks-terbitan-berkala/index) -->
    <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3 dark:border-slate-800">
        <div>
          <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
            <Newspaper class="h-4 w-4 text-[#008037]" />
            Kardeks Terbitan Berkala
          </h2>
          <p class="text-[11px] text-slate-500">
            Klik tanda panah untuk membuka <strong>Edisi Serial</strong> (Level 2) hingga <strong>Eksemplar Fisik</strong> (Level 3).
          </p>
        </div>
      </div>

      <div v-if="treeQuery.isLoading.value" class="p-8 text-center text-xs text-slate-500">
        Memuat data kardeks terbitan berkala...
      </div>

      <div v-else tabindex="0" role="region" aria-label="Tabel Kardeks Terbitan Berkala" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
            <tr>
              <th scope="col" class="w-10 px-3 py-3"></th>
              <th scope="col" class="px-3 py-3 font-semibold">#</th>
              <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">BIBID</th>
              <th scope="col" class="px-3 py-3 font-semibold">Judul</th>
              <th scope="col" class="px-3 py-3 font-semibold">Pengarang</th>
              <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Tempat Terbit</th>
              <th scope="col" class="px-3 py-3 font-semibold">Penerbit</th>
              <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">Tahun Terbit</th>
              <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Jumlah Edisi Serial</th>
              <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Eksemplar</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <template v-for="(cat, catIdx) in catalogs" :key="cat.id">
              <!-- LEVEL 1: KATALOG SERIAL -->
              <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-3 py-2.5">
                  <button
                    type="button"
                    :aria-expanded="Boolean(expandedCatalogs[cat.id])"
                    :aria-label="`Tampilkan edisi serial ${cat.title}`"
                    class="rounded p-1 text-slate-500 hover:bg-slate-200/70 hover:text-[#008037] dark:hover:bg-slate-700"
                    @click="toggleCatalog(cat.id)"
                  >
                    <ChevronDown v-if="expandedCatalogs[cat.id]" class="h-4 w-4" />
                    <ChevronRight v-else class="h-4 w-4" />
                  </button>
                </td>
                <td class="px-3 py-2.5 tabular-nums text-slate-500">
                  {{ (meta.page - 1) * meta.per_page + catIdx + 1 }}
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#008037]">
                  {{ cat.bibid }}
                </td>
                <td class="min-w-52 px-3 py-2.5 font-semibold text-slate-900 dark:text-slate-100">
                  {{ cat.title }}
                </td>
                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ cat.author ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ cat.publish_location ?? '-' }}</td>
                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ cat.publisher ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ cat.publish_year ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                  <StatusBadge variant="neutral" :label="`${cat.editions_count} edisi`" />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                  <StatusBadge variant="primary" :label="`${cat.copies_count} eks`" />
                </td>
              </tr>

              <!-- LEVEL 2: EDISI SERIAL -->
              <tr v-if="expandedCatalogs[cat.id]" class="bg-slate-50/70 dark:bg-slate-950/60">
                <td colspan="10" class="px-6 py-3">
                  <div v-if="cat.editions.length === 0" class="rounded-lg border border-dashed border-slate-300 px-4 py-4 text-center text-xs text-slate-400 dark:border-slate-700">
                    Belum ada eksemplar/edisi serial tercatat untuk katalog ini.
                  </div>
                  <div v-else class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <table class="w-full text-left text-xs">
                      <thead class="bg-[#E6F4EC]/60 text-[11px] uppercase text-slate-600 dark:bg-blue-950/30 dark:text-slate-300">
                        <tr>
                          <th class="w-10 px-3 py-2"></th>
                          <th class="px-3 py-2 font-semibold">#</th>
                          <th class="px-3 py-2 font-semibold">Edisi Serial</th>
                          <th class="whitespace-nowrap px-3 py-2 font-semibold">Tgl Terbit Edisi Serial</th>
                          <th class="whitespace-nowrap px-3 py-2 text-right font-semibold">Eksemplar</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template v-for="(ed, edIdx) in cat.editions" :key="editionKey(cat.id, ed.serial_edition)">
                          <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-2">
                              <button
                                type="button"
                                :aria-expanded="Boolean(expandedEditions[editionKey(cat.id, ed.serial_edition)])"
                                class="rounded p-0.5 text-slate-500 hover:bg-slate-200/70 hover:text-[#008037] dark:hover:bg-slate-700"
                                @click="toggleEdition(cat.id, ed.serial_edition)"
                              >
                                <ChevronDown v-if="expandedEditions[editionKey(cat.id, ed.serial_edition)]" class="h-3.5 w-3.5" />
                                <ChevronRight v-else class="h-3.5 w-3.5" />
                              </button>
                            </td>
                            <td class="px-3 py-2 tabular-nums text-slate-500">{{ edIdx + 1 }}</td>
                            <td class="px-3 py-2 font-medium text-slate-900 dark:text-slate-100">{{ ed.serial_edition }}</td>
                            <td class="whitespace-nowrap px-3 py-2 tabular-nums">{{ ed.serial_publish_date ?? '-' }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums font-semibold">{{ ed.eksemplar }}</td>
                          </tr>

                          <!-- LEVEL 3: EKSEMPLAR FISIK -->
                          <tr v-if="expandedEditions[editionKey(cat.id, ed.serial_edition)]" class="bg-slate-50/80 dark:bg-slate-950/60">
                            <td colspan="5" class="px-5 py-2.5">
                              <div class="overflow-x-auto rounded-md border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <table class="w-full text-left text-[11px]">
                                  <thead class="bg-slate-100 uppercase text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                    <tr>
                                      <th class="px-2.5 py-1.5 font-semibold">#</th>
                                      <th class="whitespace-nowrap px-2.5 py-1.5 font-semibold">Nomor Barcode</th>
                                      <th class="whitespace-nowrap px-2.5 py-1.5 font-semibold">No. Induk</th>
                                      <th class="px-2.5 py-1.5 font-semibold">Sumber</th>
                                      <th class="px-2.5 py-1.5 font-semibold">Bentuk Fisik</th>
                                      <th class="px-2.5 py-1.5 font-semibold">Kategori</th>
                                      <th class="whitespace-nowrap px-2.5 py-1.5 text-right font-semibold">Harga</th>
                                      <th class="whitespace-nowrap px-2.5 py-1.5 font-semibold">Tanggal Pengadaan</th>
                                    </tr>
                                  </thead>
                                  <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <tr v-for="(copy, copyIdx) in ed.copies" :key="copy.id">
                                      <td class="px-2.5 py-1.5 tabular-nums text-slate-500">{{ copyIdx + 1 }}</td>
                                      <td class="whitespace-nowrap px-2.5 py-1.5 font-mono font-semibold text-[#008037]">
                                        <RouterLink :to="{ name: 'collection-detail', params: { id: copy.id } }" class="hover:underline">
                                          {{ copy.barcode }}
                                        </RouterLink>
                                      </td>
                                      <td class="whitespace-nowrap px-2.5 py-1.5 font-mono">{{ copy.no_induk ?? '-' }}</td>
                                      <td class="px-2.5 py-1.5">{{ copy.source_name ?? '-' }}</td>
                                      <td class="px-2.5 py-1.5">{{ copy.media_name ?? '-' }}</td>
                                      <td class="px-2.5 py-1.5">{{ copy.category_name ?? '-' }}</td>
                                      <td class="whitespace-nowrap px-2.5 py-1.5 text-right tabular-nums">{{ formatPrice(copy.currency, copy.price) }}</td>
                                      <td class="whitespace-nowrap px-2.5 py-1.5 tabular-nums">{{ copy.tanggal_pengadaan ?? '-' }}</td>
                                    </tr>
                                  </tbody>
                                </table>
                              </div>
                            </td>
                          </tr>
                        </template>
                      </tbody>
                    </table>
                  </div>
                </td>
              </tr>
            </template>

            <tr v-if="!treeQuery.isLoading.value && catalogs.length === 0">
              <td colspan="10" class="px-4 py-8 text-center text-slate-400">
                Belum ada katalog <strong>Terbitan Berkala</strong>. Tambahkan koleksi dengan Jenis Bahan <em>Terbitan Berkala</em> melalui menu <strong>Entri Koleksi</strong>.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="flex flex-col gap-2 border-t border-slate-200 px-4 py-2 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
          <label for="cardex-per-page">Tampilkan</label>
          <select
            id="cardex-per-page"
            v-model.number="perPage"
            class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs font-medium text-slate-700 outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            @change="page = 1"
          >
            <option :value="10">10 / hal</option>
            <option :value="25">25 / hal</option>
            <option :value="50">50 / hal</option>
          </select>
        </div>

        <PaginationBar
          class="border-t-0 px-0 py-0"
          :page="meta.page"
          :per-page="meta.per_page"
          :total="meta.total"
          :total-pages="meta.total_pages"
          @update:page="page = $event"
        />
      </div>
    </section>
  </div>
</template>
