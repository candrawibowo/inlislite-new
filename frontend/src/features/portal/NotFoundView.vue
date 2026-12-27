<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { ArrowLeft, BookOpen, Home, Search, ShieldCheck } from 'lucide-vue-next'
import IopriLogo from '@/components/IopriLogo.vue'

const route = useRoute()
const router = useRouter()

const requestedPath = computed(() => route.fullPath || '/')

function goBack() {
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/')
  }
}
</script>

<template>
  <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-50 px-4 py-12 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Subtle PPKS green background accents -->
    <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-[#008037]/10 blur-3xl dark:bg-emerald-500/10" aria-hidden="true" />
    <div class="pointer-events-none absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-[#0B9A49]/10 blur-3xl dark:bg-emerald-500/10" aria-hidden="true" />

    <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-10 dark:border-slate-800 dark:bg-slate-900">
      <!-- Brand Header -->
      <div class="mb-6 flex flex-col items-center gap-2">
        <RouterLink to="/" class="transition hover:opacity-90" aria-label="Kembali ke beranda Iopri Library">
          <IopriLogo size="md" />
        </RouterLink>
        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#005223] dark:text-emerald-300">
          Iopri Library • PPKS
        </p>
      </div>

      <!-- Large 404 Display -->
      <div class="inline-flex items-center justify-center rounded-2xl border border-[#B3DFC5] bg-[#E6F4EC] px-6 py-2 dark:border-emerald-800/60 dark:bg-emerald-500/15">
        <span class="bg-gradient-to-br from-[#005223] via-[#008037] to-[#0B9A49] bg-clip-text text-6xl font-extrabold tracking-tight text-transparent sm:text-7xl dark:from-emerald-300 dark:via-emerald-400 dark:to-green-300">
          404
        </span>
      </div>

      <h1 class="mt-6 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
        Halaman Tidak Ditemukan
      </h1>
      <p class="mx-auto mt-2.5 max-w-md text-sm leading-relaxed text-slate-500 dark:text-slate-400">
        Maaf, alamat yang Anda buka tidak tersedia, sudah dipindahkan, atau tautannya tidak valid.
      </p>

      <!-- Invalid Path Pill -->
      <div class="mx-auto mt-4 max-w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-mono text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
        <span class="block truncate" :title="requestedPath">{{ requestedPath }}</span>
      </div>

      <!-- Primary Actions -->
      <div class="mt-7 flex flex-col justify-center gap-2.5 sm:flex-row">
        <RouterLink
          to="/"
          class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-[#008037] px-5 text-sm font-semibold text-white transition hover:bg-[#006B2E]"
        >
          <Home class="h-4 w-4" aria-hidden="true" />
          Kembali ke Portal
        </RouterLink>
        <button
          type="button"
          class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          @click="goBack"
        >
          <ArrowLeft class="h-4 w-4" aria-hidden="true" />
          Halaman Sebelumnya
        </button>
      </div>

      <!-- Quick Links -->
      <div class="mt-7 border-t border-slate-100 pt-5 dark:border-slate-800">
        <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
          Atau kunjungi halaman utama
        </p>
        <div class="flex flex-wrap items-center justify-center gap-2 text-xs font-medium">
          <RouterLink
            to="/opac"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:text-emerald-300"
          >
            <Search class="h-3.5 w-3.5" aria-hidden="true" />
            Katalog OPAC
          </RouterLink>
          <RouterLink
            to="/layanan-digital"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:text-emerald-300"
          >
            <BookOpen class="h-3.5 w-3.5" aria-hidden="true" />
            Layanan Digital
          </RouterLink>
          <RouterLink
            to="/login"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 transition hover:border-[#008037] hover:text-[#008037] dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:border-emerald-500 dark:hover:text-emerald-300"
          >
            <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
            Back Office
          </RouterLink>
        </div>
      </div>
    </div>

    <p class="mt-6 text-center text-[11px] text-slate-400">
      Perpustakaan Pusat Penelitian Kelapa Sawit — Iopri Library
    </p>
  </main>
</template>
