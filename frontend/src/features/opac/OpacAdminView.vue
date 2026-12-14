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
const activeTab = computed<'published' | 'history'>(() => (route.query.tab === 'history' ? 'history' : 'published'))
const publishedPage = ref(1)
const copiedOai = ref(false)

const oaiEndpointUrl = computed(() => {
  const apiBase = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v2').replace(/\/api\/v2\/?$/, '')
  return `${apiBase}/oai`
})

async function copyOaiUrl(): Promise<void> {
  try {
    await navigator.clipboard.writeText(oaiEndpointUrl.value)
    copiedOai.value = true
    window.setTimeout(() => {
      copiedOai.value = false
    }, 2000)
  } catch {
    // Ignore clipboard error
  }
}

const publishedQuery = useQuery({
  queryKey: computed(() => ['opac-published-catalogs', publishedPage.value]),
  queryFn: () => catalogService.list({ workflow_status: 'SIAP_LAYAN', page: publishedPage.value }),
})

const historyQuery = useQuery({
  queryKey: ['opac-search-history'],
  queryFn: () => parity100Service.listSearchHistories('OPAC'),
})

const historyItems = computed(() => historyQuery.data.value?.data ?? [])
const historyPager = useClientPagination(historyItems, 10)
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold tracking-tight">OPAC (Online Public Access Catalog)</h1>
        <p class="mt-0.5 text-[13px] text-slate-500 dark:text-slate-400">
          Pantau katalog yang tayang ke publik serta riwayat pencarian pemustaka (Sederhana, Lanjut, Browse).
        </p>
      </div>
      <RouterLink
        to="/backoffice/catalogs"
        class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
      >
        Kelola di Katalog
      </RouterLink>
    </div>

    <!-- Endpoint OAI-PMH 2.0 untuk Indonesia OneSearch (Perpusnas) -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200/80 bg-blue-50/70 px-4 py-3 text-[13px] dark:border-blue-900/60 dark:bg-blue-950/30">
      <div class="min-w-0">
        <p class="font-medium text-slate-900 dark:text-white">
          OAI-PMH 2.0 Data Provider (Indonesia OneSearch / Perpusnas)
        </p>
        <p class="mt-0.5 truncate font-mono text-xs text-slate-600 dark:text-slate-300">
          {{ oaiEndpointUrl }}?verb=Identify
        </p>
      </div>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-medium text-[#2563EB] transition hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-400"
          @click="copyOaiUrl"
        >
          {{ copiedOai ? 'Tersalin' : 'Salin URL OAI' }}
        </button>
        <a
          :href="`${oaiEndpointUrl}?verb=Identify`"
          target="_blank"
          rel="noopener noreferrer"
          class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#1D4ED8]"
        >
          Uji Identify
        </a>
      </div>
    </div>

    <section
      v-if="activeTab === 'published'"
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <div tabindex="0" role="region" aria-label="Koleksi Tayang OPAC" class="table-region">
        <table class="text-left text-[13px]">
          <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/70">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">BIBID &amp; Judul</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Subjek / Call Number</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Eksemplar</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="c in publishedQuery.data.value?.data ?? []" :key="c.id">
              <td class="px-4 py-2.5">
                <p class="font-medium">{{ c.title }}</p>
                <p class="text-xs text-slate-500"><code>{{ c.bibid }}</code> • {{ c.author ?? '-' }}</p>
              </td>
              <td class="px-4 py-2.5">
                <p>{{ c.subject ?? '-' }}</p>
                <p class="font-mono text-xs text-slate-500">{{ c.call_number ?? '-' }}</p>
              </td>
              <td class="px-4 py-2.5 tabular-nums">{{ c.collections_count }} eks</td>
              <td class="px-4 py-2.5">
                <StatusBadge variant="success" label="Tayang OPAC" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="publishedQuery.data.value"
        :page="publishedPage"
        :per-page="publishedQuery.data.value.meta.per_page"
        :total="publishedQuery.data.value.meta.total"
        :total-pages="publishedQuery.data.value.meta.total_pages"
        @update:page="publishedPage = $event"
      />
    </section>

    <section
      v-else
      class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    >
      <div tabindex="0" role="region" aria-label="Riwayat Pencarian OPAC" class="table-region">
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
