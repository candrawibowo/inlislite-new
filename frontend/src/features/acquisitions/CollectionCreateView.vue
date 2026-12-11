<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { ArrowLeft, BookOpen, CheckCircle2, ChevronDown, Eye, Plus, Save, Sparkles } from 'lucide-vue-next'
import StatusBadge from '@/components/StatusBadge.vue'
import { acquisitionService } from '@/services/acquisitionService'

import { useToast } from '@/composables/useToast'

const props = withDefaults(
  defineProps<{
    embedded?: boolean
    isRda?: boolean
  }>(),
  { embedded: false, isRda: false },
)

const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()

const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const syncNoInduk = ref(true)

const openSections = reactive({
  bibliografis: true,
  pengadaan: true,
})

const form = reactive({
  worksheet_name: 'Monograf(Buku, Jurnal, Laporan, dll)',
  title: '',
  author: '',
  publisher: '',
  publish_location: 'Jakarta',
  publish_year: String(new Date().getFullYear()),
  isbn: '',
  subject: '',
  dewey_no: '',

  // Data Pengadaan (create?for=coll#collapseThree)
  copies_count: 1,
  no_induk: '',
  barcode: '',
  rfid: '',
  tanggal_pengadaan: new Date().toISOString().slice(0, 10),
  source_name: 'Pembelian',
  source_detail: '',
  media_name: 'Buku',
  category_name: 'Koleksi Umum',
  rule_name: 'Dapat dipinjam',
  location_library_name: 'Pusat',
  location_name: 'Ruang Layanan Utama',
  status_id: 1,
  currency: 'IDR',
  price: '' as string | number,
  call_number: '',
  is_opac: true,
})

watch(
  () => form.barcode,
  (val) => {
    if (syncNoInduk.value) {
      form.no_induk = val
    }
  },
)

