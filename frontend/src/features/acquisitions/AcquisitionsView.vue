<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Plus, Check, X, PackageCheck, Search, Loader2, Printer, ShoppingBasket } from 'lucide-vue-next'
import { acquisitionService } from '@/services/acquisitionService'
import { adminMediaService } from '@/services/adminMediaService'
import { task2Service } from '@/services/task2Service'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'
import CardexImportPanel from './CardexImportPanel.vue'
import CollectionCreateView from './CollectionCreateView.vue'
import AcquisitionSourcesPanel from './AcquisitionSourcesPanel.vue'
import AcquisitionBasketPanel from './AcquisitionBasketPanel.vue'
import AcquisitionQuarantinePanel from './AcquisitionQuarantinePanel.vue'
import AcquisitionShipmentsPanel from './AcquisitionShipmentsPanel.vue'
import type { CollectionInventoryItem } from '@/types/api'

type AcquisitionTab =
  | 'sources'
  | 'entry'
  | 'entry-rda'
  | 'inventory'
  | 'binding'
  | 'cardex'
  | 'proposals'
  | 'import'
  | 'basket'
  | 'quarantine'
  | 'shipments'

const route = useRoute()
const queryClient = useQueryClient()
const toast = useToast()

const activeTab = computed<AcquisitionTab>(() => {
  const t = String(route.query.tab ?? 'inventory')
  const valid: AcquisitionTab[] = [
    'sources',
    'entry',
    'entry-rda',
    'inventory',
    'binding',
    'cardex',
    'proposals',
    'import',
    'basket',
    'quarantine',
    'shipments',
  ]
  return valid.includes(t as AcquisitionTab) ? (t as AcquisitionTab) : 'inventory'
})

const basketItems = ref<CollectionInventoryItem[]>(
  JSON.parse(localStorage.getItem('inislite_collection_basket') ?? '[]') as CollectionInventoryItem[],
)

function saveBasket() {
  localStorage.setItem('inislite_collection_basket', JSON.stringify(basketItems.value))
}

function toggleBasketItem(item: CollectionInventoryItem) {
  const idx = basketItems.value.findIndex((b) => b.id === item.id)
  if (idx >= 0) {
    basketItems.value.splice(idx, 1)
    toast.info('Dikeluarkan dari Keranjang', `${item.barcode} dihapus dari Keranjang Koleksi.`)
  } else {
    basketItems.value.push(item)
    toast.success('Ditambahkan ke Keranjang', `${item.barcode} masuk ke Keranjang Koleksi.`)
  }
  saveBasket()
}

function isInBasket(id: number): boolean {
  return basketItems.value.some((b) => b.id === id)
}

// --- PROPOSALS ---
const proposalSearch = ref('')
const proposalStatus = ref('')
const proposalPage = ref(1)
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const proposalKey = computed(() => [
  'acquisition-proposals',
  { page: proposalPage.value, search: proposalSearch.value, status: proposalStatus.value },
])

const proposalsQuery = useQuery({
  queryKey: proposalKey,
  queryFn: () =>
    acquisitionService.listProposals({
      page: proposalPage.value,
      search: proposalSearch.value.trim() || undefined,
      status: proposalStatus.value || undefined,
    }),
})

// --- DAFTAR KOLEKSI ---
const invSearch = ref('')
const invPage = ref(1)
const invSort = ref('ID')
const invDir = ref<'asc' | 'desc'>('desc')
const invKey = computed(() => [
  'acquisition-collections',
  { page: invPage.value, search: invSearch.value, sort: invSort.value, dir: invDir.value },
])

function toggleCollectionSort(col: string) {
  if (invSort.value === col) {
    invDir.value = invDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    invSort.value = col
    invDir.value = 'asc'
  }
  invPage.value = 1
}

const inventoryQuery = useQuery({
  queryKey: invKey,
  queryFn: () =>
    acquisitionService.listCollections({
      page: invPage.value,
      search: invSearch.value.trim() || undefined,
      sort: invSort.value,
      dir: invDir.value,
    }),
})

