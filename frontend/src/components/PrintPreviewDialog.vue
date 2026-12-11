<script setup lang="ts">
import { ref } from 'vue'
import { Printer, X } from 'lucide-vue-next'

const dialogRef = ref<HTMLDialogElement | null>(null)
const title = ref('')
const mode = ref<'member-card' | 'catalog-card' | 'labels' | 'deposit-letter'>('member-card')
const payload = ref<Record<string, unknown> | Array<Record<string, unknown>> | null>(null)

function open(
  printMode: 'member-card' | 'catalog-card' | 'labels' | 'deposit-letter',
  printTitle: string,
  data: Record<string, unknown> | Array<Record<string, unknown>>,
) {
  mode.value = printMode
  title.value = printTitle
  payload.value = data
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
          class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-blue-700"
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

    <div class="p-6 text-slate-900">
      <!-- MEMBER CARD -->
      <div
        v-if="mode === 'member-card' && payload && !Array.isArray(payload)"
        class="mx-auto max-w-md overflow-hidden rounded-xl border-2 border-blue-700 bg-white shadow-sm"
      >
        <div class="bg-blue-700 px-4 py-3 text-white">
          <p class="text-xs uppercase tracking-wider opacity-85">Kartu Anggota Perpustakaan</p>
          <p class="text-sm font-bold">{{ payload.library_name }}</p>
        </div>
        <div class="flex gap-4 p-4">
          <div class="flex h-24 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100 text-xs text-slate-400">
            <img v-if="payload.photo_url" :src="String(payload.photo_url)" alt="Foto Anggota" class="h-full w-full object-cover" />
            <span v-else>FOTO</span>
          </div>
          <div class="space-y-1 text-xs">
            <p class="text-sm font-bold">{{ payload.fullname }}</p>
            <p class="font-mono text-blue-700">{{ payload.member_no }}</p>
            <p>NIK: {{ payload.identity_no }}</p>
            <p>Status: {{ payload.status_label }}</p>
            <p>Berlaku s/d: <strong>{{ payload.end_date }}</strong></p>
          </div>
        </div>
        <div class="border-t border-slate-200 bg-slate-50 px-4 py-2 font-mono text-[10px] text-slate-600">
          QR: {{ payload.qr_payload }}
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
            <p class="pt-2 text-[11px]">1. {{ payload.subject }} — DDC {{ payload.dewey_no }}</p>
          </div>
        </div>
        <div class="flex justify-between border-t border-slate-300 pt-2 text-[10px] text-slate-500">
          <span>{{ payload.library_name }}</span>
          <span>{{ payload.bibid }}</span>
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