const createMutation = useMutation({
  mutationFn: () =>
    acquisitionService.createCollection({
      worksheet_name: form.worksheet_name,
      title: form.title.trim(),
      author: form.author.trim() || undefined,
      publisher: form.publisher.trim() || undefined,
      publish_location: form.publish_location.trim() || undefined,
      publish_year: form.publish_year.trim() || undefined,
      isbn: form.isbn.trim() || undefined,
      subject: form.subject.trim() || undefined,
      dewey_no: form.dewey_no.trim() || undefined,
      call_number: form.call_number.trim() || undefined,
      copies_count: Number(form.copies_count),
      barcode: form.barcode.trim() || undefined,
      no_induk: (syncNoInduk.value ? form.barcode : form.no_induk).trim() || undefined,
      rfid: form.rfid.trim() || undefined,
      tanggal_pengadaan: form.tanggal_pengadaan || undefined,
      source_name: form.source_name,
      source_detail: form.source_detail.trim() || undefined,
      media_name: form.media_name,
      category_name: form.category_name,
      rule_name: form.rule_name,
      location_library_name: form.location_library_name.trim() || undefined,
      location_name: form.location_name.trim() || undefined,
      status_id: Number(form.status_id),
      currency: form.currency,
      price: form.price === '' ? undefined : Number(form.price),
      is_opac: Boolean(form.is_opac),
    }),
  onSuccess: (res) => {
    queryClient.invalidateQueries({ queryKey: ['acquisition-collections'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
    toast.success('Data telah disimpan', `Koleksi "${res.data.title}" berhasil disimpan.`)
    router.push({ name: 'collection-detail', params: { id: res.data.id } })
  },
  onError: (err: Error) => {
    feedback.value = { type: 'error', message: err.message }
  },
})

const statusLabelPreview = computed(() => {
  if (Number(form.status_id) === 1) return 'Tersedia'
  if (Number(form.status_id) === 5) return 'Dipinjam'
  return 'Rusak / Karantina'
})
</script>

<template>
  <div class="space-y-5">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center gap-3">
        <button
          v-if="!props.embedded"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          @click="router.push({ name: 'acquisitions', query: { tab: 'inventory' } })"
        >
          <ArrowLeft class="h-3.5 w-3.5" />
          Kembali ke Daftar Koleksi
        </button>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-base font-bold text-slate-900 dark:text-white">
              {{ props.isRda ? 'Entri Koleksi (RDA)' : 'Entri Koleksi' }}
            </h1>
            <StatusBadge :variant="props.isRda ? 'primary' : 'neutral'" :label="props.isRda ? 'Mode RDA' : 'Mode AACR2'" />
          </div>
          <p class="text-xs text-slate-500">Pilih Jenis Bahan, isi Data Bibliografis, dan lengkapi Data Pengadaan.</p>
        </div>
      </div>

      <button
        type="button"
        :disabled="createMutation.isPending.value || !form.title.trim()"
        class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-50"
        @click="createMutation.mutate()"
      >
        <Save class="h-3.5 w-3.5" />
        {{ createMutation.isPending.value ? 'Menyimpan...' : 'Simpan & Generate Barcode' }}
      </button>
    </div>

    <div
      v-if="feedback"
      class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200"
    >
      {{ feedback.message }}
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
      <!-- KOLOM KIRI -->
      <div class="space-y-4 xl:col-span-8">
        <!-- Jenis Bahan -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
            <label class="text-xs font-bold text-slate-700 dark:text-slate-200 sm:col-span-3">Jenis Bahan</label>
            <select
              v-model="form.worksheet_name"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800 sm:col-span-9"
            >
              <option value="Monograf(Buku, Jurnal, Laporan, dll)">Monograf(Buku, Jurnal, Laporan, dll)</option>
              <option value="Terbitan Berkala(Surat Kabar, Majalah, dll)">Terbitan Berkala(Surat Kabar, Majalah, dll)</option>
              <option value="Skripsi(Karya Akademik Mahasiswa S1)">Skripsi(Karya Akademik Mahasiswa S1)</option>
              <option value="Tesis(Karya Akademik Mahasiswa S2)">Tesis(Karya Akademik Mahasiswa S2)</option>
              <option value="Bahan Grafis(Foto, Lukisan, dll)">Bahan Grafis(Foto, Lukisan, dll)</option>
              <option value="Rekaman Video">Rekaman Video</option>
              <option value="Musik">Musik</option>
            </select>
          </div>
        </section>

        <!-- Data Bibliografis -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            @click="openSections.bibliografis = !openSections.bibliografis"
          >
            <span class="text-sm font-bold text-[#2563EB] dark:text-blue-400">Data Bibliografis</span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openSections.bibliografis ? 'rotate-180' : ''" />
          </button>

          <div v-if="openSections.bibliografis" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Judul Utama *</label>
              <input v-model="form.title" type="text" required placeholder="Masukkan judul koleksi..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tajuk Pengarang Utama</label>
              <input v-model="form.author" type="text" placeholder="Masukkan pengarang utama..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">ISBN</label>
              <input v-model="form.isbn" type="text" placeholder="Masukkan ISBN (cth: 978-602-...)..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Terbit</label>
              <input v-model="form.publish_location" type="text" placeholder="Masukkan tempat terbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Penerbit</label>
              <input v-model="form.publisher" type="text" placeholder="Masukkan nama penerbit..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tahun Terbit</label>
              <input v-model="form.publish_year" type="text" placeholder="cth: 2025" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Klas DDC</label>
              <input v-model="form.dewey_no" type="text" placeholder="cth: 025.3" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Subjek</label>
              <input v-model="form.subject" type="text" placeholder="Masukkan subjek koleksi..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>
        </section>

        <!-- Data Pengadaan (#collapseThree) -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
            @click="openSections.pengadaan = !openSections.pengadaan"
          >
            <span class="text-sm font-bold text-[#2563EB] dark:text-blue-400">Data Pengadaan</span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openSections.pengadaan ? 'rotate-180' : ''" />
          </button>

          <div v-if="openSections.pengadaan" class="space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 text-xs">
                <Plus class="h-3.5 w-3.5 text-[#2563EB]" />
                <span class="text-slate-500">Kosongkan No Barcode/No Induk untuk generate otomatis berurutan.</span>
              </div>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200">
                <input v-model="form.is_opac" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]" />
                Tampil di OPAC
              </label>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Eksemplar *</label>
                <input v-model.number="form.copies_count" type="number" min="1" max="50" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <div class="mb-1 flex items-center justify-between">
                  <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">No Induk</label>
                  <label class="inline-flex cursor-pointer items-center gap-1 text-[11px] text-[#2563EB]">
                    <input v-model="syncNoInduk" type="checkbox" class="h-3 w-3 rounded" />
                    Samakan Barcode
                  </label>
                </div>
                <input
                  v-model="form.no_induk"
                  type="text"
                  :readonly="syncNoInduk"
                  placeholder="Otomatis"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700"
                  :class="syncNoInduk ? 'bg-slate-100 text-slate-600 dark:bg-slate-800/60 dark:text-slate-400' : 'bg-white dark:bg-slate-800'"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No Barcode</label>
                <input v-model="form.barcode" type="text" placeholder="Otomatis jika kosong" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No RFID</label>
                <input v-model="form.rfid" type="text" placeholder="Scan / masukkan kode RFID..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Pengadaan</label>
                <input v-model="form.tanggal_pengadaan" type="date" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jenis Sumber</label>
                <select v-model="form.source_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Pembelian">Pembelian</option>
                  <option value="Hadiah / Hibah">Hadiah / Hibah</option>
                  <option value="Deposit">Deposit</option>
                  <option value="Tukar Menukar">Tukar Menukar</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Sumber</label>
                <input v-model="form.source_detail" type="text" placeholder="Nama rekanan / penyumbang" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Bentuk Fisik</label>
                <select v-model="form.media_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Buku">Buku</option>
                  <option value="Majalah">Majalah</option>
                  <option value="Referensi">Referensi</option>
                  <option value="Audio Visual">Audio Visual</option>
                  <option value="Sumber Elektronik">Sumber Elektronik</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori</label>
                <select v-model="form.category_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Koleksi Umum">Koleksi Umum</option>
                  <option value="Koleksi Referensi">Koleksi Referensi</option>
                  <option value="Koleksi Cadangan">Koleksi Cadangan</option>
                  <option value="Terbitan Berkala">Terbitan Berkala</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Akses</label>
                <select v-model="form.rule_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option value="Dapat dipinjam">Dapat dipinjam</option>
                  <option value="Baca di tempat">Baca di tempat</option>
                  <option value="Referensi terbatas">Referensi terbatas</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Perpustakaan</label>
                <input v-model="form.location_library_name" type="text" placeholder="cth: Pusat" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Lokasi Ruang</label>
                <input v-model="form.location_name" type="text" placeholder="cth: Ruang Layanan Utama" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ketersediaan</label>
                <select v-model.number="form.status_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option :value="1">Tersedia</option>
                  <option :value="5">Dipinjam</option>
                  <option :value="3">Rusak / Karantina</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Mata Uang</label>
                <select v-model="form.currency" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800">
                  <option value="IDR">IDR (Rupiah)</option>
                  <option value="USD">USD</option>
                  <option value="EUR">EUR</option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Harga</label>
                <input v-model="form.price" type="number" min="0" step="100" placeholder="0" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>

              <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Panggil</label>
                <input v-model="form.call_number" type="text" placeholder="Masukkan nomor panggil..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs outline-none focus:border-[#2563EB] dark:border-slate-700 dark:bg-slate-800" />
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- KOLOM KANAN: LIVE PREVIEW OPAC -->
      <aside class="xl:col-span-4">
        <div class="sticky top-20 space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
            <div class="flex items-center gap-2">
              <Eye class="h-4 w-4 text-[#2563EB]" />
              <h2 class="text-sm font-bold text-slate-900 dark:text-white">Preview Tampilan OPAC</h2>
            </div>
            <StatusBadge
              :variant="form.is_opac ? 'success' : 'neutral'"
              :label="form.is_opac ? 'Tayang di OPAC' : 'Disembunyikan'"
            />
          </div>

          <div class="rounded-xl border border-blue-100 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
            <div class="flex gap-3.5">
              <div class="flex h-24 w-18 shrink-0 flex-col items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-[#2563EB] dark:border-blue-900/50 dark:bg-blue-950/40">
                <BookOpen class="h-5 w-5" />
                <span class="mt-1 text-[10px] font-bold uppercase">{{ form.media_name }}</span>
              </div>
              <div class="min-w-0 flex-1 space-y-1">
                <span class="inline-block rounded bg-[#2563EB]/10 px-2 py-0.5 font-mono text-[11px] font-bold text-[#2563EB]">
                  {{ form.call_number || 'NO-CALL' }}
                </span>
                <h3 class="text-sm font-bold leading-snug text-slate-900 dark:text-white">
                  {{ form.title || '(Judul belum diisi)' }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">{{ form.author || 'Pengarang tidak diketahui' }}</p>
                <p class="text-[11px] text-slate-500">
                  {{ form.publish_location || '-' }} : {{ form.publisher || '-' }}, {{ form.publish_year || '-' }}
                </p>
              </div>
            </div>
          </div>

          <div class="rounded-lg border border-slate-200 p-3 text-xs dark:border-slate-700">
            <p class="mb-2 flex items-center gap-1.5 font-bold text-slate-800 dark:text-slate-100">
              <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
              Ringkasan Pengadaan ({{ form.copies_count }} eksemplar)
            </p>
            <div class="space-y-1.5">
              <div class="flex justify-between">
                <span class="text-slate-500">Jenis Bahan</span>
                <span class="font-medium">{{ form.worksheet_name }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Lokasi</span>
                <span class="font-medium">{{ form.location_library_name }} — {{ form.location_name }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-500">Status</span>
                <StatusBadge :variant="Number(form.status_id) === 1 ? 'success' : 'primary'" :label="statusLabelPreview" />
              </div>
            </div>
          </div>

          <div class="flex items-start gap-2 rounded-lg bg-blue-50/80 p-3 text-[11px] text-blue-800 dark:bg-blue-950/30 dark:text-blue-200">
            <Sparkles class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            <span>Setelah disimpan, sistem otomatis membuat {{ form.copies_count }} barcode &amp; membuka halaman edit lengkapnya.</span>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>