// --- MODALS ---
const proposalDialog = ref<HTMLDialogElement | null>(null)
const proposalForm = ref({
  title: '',
  author: '',
  publisher: '',
  publish_year: '2026',
  isbn: '',
  copies_requested: 1,
  notes: '',
})

const createProposalMutation = useMutation({
  mutationFn: () =>
    acquisitionService.createProposal({
      title: proposalForm.value.title.trim(),
      author: proposalForm.value.author.trim() || undefined,
      publisher: proposalForm.value.publisher.trim() || undefined,
      publish_year: proposalForm.value.publish_year.trim() || undefined,
      isbn: proposalForm.value.isbn.trim() || undefined,
      copies_requested: proposalForm.value.copies_requested,
      notes: proposalForm.value.notes.trim() || undefined,
    }),
  onSuccess: () => {
    proposalDialog.value?.close()
    proposalForm.value = { title: '', author: '', publisher: '', publish_year: '2026', isbn: '', copies_requested: 1, notes: '' }
    feedback.value = { type: 'success', message: 'Usulan koleksi baru berhasil ditambahkan.' }
    queryClient.invalidateQueries({ queryKey: ['acquisition-proposals'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal membuat usulan.',
    }
  },
})

const actionProposalMutation = useMutation({
  mutationFn: (payload: { id: number; action: 'approve' | 'reject' | 'acquire'; copies?: number }) =>
    acquisitionService.updateProposal(payload.id, payload.action, payload.copies),
  onSuccess: (res, vars) => {
    if (vars.action === 'acquire') {
      const barcodes = res.data.barcodes?.join(', ') ?? '-'
      feedback.value = {
        type: 'success',
        message: `Usulan diterima ke Draft Akuisisi. Barcode dibuat: ${barcodes}`,
      }
      queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
      queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    } else {
      feedback.value = { type: 'success', message: 'Status usulan berhasil diperbarui.' }
    }
    queryClient.invalidateQueries({ queryKey: ['acquisition-proposals'] })
  },
  onError: (err) => {
    feedback.value = {
      type: 'error',
      message: err instanceof ApiClientError ? err.message : 'Gagal memproses usulan.',
    }
  },
})

const collectionDialog = ref<HTMLDialogElement | null>(null)
const collectionForm = ref({
  title: '',
  author: '',
  call_number: '',
  loan_duration_days: 7,
})

const createCollectionMutation = useMutation({
  mutationFn: () =>
    acquisitionService.createCollection({
      title: collectionForm.value.title.trim(),
      author: collectionForm.value.author.trim() || undefined,
      call_number: collectionForm.value.call_number.trim() || undefined,
      loan_duration_days: collectionForm.value.loan_duration_days,
    }),
  onSuccess: (res) => {
    collectionDialog.value?.close()
    collectionForm.value = { title: '', author: '', call_number: '', loan_duration_days: 7 }
    feedback.value = {
      type: 'success',
      message: `Eksemplar baru berhasil dicatat dengan barcode ${res.data.barcode}.`,
    }
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
  },
})

const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)

async function openPrintLabels() {
  const res = await adminMediaService.getCollectionLabelsPrint()
  printDialog.value?.open('labels', 'Cetak Label Punggung & Barcode Koleksi', res.data)
}

function proposalBadge(status: string) {
  if (status === 'ACQUIRED') return 'success'
  if (status === 'APPROVED') return 'primary'
  if (status === 'REJECTED') return 'danger'
  return 'warning'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Akuisisi &amp; Pengadaan</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Kelola usulan koleksi, penerimaan pengadaan, dan pencatatan nomor induk serta barcode eksemplar.
        </p>
      </div>

      <div class="flex gap-2">
        <button
          v-if="activeTab === 'proposals'"
          type="button"
          class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
          @click="proposalDialog?.showModal()"
        >
          <Plus class="h-4 w-4" />
          Buat Usulan
        </button>
        <button
          v-else-if="activeTab === 'inventory'"
          type="button"
          class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @click="openPrintLabels"
        >
          <Printer class="h-4 w-4" />
          Cetak Label
        </button>
        <RouterLink
          v-if="activeTab === 'inventory'"
          :to="{ name: 'collection-create' }"
          class="inline-flex items-center gap-2 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-medium text-white hover:bg-[#1D4ED8]"
        >
          <Plus class="h-4 w-4" />
          Tambah Koleksi
        </RouterLink>
      </div>
    </div>

    <div
      v-if="feedback"
      role="status"
      aria-live="polite"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- SUB-MENU KHUSUS -->
    <AcquisitionSourcesPanel v-if="activeTab === 'sources'" />

    <CollectionCreateView v-else-if="activeTab === 'entry' || activeTab === 'entry-rda'" :embedded="true" :is-rda="activeTab === 'entry-rda'" />

    <AcquisitionBasketPanel
      v-else-if="activeTab === 'basket'"
      :items="basketItems"
      @remove="(id) => { basketItems = basketItems.filter((b) => b.id !== id); saveBasket() }"
      @clear="() => { basketItems = []; saveBasket() }"
    />

    <AcquisitionQuarantinePanel v-else-if="activeTab === 'quarantine'" />

    <AcquisitionShipmentsPanel v-else-if="activeTab === 'shipments'" />

    <!-- TAB: PROPOSALS -->
    <template v-else-if="activeTab === 'proposals'">
      <div class="flex flex-col gap-3 sm:flex-row">
        <div class="relative flex-1">
          <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="proposalSearch"
            type="search"
            placeholder="Cari judul, pengarang, atau ISBN..."
            aria-label="Cari usulan koleksi"
            class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-10 pr-3.5 text-sm outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
            @input="proposalPage = 1"
          />
        </div>
        <select
          v-model="proposalStatus"
          aria-label="Filter status usulan"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
          @change="proposalPage = 1"
        >
          <option value="">Semua Status</option>
          <option value="PENDING">Pending</option>
          <option value="APPROVED">Disetujui</option>
          <option value="ACQUIRED">Sudah Diakuisisi</option>
          <option value="REJECTED">Ditolak</option>
        </select>
      </div>

      <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="proposalsQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
          Memuat daftar usulan...
        </div>
        <div
          v-else-if="proposalsQuery.data.value && proposalsQuery.data.value.data.length === 0"
          class="p-10 text-center text-sm text-slate-500"
        >
          Belum ada usulan koleksi sesuai filter.
        </div>
        <div
          v-else-if="proposalsQuery.data.value"
          tabindex="0"
          role="region"
          aria-label="Tabel Usulan Koleksi"
          class="table-region"
        >
          <table class="text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">
              <tr>
                <th scope="col" class="px-5 py-3 font-medium">Judul &amp; Pengarang</th>
                <th scope="col" class="px-5 py-3 font-medium">Pengusul</th>
                <th scope="col" class="px-5 py-3 font-medium">Eksemplar</th>
                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="p in proposalsQuery.data.value.data" :key="p.id">
                <td class="px-5 py-3">
                  <p class="font-medium">{{ p.title }}</p>
                  <p class="text-xs text-slate-500">
                    {{ p.author ?? '-' }} • {{ p.publisher ?? '-' }} ({{ p.publish_year ?? '-' }}) • ISBN: {{ p.isbn ?? '-' }}
                  </p>
                </td>
                <td class="px-5 py-3 text-xs">{{ p.proposed_by }}</td>
                <td class="px-5 py-3 text-xs">{{ p.copies_requested }} eks</td>
                <td class="px-5 py-3">
                  <StatusBadge :variant="proposalBadge(p.status)" :label="p.status" />
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      v-if="p.status === 'PENDING'"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300"
                      @click="actionProposalMutation.mutate({ id: p.id, action: 'approve' })"
                    >
                      <Check class="h-3.5 w-3.5" />
                      Setujui
                    </button>
                    <button
                      v-if="p.status === 'PENDING'"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900"
                      @click="actionProposalMutation.mutate({ id: p.id, action: 'reject' })"
                    >
                      <X class="h-3.5 w-3.5" />
                      Tolak
                    </button>
                    <button
                      v-if="p.status === 'PENDING' || p.status === 'APPROVED'"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700"
                      @click="actionProposalMutation.mutate({ id: p.id, action: 'acquire', copies: p.copies_requested })"
                    >
                      <PackageCheck class="h-3.5 w-3.5" />
                      Terima &amp; Buat Barcode
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          v-if="proposalsQuery.data.value"
          :page="proposalPage"
          :per-page="proposalsQuery.data.value.meta.per_page"
          :total="proposalsQuery.data.value.meta.total"
          :total-pages="proposalsQuery.data.value.meta.total_pages"
          @update:page="proposalPage = $event"
        />
      </section>
    </template>

    <!-- TAB 2: DAFTAR KOLEKSI (Sesuai Header INLISLite v3) -->
    <template v-else-if="activeTab === 'inventory'">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="relative w-full max-w-md">
          <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="invSearch"
            type="search"
            placeholder="Cari barcode, nomor induk, judul, pengarang, call number..."
            aria-label="Cari daftar koleksi"
            class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-10 pr-3.5 text-sm outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-900"
            @input="invPage = 1"
          />
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
          @click="task2Service.exportCollections()"
        >
          Export Excel Koleksi
        </button>
      </div>

      <section class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div v-if="inventoryQuery.isLoading.value" class="p-8 text-center text-sm text-slate-500">
          Memuat daftar koleksi...
        </div>
        <div
          v-else-if="inventoryQuery.data.value"
          tabindex="0"
          role="region"
          aria-label="Daftar Koleksi"
          class="table-region"
        >
          <table class="text-left text-xs">
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
              <tr>
                <th scope="col" class="px-3 py-3 font-semibold">#</th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('NomorBarcode')">No Barcode</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('TanggalPengadaan')">Tanggal Pengadaan</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('NoInduk')">Nomor Induk</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('DataBib')">Data Bibliografis</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Media_id')">Bentuk Fisik</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Source_id')">Jenis Sumber</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Category_id')">Kategori</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Rule_id')">Akses</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Status_id')">Ketersediaan</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Location_Library_id')">Lokasi Perpustakaan</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('Location_id')">Lokasi Ruang</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">
                  <button type="button" class="hover:text-[#2563EB]" @click="toggleCollectionSort('ISOPAC')">OPAC</button>
                </th>
                <th scope="col" class="whitespace-nowrap px-3 py-3 text-right font-semibold">Keranjang</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="(c, idx) in inventoryQuery.data.value.data" :key="c.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-500">
                  {{ (inventoryQuery.data.value.meta.page - 1) * inventoryQuery.data.value.meta.per_page + idx + 1 }}
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#2563EB] dark:text-blue-400">
                  <RouterLink
                    :to="{ name: 'collection-detail', params: { id: c.id } }"
                    class="hover:underline"
                    :title="`Edit koleksi ${c.barcode}`"
                  >
                    {{ c.barcode }}
                  </RouterLink>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">{{ c.tanggal_pengadaan ?? '-' }}</td>
                <td class="whitespace-nowrap px-3 py-2.5 font-mono">{{ c.no_induk ?? '-' }}</td>
                <td class="min-w-60 px-3 py-2.5">
                  <p class="font-semibold text-slate-900 dark:text-slate-100">{{ c.title }}</p>
                  <p class="text-[11px] text-slate-500">
                    {{ c.author ?? '-' }} • {{ c.publisher ?? '-' }} ({{ c.publish_year ?? '-' }}) • <span class="font-mono">{{ c.call_number ?? 'DRAFT' }}</span>
                  </p>
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.media_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.source_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.category_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.rule_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <StatusBadge :variant="c.status_id === 1 ? 'success' : 'primary'" :label="c.status_label" />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.location_library_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">{{ c.location_name }}</td>
                <td class="whitespace-nowrap px-3 py-2.5">
                  <StatusBadge :variant="c.is_opac ? 'success' : 'neutral'" :label="c.is_opac ? 'Tampil' : 'Tidak'" />
                </td>
                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-medium transition"
                    :class="
                      isInBasket(c.id)
                        ? 'border-blue-300 bg-blue-50 text-[#2563EB] dark:border-blue-800 dark:bg-blue-950/40'
                        : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'
                    "
                    @click="toggleBasketItem(c)"
                  >
                    <ShoppingBasket class="h-3 w-3" />
                    {{ isInBasket(c.id) ? 'Di Keranjang' : 'Keranjang' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          v-if="inventoryQuery.data.value"
          :page="invPage"
          :per-page="inventoryQuery.data.value.meta.per_page"
          :total="inventoryQuery.data.value.meta.total"
          :total-pages="inventoryQuery.data.value.meta.total_pages"
          @update:page="invPage = $event"
        />
      </section>
    </template>

    <!-- TAB: CARDEX / BINDING / IMPORT -->
    <CardexImportPanel v-else :mode="activeTab === 'binding' ? 'binding' : activeTab === 'import' ? 'import' : 'cardex'" />

    <!-- Dialog Buat Usulan -->
    <dialog
      ref="proposalDialog"
      aria-labelledby="new-proposal-title"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
        <h2 id="new-proposal-title" class="text-base font-semibold">Usulan Koleksi Baru</h2>
        <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="proposalDialog?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <form class="space-y-3 p-6" @submit.prevent="createProposalMutation.mutate()">
        <div>
          <label class="mb-1 block text-xs font-medium">Judul Koleksi *</label>
          <input v-model="proposalForm.title" required placeholder="Masukkan judul usulan koleksi..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-medium">Pengarang</label>
            <input v-model="proposalForm.author" placeholder="Masukkan nama pengarang..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">ISBN</label>
            <input v-model="proposalForm.isbn" placeholder="Masukkan ISBN..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
          <div>
            <label class="mb-1 block text-xs font-medium">Penerbit</label>
            <input v-model="proposalForm.publisher" placeholder="Masukkan penerbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Tahun</label>
            <input v-model="proposalForm.publish_year" placeholder="cth: 2026" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Jumlah Eks</label>
            <input v-model.number="proposalForm.copies_requested" type="number" min="1" max="20" placeholder="1" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-sm dark:border-slate-700" @click="proposalDialog?.close()">Batal</button>
          <button type="submit" :disabled="createProposalMutation.isPending.value" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            <Loader2 v-if="createProposalMutation.isPending.value" class="h-4 w-4 animate-spin" />
            Simpan Usulan
          </button>
        </div>
      </form>
    </dialog>

    <!-- Dialog Tambah Eksemplar Langsung -->
    <dialog
      ref="collectionDialog"
      aria-labelledby="new-col-title"
      class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
      <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
        <h2 id="new-col-title" class="text-base font-semibold">Tambah Eksemplar &amp; Draft Akuisisi</h2>
        <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="collectionDialog?.close()">
          <X class="h-4 w-4" />
        </button>
      </div>
      <form class="space-y-3 p-6" @submit.prevent="createCollectionMutation.mutate()">
        <div>
          <label class="mb-1 block text-xs font-medium">Judul Buku *</label>
          <input v-model="collectionForm.title" required placeholder="Masukkan judul buku..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-medium">Pengarang</label>
            <input v-model="collectionForm.author" placeholder="Masukkan nama pengarang..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium">Call Number (Opsional)</label>
            <input v-model="collectionForm.call_number" placeholder="cth: 025.3 PRA p" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-sm dark:border-slate-700" @click="collectionDialog?.close()">Batal</button>
          <button type="submit" :disabled="createCollectionMutation.isPending.value" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            <Loader2 v-if="createCollectionMutation.isPending.value" class="h-4 w-4 animate-spin" />
            Generate Barcode
          </button>
        </div>
      </form>
    </dialog>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
