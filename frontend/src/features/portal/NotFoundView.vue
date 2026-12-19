<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { FileQuestion, ArrowLeft } from 'lucide-vue-next'
</script>

<template>
  <main class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-12 text-center text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
        <FileQuestion class="h-6 w-6" aria-hidden="true" />
      </div>
      <h1 class="text-lg font-semibold">Halaman atau File Tidak Ditemukan</h1>
      <p class="mt-2 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">
        Tautan yang Anda buka tidak tersedia atau file digital belum diunggah ke penyimpanan cloud (Supabase Storage).
      </p>
      <div class="mt-6 flex flex-wrap justify-center gap-2">
        <RouterLink
          to="/"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-[13px] font-medium text-white hover:bg-[#1D4ED8]"
        >
          <ArrowLeft class="h-4 w-4" aria-hidden="true" />
          Kembali ke Portal
        </RouterLink>
        <RouterLink
          to="/layanan-digital"
          class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
        >
          Layanan Digital
        </RouterLink>
      </div>
    </div>
  </main>
</template>
