<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { ArrowLeft, BookOpen, Construction } from 'lucide-vue-next'

const route = useRoute()

const serviceTitle = computed(() => String(route.meta.serviceTitle ?? 'Layanan Perpustakaan'))
const serviceDesc = computed(() =>
  String(
    route.meta.serviceDescription ??
      'Halaman layanan ini sedang disiapkan dan akan dibreakdown pada tahap pengerjaan berikutnya.',
  ),
)
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#008037] text-white">
            <BookOpen class="h-5 w-5" aria-hidden="true" />
          </div>
          <div>
            <p class="text-sm font-semibold leading-tight">{{ serviceTitle }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">INLISLite Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit</p>
          </div>
        </div>

        <RouterLink
          to="/"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
        >
          <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
          Kembali ke Portal
        </RouterLink>
      </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
      <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-400">
          <Construction class="h-6 w-6" aria-hidden="true" />
        </div>
        <h1 class="mt-4 text-xl font-semibold tracking-tight">{{ serviceTitle }}</h1>
        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500 dark:text-slate-400">
          {{ serviceDesc }}
        </p>
        <div class="mt-6">
          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#006B2E]"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Kembali ke Daftar Layanan
          </RouterLink>
        </div>
      </div>
    </main>
  </div>
</template>
