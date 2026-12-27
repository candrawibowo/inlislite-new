<script setup lang="ts">
import { computed, ref } from 'vue'
import { Printer, X } from 'lucide-vue-next'
import { encodeCode128B } from '@/utils/code128'

const dialogRef = ref<HTMLDialogElement | null>(null)
const title = ref('')
const mode = ref<'member-card' | 'catalog-card' | 'catalog-cards' | 'labels' | 'deposit-letter'>('member-card')
const payload = ref<Record<string, unknown> | Array<Record<string, unknown>> | null>(null)
const cardSide = ref<'front' | 'back' | 'both'>('both')

const memberBarcode = computed(() => {
  if (mode.value !== 'member-card' || !payload.value || Array.isArray(payload.value)) return null
  const no = String(payload.value.member_no ?? '').trim()
  return no ? encodeCode128B(no) : null
})

function memberInitials(name: unknown): string {
  const clean = String(name ?? 'A').trim()
  if (!clean) return 'A'
  const parts = clean.split(/\s+/)
  return parts.length >= 2
    ? `${parts[0][0]}${parts[1][0]}`.toUpperCase()
    : clean.slice(0, 2).toUpperCase()
}

function open(
  printMode: 'member-card' | 'catalog-card' | 'catalog-cards' | 'labels' | 'deposit-letter',
  printTitle: string,
  data: Record<string, unknown> | Array<Record<string, unknown>>,
) {
  mode.value = printMode
  title.value = printTitle
  payload.value = data
  cardSide.value = 'both'
  dialogRef.value?.showModal()
}

function close() {
  dialogRef.value?.close()
}

function triggerPrint() {
  window.print()
}

defineExpose({ open, close })
</script>

