<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import { catalogService } from '@/services/catalogService'
import { parity100Service } from '@/services/parity100Service'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const route = useRoute()
const activeTab = computed<'digital' | 'history'>(() => (route.query.tab === 'history' ? 'history' : 'digital'))

const digitalPage = ref(1)
const catalogsQuery = useQuery({
  queryKey: ['lkd-catalogs', digitalPage],
  queryFn: () => catalogService.list({ page: digitalPage.value, has_digital: true }),
})

const digitalCatalogs = computed(() => catalogsQuery.data.value?.data ?? [])
const digitalMeta = computed(() => catalogsQuery.data.value?.meta ?? { page: 1, per_page: 10, total: 0, total_pages: 1 })

const historyQuery = useQuery({
  queryKey: ['lkd-search-history'],
  queryFn: () => parity100Service.listSearchHistories('LKD'),
})
const historyItems = computed(() => historyQuery.data.value?.data ?? [])
const historyPager = useClientPagination(historyItems, 10)
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold tracking-tight">Layanan Koleksi Digital (LKD)</h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          Daftar judul yang memiliki konten digital (PDF/EPUB/Audio/Video) beserta riwayat akses LKD.
        </p>
      </div>
      <RouterLink
        to="/backoffice/catalogs"
        class="rounded-lg bg-[#2563EB] px-3.5 py-2 text-[13px] font-medium text-white hover:bg-[#1D4ED8]"
      >
        Unggah Konten di Katalog
      </RouterLink>
    </div>

    <section
      v-if="activeTab === 'digital'"
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <div v-if="digitalCatalogs.length === 0" class="p-8 text-center text-[13px] text-slate-500">
        Belum ada katalog dengan file konten digital. Unggah file PDF/EPUB melalui menu Katalog → Edit MARC.
      </div>
      <div v-else tabindex="0" role="region" aria-label="Daftar Koleksi Digital" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">BIBID &amp; Judul</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Subjek</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Jumlah File Digital</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in digitalCatalogs" :key="c.id">
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ c.title }}</p>
                <p class="text-xs text-slate-500"><code>{{ c.bibid }}</code> • {{ c.author ?? '-' }}</p>
              </td>
              <td class="px-4 py-2.5">{{ c.subject ?? '-' }}</td>
              <td class="px-4 py-2.5 tabular-nums font-medium">{{ c.digital_files_count }} file</td>
              <td class="px-4 py-2.5">
                <StatusBadge :variant="c.is_opac ? 'success' : 'warning'" :label="c.is_opac ? 'Publik' : 'Draft'" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        :page="digitalMeta.page"
        :per-page="digitalMeta.per_page"
        :total="digitalMeta.total"
        :total-pages="digitalMeta.total_pages"
        @update:page="digitalPage = $event"
      />
    </section>

    <section
      v-else
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <div tabindex="0" role="region" aria-label="Riwayat Pencarian LKD" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">Waktu</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Mode</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Kata Kunci</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Hasil</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="h in historyPager.paginatedItems.value" :key="h.id">
              <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs">{{ h.searched_at }}</td>
              <td class="px-4 py-2.5"><StatusBadge variant="primary" :label="h.mode" /></td>
              <td class="px-4 py-2.5 font-medium">{{ h.query_text }}</td>
              <td class="px-4 py-2.5 tabular-nums">{{ h.result_count }} judul</td>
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
  </div>
</template>