<template>
  <dialog
    ref="dialogRef"
    aria-labelledby="print-dialog-title"
    class="m-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50 print:max-w-none print:border-0 print:shadow-none dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
  >
    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 print:hidden dark:border-slate-800">
      <h2 id="print-dialog-title" class="text-base font-semibold">{{ title }}</h2>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-3.5 py-1.5 text-xs font-medium text-white hover:bg-[#006B2E]"
          @click="triggerPrint"
        >
          <Printer class="h-3.5 w-3.5" />
          Cetak / Simpan PDF
        </button>
        <button type="button" aria-label="Tutup" class="rounded-lg p-1 hover:bg-slate-100 dark:hover:bg-slate-800" @click="close">
          <X class="h-4 w-4" />
        </button>
      </div>
    </div>

    <div class="p-6 text-slate-900 print:[print-color-adjust:exact] print:[-webkit-print-color-adjust:exact]">
      <!-- MEMBER CARD (Modern CR80 Institutional Design) -->
      <div v-if="mode === 'member-card' && payload && !Array.isArray(payload)" class="space-y-5">
        <div class="flex items-center justify-center gap-1.5 print:hidden">
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
            :class="cardSide === 'both' ? 'bg-[#1E3A8A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
            @click="cardSide = 'both'"
          >
            Depan &amp; Belakang
          </button>
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
            :class="cardSide === 'front' ? 'bg-[#1E3A8A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
            @click="cardSide = 'front'"
          >
            Sisi Depan
          </button>
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
            :class="cardSide === 'back' ? 'bg-[#1E3A8A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
            @click="cardSide = 'back'"
          >
            Sisi Belakang
          </button>
        </div>

        <div class="flex flex-col items-center gap-5 print:gap-6">
          <!-- FRONT SIDE -->
          <div
            v-if="cardSide === 'front' || cardSide === 'both'"
            class="relative flex h-[242px] w-full max-w-[388px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg print:break-inside-avoid print:shadow-none"
          >
            <!-- Subtle decorative accent strip -->
            <div class="relative overflow-hidden bg-[#005223] px-5 py-3.5 text-white">
              <div class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/10" />
              <div class="pointer-events-none absolute right-6 top-6 h-12 w-12 rounded-full bg-emerald-400/20" />
              <div class="relative flex items-center justify-between gap-2.5">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                  <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                    </svg>
                  </div>
                  <div class="min-w-0">
                    <p class="text-[9px] font-semibold uppercase tracking-[0.16em] text-blue-200">Kartu Anggota Perpustakaan</p>
                    <p class="truncate text-xs font-bold tracking-tight text-white">
                      {{ payload.library_name || 'Perpustakaan Pusat Penelitian Kelapa Sawit' }}
                    </p>
                  </div>
                </div>
                <span class="shrink-0 rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-emerald-100 ring-1 ring-emerald-300/30">
                  {{ payload.status_label || 'Aktif' }}
                </span>
              </div>
            </div>
            <div class="h-1 w-full bg-[#10B981]" />

            <!-- Body -->
            <div class="flex flex-1 items-center gap-4 px-5 py-3">
              <div class="flex h-[74px] w-[62px] shrink-0 flex-col items-center justify-center rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/80 text-[#005223]">
                <span class="text-lg font-extrabold tracking-tight">{{ memberInitials(payload.fullname) }}</span>
                <span class="mt-0.5 text-[7px] font-semibold uppercase tracking-widest text-[#008037]/80">Anggota</span>
              </div>

              <div class="min-w-0 flex-1 space-y-1">
                <p class="truncate text-[15px] font-bold leading-tight text-slate-900">{{ payload.fullname }}</p>
                <span class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                  {{ payload.jenis_anggota_label || 'Umum' }}
                </span>
                <div class="grid grid-cols-2 gap-x-2 pt-1 text-[9.5px] leading-snug text-slate-500">
                  <div>
                    <span class="block text-[8px] uppercase tracking-wider text-slate-400">No. Anggota</span>
                    <span class="font-mono font-bold text-[#005223]">{{ payload.member_no }}</span>
                  </div>
                  <div>
                    <span class="block text-[8px] uppercase tracking-wider text-slate-400">Berlaku Hingga</span>
                    <span class="font-mono font-semibold text-slate-800">{{ payload.end_date || '-' }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Footer with crisp Code 128B Barcode -->
            <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/90 px-5 py-2">
              <div class="min-w-0">
                <p class="text-[8px] uppercase tracking-wider text-slate-400">Iopri Library • PPKS</p>
                <p class="truncate font-mono text-[9.5px] font-semibold text-slate-600">ID: {{ payload.identity_no || '-' }}</p>
              </div>
              <svg
                v-if="memberBarcode"
                :viewBox="`0 0 ${memberBarcode.width} 32`"
                class="h-7 w-36 shrink-0"
                role="img"
                :aria-label="`Barcode ${payload.member_no}`"
              >
                <rect
                  v-for="(bar, idx) in memberBarcode.bars"
                  :key="idx"
                  :x="bar.x"
                  y="0"
                  :width="bar.w"
                  height="32"
                  fill="#0f172a"
                />
              </svg>
            </div>
          </div>

          <!-- BACK SIDE -->
          <div
            v-if="cardSide === 'back' || cardSide === 'both'"
            class="relative flex h-[242px] w-full max-w-[388px] flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg print:break-inside-avoid print:shadow-none"
          >
            <div class="flex items-center justify-between bg-[#005223] px-5 py-2.5 text-white">
              <p class="text-[10px] font-bold uppercase tracking-[0.14em]">Ketentuan Kartu Anggota</p>
              <span class="text-[9px] font-semibold text-emerald-300">Iopri Library</span>
            </div>
            <div class="h-1 w-full bg-[#10B981]" />

            <div class="flex-1 px-5 py-3">
              <ol class="list-decimal space-y-1.5 pl-4 text-[10px] leading-snug text-slate-700">
                <li>Kartu ini bersifat pribadi, tidak dapat dipindahtangankan, dan wajib dibawa saat meminjam koleksi.</li>
                <li>
                  Batas masa pinjam: <strong>Umum &amp; Mahasiswa/Pelajar 3 hari</strong>;
                  <strong>Staff/Karyawan Kantor PPKS 14 hari</strong>.
                </li>
                <li>Pemegang kartu bertanggung jawab penuh atas koleksi yang dipinjam hingga dikembalikan.</li>
                <li>Apabila kartu ini ditemukan, harap dikembalikan ke Perpustakaan Pusat Penelitian Kelapa Sawit.</li>
              </ol>
            </div>

            <div class="flex items-end justify-between border-t border-slate-100 bg-slate-50 px-5 py-2.5">
              <div>
                <p class="text-[8.5px] font-semibold text-slate-700">Perpustakaan Pusat Penelitian Kelapa Sawit</p>
                <p class="text-[8px] text-slate-400">Medan, Sumatera Utara • Layanan Informasi &amp; Perpustakaan</p>
              </div>
              <div class="text-right">
                <p class="text-[7.5px] text-slate-400">Pengesahan Petugas</p>
                <div class="mt-3 w-20 border-b border-slate-300" />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- CATALOG CARD (AACR2 / MARC Standard) -->
      <div
        v-else-if="mode === 'catalog-card' && payload && !Array.isArray(payload)"
        class="mx-auto max-w-lg rounded-lg border-2 border-slate-800 bg-white p-5 font-mono text-xs shadow-sm"
      >
        <div class="mb-3 flex items-start gap-4">
          <div class="w-24 shrink-0 border-r border-slate-300 pr-3 font-bold leading-snug">
            <div v-for="(p, i) in (payload.call_parts as string[])" :key="i">{{ p }}</div>
          </div>
          <div class="flex-1 space-y-2">
            <p class="font-bold">{{ payload.author }}</p>
            <p class="pl-4">{{ payload.title }} / {{ payload.author }}. — {{ payload.imprint }}.</p>
            <p class="pl-4 text-[11px] text-slate-600">ISBN: {{ payload.isbn }}</p>
            <p class="pt-2 text-[11px]">1. {{ payload.subject }} — UDC {{ payload.dewey_no }}</p>
          </div>
        </div>
        <div class="flex justify-between border-t border-slate-300 pt-2 text-[10px] text-slate-500">
          <span>{{ payload.library_name }}</span>
          <span>{{ payload.bibid }}</span>
        </div>
      </div>

      <!-- BATCH CATALOG CARDS -->
      <div v-else-if="mode === 'catalog-cards' && Array.isArray(payload)" class="grid grid-cols-1 gap-4 print:grid-cols-2">
        <div
          v-for="(card, idx) in payload"
          :key="idx"
          class="break-inside-avoid rounded-lg border-2 border-slate-800 bg-white p-4 font-mono text-[11px] shadow-sm"
        >
          <div class="mb-2 flex items-start gap-3">
            <div class="w-20 shrink-0 border-r border-slate-300 pr-2 font-bold leading-snug">
              <div v-for="(p, i) in (card.call_parts as string[])" :key="i">{{ p }}</div>
            </div>
            <div class="min-w-0 flex-1 space-y-1.5">
              <p class="font-bold">{{ card.author }}</p>
              <p class="pl-3">{{ card.title }} / {{ card.author }}. — {{ card.imprint }}.</p>
              <p class="pl-3 text-[10px] text-slate-600">ISBN: {{ card.isbn }}</p>
              <p class="pt-1 text-[10px]">1. {{ card.subject }} — UDC {{ card.dewey_no }}</p>
            </div>
          </div>
          <div class="flex justify-between border-t border-slate-300 pt-1.5 text-[10px] text-slate-500">
            <span>{{ card.library_name }}</span>
            <span>{{ card.bibid }}</span>
          </div>
        </div>
      </div>

      <!-- COLLECTION LABELS -->
      <div v-else-if="mode === 'labels' && Array.isArray(payload)" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div
          v-for="(lbl, idx) in payload"
          :key="idx"
          class="rounded-lg border border-slate-400 bg-white p-2.5 text-center text-xs"
        >
          <p class="truncate border-b border-slate-300 pb-1 text-[10px] font-semibold uppercase">{{ lbl.library_name }}</p>
          <div class="my-2 font-mono text-sm font-bold leading-tight">
            <div v-for="(part, pIdx) in (lbl.call_parts as string[])" :key="pIdx">{{ part }}</div>
          </div>
          <p class="border-t border-slate-300 pt-1 font-mono text-[11px] tracking-widest">*{{ lbl.barcode }}*</p>
        </div>
      </div>

      <!-- DEPOSIT THANK YOU LETTER -->
      <div v-else-if="mode === 'deposit-letter' && payload && !Array.isArray(payload)" class="space-y-4 rounded-xl border border-slate-300 bg-white p-6 text-sm">
        <div class="border-b-2 border-slate-800 pb-3 text-center">
          <p class="text-base font-bold uppercase">{{ payload.library_name }}</p>
          <p class="text-xs text-slate-600">{{ payload.library_address }}</p>
        </div>
        <div class="text-center">
          <p class="font-bold underline">SURAT TANDA TERIMA KASIH SERAH SIMPAN</p>
          <p class="font-mono text-xs">Nomor: {{ payload.thank_you_letter_no }} (Ref: {{ payload.letter_no }})</p>
        </div>
        <p class="text-xs leading-relaxed">
          Dengan ini kami mengucapkan terima kasih kepada <strong>{{ payload.publisher_name }}</strong> atas pelaksanaan wajib serah simpan karya cetak/rekam (UU No. 4 Tahun 1990) berupa:
        </p>
        <div class="rounded-lg bg-slate-50 p-3 text-xs">
          <p><strong>Judul:</strong> {{ payload.title }}</p>
          <p><strong>Pengarang:</strong> {{ payload.author ?? '-' }}</p>
          <p><strong>Jenis / Jumlah:</strong> {{ payload.deposit_type }} • {{ payload.copies }} eksemplar</p>
          <p><strong>Tanggal Diterima:</strong> {{ payload.received_at }}</p>
        </div>
      </div>
    </div>
  </dialog>
</template>
